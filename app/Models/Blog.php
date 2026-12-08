<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Blog extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content',
        'featured_image',
        'image_alt',
        'author_id',
        'author_name',
        'category_id',
        'meta_title',
        'meta_description',
        'focus_keyword',
        'canonical_url',
        'robots_index',
        'og_title',
        'og_description',
        'og_image',
        'twitter_title',
        'twitter_description',
        'twitter_image',
        'status',
        'is_featured',
        'published_at',
        'reading_time',
        'views_count',
    ];

    protected function casts(): array
    {
        return [
            'robots_index' => 'boolean',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'reading_time' => 'integer',
            'views_count' => 'integer',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'blog_tag');
    }

    public function slugRedirects(): HasMany
    {
        return $this->hasMany(SlugRedirect::class);
    }

    /**
     * Scope for blogs that should appear publicly on the website right now.
     * - Published blogs with published_at <= now() (or null)
     * - Scheduled blogs whose published_at has arrived (<= now()), even before cron runs!
     * - Drafts NEVER appear publicly.
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        $now = now();

        return $query->where(function (Builder $q) use ($now) {
            $q->where(function (Builder $sub) use ($now) {
                $sub->where('status', 'published')
                    ->where(function (Builder $d) use ($now) {
                        $d->whereNull('published_at')->orWhere('published_at', '<=', $now);
                    });
            })->orWhere(function (Builder $sub) use ($now) {
                $sub->where('status', 'scheduled')
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', $now);
            });
        });
    }

    public function isPubliclyVisible(): bool
    {
        if ($this->status === 'draft') {
            return false;
        }
        if ($this->status === 'scheduled') {
            return $this->published_at !== null && $this->published_at->lte(now());
        }
        if ($this->status === 'published') {
            return $this->published_at === null || $this->published_at->lte(now());
        }

        return false;
    }

    public function getEffectiveStatusAttribute(): string
    {
        if ($this->status === 'scheduled' && $this->published_at && $this->published_at->lte(now())) {
            return 'published';
        }
        if ($this->status === 'published' && $this->published_at && $this->published_at->gt(now())) {
            return 'scheduled';
        }

        return $this->status;
    }

    public function getUrlAttribute(): string
    {
        return '/blogs/' . $this->slug;
    }

    public function getFeaturedImageUrlAttribute(): string
    {
        return static::resolveImageUrl($this->featured_image) ?: '/images/blog/Rob-tech-world-blog.png';
    }

    public function getOgImageUrlAttribute(): string
    {
        return static::resolveImageUrl($this->og_image ?: $this->featured_image) ?: url('/images/blog/Rob-tech-world-blog.png');
    }

    public function getTwitterImageUrlAttribute(): string
    {
        return static::resolveImageUrl($this->twitter_image ?: $this->og_image ?: $this->featured_image) ?: url('/images/blog/Rob-tech-world-blog.png');
    }

    public static function resolveImageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }
        if (Str::startsWith($path, 'images/')) {
            return '/' . $path;
        }
        if (Str::startsWith($path, 'storage/')) {
            return '/' . $path;
        }

        return '/storage/' . ltrim($path, '/');
    }

    public function getDisplayAuthorAttribute(): string
    {
        return $this->author_name ?: ($this->author?->name ?? 'Rob Tech World Team');
    }

    public function getEffectiveMetaTitleAttribute(): string
    {
        return $this->meta_title ?: ($this->title . ' | Rob Tech World');
    }

    public function getEffectiveMetaDescriptionAttribute(): string
    {
        if ($this->meta_description) {
            return $this->meta_description;
        }
        if ($this->excerpt) {
            return Str::limit(strip_tags($this->excerpt), 160);
        }

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($this->content))), 160);
    }

    public function getEffectiveExcerptAttribute(): string
    {
        if ($this->excerpt) {
            return $this->excerpt;
        }

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($this->content))), 145);
    }

    public static function calculateReadingTime(string $html): int
    {
        $words = str_word_count(strip_tags($html));

        return max(1, (int) ceil($words / 210));
    }

    public static function generateUniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $clean = preg_replace('/\.html$/i', '', trim($value));
        $base = Str::slug($clean) ?: 'blog-post';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
