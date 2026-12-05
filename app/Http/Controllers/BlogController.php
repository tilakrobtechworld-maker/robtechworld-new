<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\BlogSlugRedirect;
use App\Models\Category;
use App\Models\Setting;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    /** Public listing — replaces the old static blogs.html, same design. */
    public function index(Request $request)
    {
        $categorySlug = $request->query('category');
        $category = null;
        if ($categorySlug) {
            $category = Category::query()->where('slug', $categorySlug)->first();
            abort_if(! $category, 404);
        }

        $base = Blog::query()->visible()->with('category');

        $total = (clone $base)->count();

        // Featured hero (first featured post) — only on the unfiltered listing,
        // exactly like the original page. It is excluded from the grid below.
        $featured = null;
        if (! $category) {
            $featured = (clone $base)->where('is_featured', true)
                ->orderByDesc('published_at')->orderByDesc('id')->first();
        }

        $blogs = (clone $base)
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->when($featured, fn ($q) => $q->where('id', '!=', $featured->id))
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(Setting::postsPerPage())
            ->withQueryString();

        $categories = Category::query()
            ->withCount(['blogs as visible_count' => fn ($q) => $q->visible()])
            ->orderBy('sort_order')->orderBy('name')
            ->get();

        return view('blogs.index', compact('blogs', 'featured', 'category', 'categories', 'total'));
    }

    /** Single post at /blogs/{slug} — replaces blogs/{slug}.html. */
    public function show(Request $request, string $slug)
    {
        // Legacy URLs: /blogs/old-post.html -> 301 /blogs/old-post
        if (str_ends_with($slug, '.html')) {
            return redirect('/blogs/'.substr($slug, 0, -5), 301);
        }

        $blog = Blog::query()->visible()->with(['category', 'tags'])
            ->where('slug', $slug)->first();

        if (! $blog) {
            // Renamed slug? Send the old URL to the current one (301, SEO-safe).
            $redirect = BlogSlugRedirect::query()->where('old_slug', $slug)
                ->with('blog')->first();
            if ($redirect && $redirect->blog && $redirect->blog->isVisible()) {
                return redirect('/blogs/'.$redirect->blog->slug, 301);
            }
            abort(404);
        }

        $related = Blog::query()->visible()->with('category')
            ->where('id', '!=', $blog->id)
            ->when($blog->category_id, fn ($q) => $q->where('category_id', $blog->category_id))
            ->orderByDesc('published_at')->orderByDesc('id')
            ->limit(5)->get();

        if ($related->count() < 5) {
            $fill = Blog::query()->visible()
                ->where('id', '!=', $blog->id)
                ->whereNotIn('id', $related->pluck('id'))
                ->orderByDesc('published_at')->orderByDesc('id')
                ->limit(5 - $related->count())->get();
            $related = $related->concat($fill);
        }

        return view('blogs.show', compact('blog', 'related'));
    }
}
