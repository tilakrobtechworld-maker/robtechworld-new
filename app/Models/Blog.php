<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Blog extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'category_id', 'title', 'slug', 'excerpt', 'content',
        'featured_image', 'featured_image_alt', 'author_name', 'status',
        'published_at', 'is_featured', 'reading_time', 'focus_keyword',
        'meta_title', 'meta_description', 'canonical_url', 'robots',
        'og_title', 'og_description', 'og_image',
        'twitter_title', 'twitter_description', 'twitter_image',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
        'reading_time' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Blog $blog) {
            if (empty($blog->slug) && $blog->title) {
                $blog->slug = static::uniqueSlug($blog->title);
            }
            if ($blog->content && empty($blog->reading_time)) {
                $blog->reading_time = static::calculateReadingTime($blog->content);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }

    /**
     * Posts a visitor may see: published, or scheduled with the time reached.
     * Drafts and future-scheduled posts are never publicly visible.
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where(function (Builder $inner) {
                $inner->where('status', 'published')
                    ->where(fn (Builder $i) => $i->whereNull('published_at')->orWhere('published_at', '<=', now()));
            })->orWhere(function (Builder $inner) {
                $inner->where('status', 'scheduled')
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', now());
            });
        });
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', 'scheduled')->where('published_at', '>', now());
    }

    /** True when a visitor can see this post right now. */
    public function isVisible(): bool
    {
        if ($this->status === 'published') {
            return is_null($this->published_at) || $this->published_at->lte(now());
        }

        return $this->status === 'scheduled'
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function url(): string
    {
        return url('/blogs/'.$this->slug);
    }

    public function featuredImageUrl(): string
    {
        return static::resolveImageUrl($this->featured_image) ?: url(config('blog.fallback_image'));
    }

    public static function resolveImageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (Str::startsWith($path, ['http://', 'https://', '//'])) {
            return $path;
        }
        if (Str::startsWith($path, '/')) {
            return url($path);
        }
        // Uploaded media lives on the "public" storage disk (storage/app/public/...).
        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->url($path);
        }

        return url('/'.$path);
    }

    // ---- SEO helpers (database value, else sensible fallback) ----

    public function finalMetaTitle(): string
    {
        return $this->meta_title ?: $this->title.' | Rob Tech World';
    }

    public function finalMetaDescription(): string
    {
        $desc = $this->meta_description ?: $this->excerpt ?: Str::limit(strip_tags($this->content), 160);

        return Str::limit(trim(preg_replace('/\s+/', ' ', $desc)), 320);
    }

    public function finalCanonical(): string
    {
        return $this->canonical_url ?: $this->url();
    }

    public function finalOgImage(): string
    {
        return static::resolveImageUrl($this->og_image) ?: $this->featuredImageUrl();
    }

    public function finalTwitterImage(): string
    {
        return static::resolveImageUrl($this->twitter_image) ?: $this->finalOgImage();
    }

    public function finalReadingTime(): int
    {
        return $this->reading_time ?: static::calculateReadingTime($this->content ?? '');
    }

    public static function calculateReadingTime(string $html): int
    {
        $words = Str::wordCount(strip_tags($html));

        return max(1, (int) ceil($words / 200));
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'blog';
        $slug = $base;
        $i = 2;
        while (static::withTrashed()->where('slug', $slug)
            ->when($ignoreId, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
