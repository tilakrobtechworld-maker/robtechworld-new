<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Category;
use App\Models\Media;
use App\Models\SlugRedirect;
use App\Models\Tag;
use App\Services\HtmlSanitizer;
use App\Services\MediaUploadService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function __construct(private readonly MediaUploadService $mediaService)
    {
    }

    public function index(Request $request): View
    {
        // Promote due scheduled posts
        Blog::where('status', 'scheduled')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->update(['status' => 'published']);

        $query = Blog::with(['category', 'author', 'tags']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('focus_keyword', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($status = $request->query('status')) {
            if (in_array($status, ['published', 'draft', 'scheduled'], true)) {
                $query->where('status', $status);
            } elseif ($status === 'featured') {
                $query->where('is_featured', true);
            }
        }

        $blogs = $query->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        $counts = [
            'all' => Blog::count(),
            'published' => Blog::where('status', 'published')->count(),
            'draft' => Blog::where('status', 'draft')->count(),
            'scheduled' => Blog::where('status', 'scheduled')->count(),
        ];

        return view('admin.blogs.index', compact('blogs', 'categories', 'counts'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();
        $mediaItems = Media::orderByDesc('created_at')->limit(60)->get();
        $blog = new Blog([
            'status' => 'published',
            'robots_index' => true,
            'author_name' => Auth::user()?->name ?: 'Rob Tech World Team',
            'published_at' => now(),
        ]);

        return view('admin.blogs.form', [
            'blog' => $blog,
            'categories' => $categories,
            'mediaItems' => $mediaItems,
            'isEdit' => false,
            'tagsString' => '',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateAndPrepare($request);

        $blog = Blog::create($data['attributes']);

        if ($data['tags'] !== null) {
            $blog->tags()->sync(Tag::findOrCreateFromString($data['tags']));
        }

        if ($blog->is_featured) {
            // Optional: keep multiple featured allowed, or keep latest prioritized by published_at
        }

        if ($request->input('after_save') === 'preview') {
            return redirect()->route('admin.blogs.preview', $blog)
                ->with('success', 'Blog saved! Viewing live preview.');
        }

        return redirect()->route('admin.blogs.edit', $blog)
            ->with('success', $this->statusMessage($blog, 'created'));
    }

    public function edit(Blog $blog): View
    {
        $blog->load(['tags', 'category', 'slugRedirects']);
        $categories = Category::orderBy('name')->get();
        $mediaItems = Media::orderByDesc('created_at')->limit(60)->get();
        $tagsString = $blog->tags->pluck('name')->implode(', ');

        return view('admin.blogs.form', [
            'blog' => $blog,
            'categories' => $categories,
            'mediaItems' => $mediaItems,
            'isEdit' => true,
            'tagsString' => $tagsString,
        ]);
    }

    public function update(Request $request, Blog $blog): RedirectResponse
    {
        $oldSlug = $blog->slug;
        $wasPublishedBefore = ($blog->status === 'published') || $blog->slugRedirects()->exists();

        $data = $this->validateAndPrepare($request, $blog);

        $blog->update($data['attributes']);

        if ($data['tags'] !== null) {
            $blog->tags()->sync(Tag::findOrCreateFromString($data['tags']));
        }

        // Record 301 redirect if slug changed on a previously published blog
        if ($oldSlug !== $blog->slug && ($wasPublishedBefore || $blog->status === 'published')) {
            // Remove circular redirect if reverting to an older slug
            SlugRedirect::where('old_slug', $blog->slug)->delete();

            SlugRedirect::updateOrCreate(
                ['old_slug' => $oldSlug],
                ['blog_id' => $blog->id]
            );
        }

        if ($request->input('after_save') === 'preview') {
            return redirect()->route('admin.blogs.preview', $blog)
                ->with('success', 'Changes saved! Viewing live preview.');
        }

        return redirect()->route('admin.blogs.edit', $blog)
            ->with('success', $this->statusMessage($blog, 'updated'));
    }

    public function destroy(Blog $blog): RedirectResponse
    {
        $title = $blog->title;
        $blog->delete();

        return redirect()->route('admin.blogs.index')
            ->with('success', "Blog \"{$title}\" has been deleted.");
    }

    public function duplicate(Blog $blog): RedirectResponse
    {
        $blog->load('tags');

        $copy = $blog->replicate(['slug', 'views_count', 'published_at']);
        $copy->title = $blog->title . ' (Copy)';
        $copy->slug = Blog::generateUniqueSlug($blog->slug . '-copy');
        $copy->status = 'draft';
        $copy->is_featured = false;
        $copy->published_at = null;
        $copy->canonical_url = null;
        $copy->views_count = 0;
        $copy->save();

        $copy->tags()->sync($blog->tags->pluck('id')->all());

        return redirect()->route('admin.blogs.edit', $copy)
            ->with('success', 'Blog duplicated as Draft. You can now edit and publish it.');
    }

    public function togglePublish(Blog $blog): RedirectResponse
    {
        if ($blog->status === 'published') {
            $blog->update(['status' => 'draft']);
            return back()->with('success', "\"{$blog->title}\" moved to Drafts (unpublished).");
        }

        $blog->update([
            'status' => 'published',
            'published_at' => ($blog->published_at && $blog->published_at->lte(now())) ? $blog->published_at : now(),
        ]);

        return back()->with('success', "\"{$blog->title}\" is now Published live!");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['delete', 'publish', 'draft'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:blogs,id'],
        ]);

        $ids = $validated['ids'];
        $count = count($ids);

        switch ($validated['action']) {
            case 'delete':
                Blog::whereIn('id', $ids)->delete();
                return back()->with('success', "{$count} blog(s) deleted.");

            case 'publish':
                Blog::whereIn('id', $ids)->get()->each(function (Blog $b) {
                    $b->update([
                        'status' => 'published',
                        'published_at' => ($b->published_at && $b->published_at->lte(now())) ? $b->published_at : now(),
                    ]);
                });
                return back()->with('success', "{$count} blog(s) published.");

            case 'draft':
                Blog::whereIn('id', $ids)->update(['status' => 'draft']);
                return back()->with('success', "{$count} blog(s) moved to Draft.");
        }

        return back();
    }

    /**
     * Admin preview for an already saved blog (draft, scheduled, or published).
     */
    public function preview(Blog $blog): View
    {
        $blog->load(['category', 'tags', 'author']);

        $relatedBlogs = Blog::with('category')
            ->publiclyVisible()
            ->where('id', '!=', $blog->id)
            ->where('category_id', $blog->category_id)
            ->orderByDesc('published_at')
            ->limit(5)
            ->get();

        if ($relatedBlogs->count() < 5) {
            $more = Blog::with('category')
                ->publiclyVisible()
                ->whereNotIn('id', $relatedBlogs->pluck('id')->push($blog->id))
                ->orderByDesc('published_at')
                ->limit(5 - $relatedBlogs->count())
                ->get();
            $relatedBlogs = $relatedBlogs->concat($more);
        }

        return view('frontend.blogs.show', [
            'blog' => $blog,
            'relatedBlogs' => $relatedBlogs,
            'isPreview' => true,
        ]);
    }

    /**
     * Live unsaved form preview (opens in a new tab before saving/publishing!).
     */
    public function livePreview(Request $request): View
    {
        $category = Category::find($request->input('category_id')) ?: Category::first();
        $cleanContent = HtmlSanitizer::clean($request->input('content', ''));

        $tempBlog = new Blog([
            'title' => $request->input('title') ?: 'Untitled Blog Preview',
            'slug' => Str::slug($request->input('slug') ?: $request->input('title') ?: 'preview-slug'),
            'excerpt' => $request->input('excerpt'),
            'content' => $cleanContent,
            'featured_image' => $request->input('existing_featured_image'),
            'image_alt' => $request->input('image_alt') ?: $request->input('title'),
            'author_name' => $request->input('author_name') ?: (Auth::user()?->name ?? 'Rob Tech World Team'),
            'category_id' => $category?->id,
            'meta_title' => $request->input('meta_title'),
            'meta_description' => $request->input('meta_description'),
            'robots_index' => false,
            'status' => $request->input('status', 'draft'),
            'published_at' => $request->filled('published_at') ? Carbon::parse($request->input('published_at')) : now(),
            'reading_time' => Blog::calculateReadingTime($cleanContent),
        ]);

        if ($request->hasFile('featured_image_file') && $request->file('featured_image_file')->isValid()) {
            $uploaded = $this->mediaService->uploadImage(
                $request->file('featured_image_file'),
                $request->input('image_alt'),
                Auth::id(),
                'blogs/featured'
            );
            $tempBlog->featured_image = $uploaded->file_path;
        }

        $tempBlog->setRelation('category', $category);
        $tempBlog->setRelation('tags', collect());

        $relatedBlogs = Blog::with('category')
            ->publiclyVisible()
            ->orderByDesc('published_at')
            ->limit(5)
            ->get();

        return view('frontend.blogs.show', [
            'blog' => $tempBlog,
            'relatedBlogs' => $relatedBlogs,
            'isPreview' => true,
        ]);
    }

    /**
     * AJAX slug generator & uniqueness checker for Add/Edit Blog screen.
     */
    public function checkSlug(Request $request): JsonResponse
    {
        $raw = (string) $request->input('slug', $request->input('title', ''));
        $ignoreId = $request->filled('ignore_id') ? (int) $request->input('ignore_id') : null;

        $uniqueSlug = Blog::generateUniqueSlug($raw, $ignoreId);

        return response()->json([
            'slug' => $uniqueSlug,
        ]);
    }

    private function validateAndPrepare(Request $request, ?Blog $existing = null): array
    {
        // Normalize slug prior to validation
        $rawSlug = trim((string) ($request->input('slug') ?: $request->input('title')));
        $rawSlug = preg_replace('/\.html$/i', '', $rawSlug);
        $normalizedSlug = Str::slug($rawSlug);
        if (! $normalizedSlug) {
            $normalizedSlug = Blog::generateUniqueSlug((string) $request->input('title', 'blog-post'), $existing?->id);
        }
        $request->merge(['slug' => $normalizedSlug]);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('blogs', 'slug')->ignore($existing?->id),
            ],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'content' => ['required', 'string'],
            'author_name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'tags' => ['nullable', 'string', 'max:500'],

            // Images
            'featured_image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'existing_featured_image' => ['nullable', 'string', 'max:500'],
            'remove_featured_image' => ['nullable', 'boolean'],
            'image_alt' => ['nullable', 'string', 'max:255'],

            // SEO Settings
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'focus_keyword' => ['nullable', 'string', 'max:180'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
            'robots_index' => ['nullable', 'boolean'],
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string', 'max:500'],
            'og_image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'og_image' => ['nullable', 'string', 'max:500'],
            'twitter_title' => ['nullable', 'string', 'max:255'],
            'twitter_description' => ['nullable', 'string', 'max:500'],
            'twitter_image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'twitter_image' => ['nullable', 'string', 'max:500'],

            // Publishing Settings
            'publish_mode' => ['nullable', Rule::in(['draft', 'publish_now', 'schedule'])],
            'status' => ['nullable', Rule::in(['draft', 'published', 'scheduled'])],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        // Determine featured image
        $featuredImage = $existing?->featured_image;
        if ($request->boolean('remove_featured_image')) {
            $featuredImage = null;
        }
        if (! empty($validated['existing_featured_image'])) {
            $featuredImage = ltrim($validated['existing_featured_image'], '/');
            if (str_starts_with($featuredImage, 'storage/')) {
                $featuredImage = substr($featuredImage, 8);
            }
        }
        if ($request->hasFile('featured_image_file')) {
            $media = $this->mediaService->uploadImage(
                $request->file('featured_image_file'),
                $validated['image_alt'] ?? $validated['title'],
                Auth::id(),
                'blogs/featured'
            );
            $featuredImage = $media->file_path;
        }

        // OG image
        $ogImage = $validated['og_image'] ?? $existing?->og_image;
        if ($request->hasFile('og_image_file')) {
            $ogMedia = $this->mediaService->uploadImage(
                $request->file('og_image_file'),
                $validated['og_title'] ?? $validated['title'],
                Auth::id(),
                'blogs/social'
            );
            $ogImage = $ogMedia->file_path;
        }

        // Twitter image
        $twitterImage = $validated['twitter_image'] ?? $existing?->twitter_image;
        if ($request->hasFile('twitter_image_file')) {
            $twMedia = $this->mediaService->uploadImage(
                $request->file('twitter_image_file'),
                $validated['twitter_title'] ?? $validated['title'],
                Auth::id(),
                'blogs/social'
            );
            $twitterImage = $twMedia->file_path;
        }

        // Resolve publishing status + published_at
        $mode = $validated['publish_mode'] ?? null;
        $status = $validated['status'] ?? ($existing?->status ?? 'draft');
        $publishedAt = ! empty($validated['published_at'])
            ? Carbon::parse($validated['published_at'])
            : ($existing?->published_at ?? null);

        if ($mode === 'draft') {
            $status = 'draft';
        } elseif ($mode === 'schedule') {
            $publishedAt = $publishedAt ?: now()->addHour();
            $status = $publishedAt->gt(now()) ? 'scheduled' : 'published';
        } elseif ($mode === 'publish_now') {
            $status = 'published';
            if (! $publishedAt || ($existing === null && $publishedAt->gt(now()))) {
                // Keep custom backdate if provided in the past, otherwise now()
                $publishedAt = ($publishedAt && $publishedAt->lte(now())) ? $publishedAt : now();
            } elseif ($publishedAt->gt(now())) {
                // If user clicked Publish Now while a future date was left in the picker, publish immediately
                $publishedAt = now();
            }
        } else {
            if ($status === 'scheduled') {
                $publishedAt = $publishedAt ?: now()->addHour();
                if ($publishedAt->lte(now())) {
                    $status = 'published';
                }
            } elseif ($status === 'published') {
                if ($publishedAt && $publishedAt->gt(now())) {
                    $status = 'scheduled';
                } else {
                    $publishedAt = $publishedAt ?: now();
                }
            }
        }

        $cleanContent = HtmlSanitizer::clean($validated['content']);
        $excerpt = ($validated['excerpt'] ?? null) ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($cleanContent))), 155);

        return [
            'attributes' => [
                'title' => $validated['title'],
                'slug' => $validated['slug'],
                'excerpt' => $excerpt,
                'content' => $cleanContent,
                'featured_image' => $featuredImage,
                'image_alt' => ($validated['image_alt'] ?? null) ?: $validated['title'],
                'author_id' => $existing?->author_id ?: Auth::id(),
                'author_name' => $validated['author_name'],
                'category_id' => $validated['category_id'],
                'meta_title' => ($validated['meta_title'] ?? null) ?: null,
                'meta_description' => ($validated['meta_description'] ?? null) ?: null,
                'focus_keyword' => ($validated['focus_keyword'] ?? null) ?: null,
                'canonical_url' => ($validated['canonical_url'] ?? null) ?: null,
                'robots_index' => $request->has('robots_index') ? $request->boolean('robots_index') : true,
                'og_title' => ($validated['og_title'] ?? null) ?: null,
                'og_description' => ($validated['og_description'] ?? null) ?: null,
                'og_image' => $ogImage ?: null,
                'twitter_title' => ($validated['twitter_title'] ?? null) ?: null,
                'twitter_description' => ($validated['twitter_description'] ?? null) ?: null,
                'twitter_image' => $twitterImage ?: null,
                'status' => $status,
                'is_featured' => $request->boolean('is_featured'),
                'published_at' => $publishedAt,
                'reading_time' => Blog::calculateReadingTime($cleanContent),
            ],
            'tags' => $validated['tags'] ?? '',
        ];
    }

    private function statusMessage(Blog $blog, string $verb): string
    {
        return match ($blog->status) {
            'published' => "Blog {$verb} and published live at /blogs/{$blog->slug}!",
            'scheduled' => "Blog {$verb} and scheduled for " . $blog->published_at?->format('M j, Y g:i A') . '.',
            default => "Blog {$verb} as Draft.",
        };
    }
}
