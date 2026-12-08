<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Category;
use App\Models\SiteSetting;
use App\Models\SlugRedirect;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class FrontendBlogController extends Controller
{
    /**
     * Dynamic Blog Listing Page (`/blogs.html` and `/blogs`).
     * Preserves 100% of the existing Rob Tech World blogs.html design, hero, category tabs,
     * featured blog card, responsive grid, Load More / pagination, and SEO tags.
     */
    public function index(Request $request): View|JsonResponse
    {
        // Auto-promote any scheduled blogs whose time has arrived
        Blog::where('status', 'scheduled')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->update(['status' => 'published']);

        $activeCategorySlug = $request->query('category', 'all');
        $perPage = (int) SiteSetting::getValue('blogs_per_page', 12);
        if ($perPage < 3) {
            $perPage = 12;
        }

        $categories = Category::withCount([
            'blogs as published_blogs_count' => fn ($q) => $q->publiclyVisible(),
        ])->orderBy('id')->get();

        $totalPublishedCount = Blog::publiclyVisible()->count();

        $activeCategory = null;
        if ($activeCategorySlug && $activeCategorySlug !== 'all') {
            $activeCategory = $categories->firstWhere('slug', $activeCategorySlug);
        }

        // Featured blog(s): show latest featured published blog in the Featured hero card when viewing "all" on page 1
        $featuredBlogs = Blog::with(['category', 'author'])
            ->publiclyVisible()
            ->where('is_featured', true)
            ->when($activeCategory, fn ($q) => $q->where('category_id', $activeCategory->id))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        // Fallback if no blog is explicitly marked featured: highlight the latest published article
        $primaryFeatured = $featuredBlogs->first();
        if (! $primaryFeatured && ! $activeCategory && (int) $request->query('page', 1) === 1) {
            $primaryFeatured = Blog::with(['category', 'author'])
                ->publiclyVisible()
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->first();
        }

        $gridQuery = Blog::with(['category', 'author'])
            ->publiclyVisible()
            ->when($activeCategory, fn ($q) => $q->where('category_id', $activeCategory->id))
            ->when($primaryFeatured && ! $request->ajax() && ! $request->expectsJson(), fn ($q) => $q->where('id', '!=', $primaryFeatured->id))
            ->when($primaryFeatured && ($request->ajax() || $request->expectsJson()), fn ($q) => $q->where('id', '!=', $primaryFeatured->id))
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        $blogs = $gridQuery->paginate($perPage)->withQueryString();

        // Support AJAX "Load More" and dynamic category tab filtering seamlessly!
        if ($request->ajax() || $request->query('ajax') === '1') {
            $cardsHtml = view('frontend.blogs._cards', ['blogs' => $blogs])->render();
            $featuredHtml = $primaryFeatured
                ? view('frontend.blogs._featured', ['featuredBlog' => $primaryFeatured])->render()
                : '';

            return response()->json([
                'cards_html' => $cardsHtml,
                'featured_html' => $featuredHtml,
                'has_more' => $blogs->hasMorePages(),
                'next_page' => $blogs->currentPage() + 1,
                'total_in_filter' => $blogs->total() + ($primaryFeatured ? 1 : 0),
            ]);
        }

        $pageTitle = $activeCategory
            ? ($activeCategory->seo_title ?: "{$activeCategory->name} Articles & Insights | Rob Tech World")
            : SiteSetting::getValue('blog_page_title', 'Blogs & Insights | Rob Tech World — SEO, Web Design & Digital Growth');

        $metaDescription = $activeCategory
            ? ($activeCategory->meta_description ?: "Explore {$activeCategory->name} articles, strategies, and digital growth insights from Rob Tech World.")
            : SiteSetting::getValue('blog_page_meta_description', 'Read digital strategy articles, technical SEO guides, Google algorithm updates, and conversion UX insights from Rob Tech World.');

        $heroHeading = SiteSetting::getValue('blog_hero_heading', 'Digital Growth Insights & Playbooks');

        return view('frontend.blogs.index', compact(
            'blogs',
            'categories',
            'totalPublishedCount',
            'activeCategory',
            'activeCategorySlug',
            'primaryFeatured',
            'featuredBlogs',
            'pageTitle',
            'metaDescription',
            'heroHeading'
        ));
    }

    /**
     * Legacy `.html` individual blog URL redirector:
     * `/blogs/{slug}.html` -> 301 Permanent Redirect to `/blogs/{slug}`
     * Preserves all existing search engine equity and bookmarks!
     */
    public function redirectLegacyHtml(string $slug): RedirectResponse
    {
        $cleanSlug = preg_replace('/\.html$/i', '', $slug);

        // Check if slug itself changed afterwards
        $redirect = SlugRedirect::with('blog')->where('old_slug', $cleanSlug)->first();
        if ($redirect && $redirect->blog && $redirect->blog->isPubliclyVisible()) {
            return redirect()->route('blogs.show', ['slug' => $redirect->blog->slug], 301);
        }

        return redirect()->route('blogs.show', ['slug' => $cleanSlug], 301);
    }

    /**
     * Dynamic Individual Blog Detail Page (`/blogs/{slug}`).
     */
    public function show(string $slug): View|RedirectResponse|Response
    {
        // Auto-promote due scheduled blogs
        Blog::where('status', 'scheduled')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->update(['status' => 'published']);

        $blog = Blog::with(['category', 'tags', 'author'])
            ->where('slug', $slug)
            ->first();

        if (! $blog) {
            // Check 301 slug redirects table!
            $redirect = SlugRedirect::with('blog')->where('old_slug', $slug)->first();
            if ($redirect && $redirect->blog && $redirect->blog->isPubliclyVisible()) {
                return redirect()->route('blogs.show', ['slug' => $redirect->blog->slug], 301);
            }

            return $this->renderBlog404();
        }

        // Draft or future-scheduled blogs MUST NEVER appear publicly -> return proper 404
        if (! $blog->isPubliclyVisible()) {
            return $this->renderBlog404();
        }

        // Increment view counter safely
        $blog->increment('views_count');

        // Fetch Related Blogs (same category first, fallback to latest)
        $relatedBlogs = Blog::with('category')
            ->publiclyVisible()
            ->where('id', '!=', $blog->id)
            ->where('category_id', $blog->category_id)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        if ($relatedBlogs->count() < 5) {
            $fallback = Blog::with('category')
                ->publiclyVisible()
                ->whereNotIn('id', $relatedBlogs->pluck('id')->push($blog->id))
                ->orderByDesc('published_at')
                ->limit(5 - $relatedBlogs->count())
                ->get();
            $relatedBlogs = $relatedBlogs->concat($fallback);
        }

        return view('frontend.blogs.show', [
            'blog' => $blog,
            'relatedBlogs' => $relatedBlogs,
            'isPreview' => false,
        ]);
    }

    /**
     * Dynamic XML Sitemap for published blogs (`/sitemap-blogs.xml` & `/sitemap.xml`).
     */
    public function sitemap(): Response
    {
        Blog::where('status', 'scheduled')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->update(['status' => 'published']);

        $blogs = Blog::publiclyVisible()
            ->where('robots_index', true)
            ->orderByDesc('published_at')
            ->get();

        $baseUrl = rtrim(config('app.url') ?: request()->getSchemeAndHttpHost(), '/');
        // Use current request host if running on preview/staging so links resolve cleanly, or configured canonical in production
        $host = request()->getSchemeAndHttpHost() ?: $baseUrl;

        $xml = view('frontend.sitemap', [
            'blogs' => $blogs,
            'host' => rtrim($host, '/'),
        ])->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    private function renderBlog404(): Response
    {
        $recentBlogs = Blog::with('category')
            ->publiclyVisible()
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return response()->view('errors.404', ['recentBlogs' => $recentBlogs], 404);
    }
}
