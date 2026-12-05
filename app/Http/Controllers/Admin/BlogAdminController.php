<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BlogRequest;
use App\Models\Blog;
use App\Models\BlogSlugRedirect;
use App\Models\Category;
use App\Models\Media;
use App\Models\Tag;
use App\Support\ContentNormalizer;
use App\Support\HtmlSanitizer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BlogAdminController extends Controller
{
    public function index(Request $request)
    {
        $blogs = Blog::query()->with(['category', 'user'])
            ->when($request->query('q'), fn ($query, $q) => $query->where(fn ($w) => $w
                ->where('title', 'like', "%{$q}%")
                ->orWhere('excerpt', 'like', "%{$q}%")
                ->orWhere('content', 'like', "%{$q}%")))
            ->when($request->query('category'), fn ($query, $c) => $query->where('category_id', $c))
            ->when($request->query('status'), function ($query, $status) {
                return match ($status) {
                    'published' => $query->visible(),
                    'draft' => $query->draft(),
                    'scheduled' => $query->scheduled(),
                    default => $query,
                };
            })
            ->when($request->query('featured'), fn ($query) => $query->where('is_featured', true))
            ->latest('updated_at')
            ->paginate(15)->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('admin.blogs.index', compact('blogs', 'categories'));
    }

    public function create()
    {
        return view('admin.blogs.create', $this->formData(new Blog));
    }

    public function store(BlogRequest $request)
    {
        $data = $this->prepareData($request);
        $data['slug'] = $data['slug'] ?: Blog::uniqueSlug($data['title']);
        $data['user_id'] = $request->user()->id;

        $blog = Blog::create($data);
        $this->syncTags($blog, $request->input('tags', ''));

        return redirect('/admin/blogs/'.$blog->id.'/edit')
            ->with('success', 'Blog saved as '.$this->statusLabel($blog).'.');
    }

    public function edit(Blog $blog)
    {
        return view('admin.blogs.edit', $this->formData($blog));
    }

    public function update(BlogRequest $request, Blog $blog)
    {
        $wasVisible = $blog->isVisible();
        $oldSlug = $blog->slug;

        $data = $this->prepareData($request, $blog);
        $data['slug'] = $data['slug'] ?: Blog::uniqueSlug($data['title'], $blog->id);

        $blog->update($data);
        $this->syncTags($blog, $request->input('tags', ''));

        // Published slug changed -> 301 the old URL to the new one.
        if ($wasVisible && $oldSlug !== $blog->slug) {
            BlogSlugRedirect::query()->updateOrCreate(
                ['old_slug' => $oldSlug],
                ['blog_id' => $blog->id]
            );
            BlogSlugRedirect::query()->where('old_slug', $blog->slug)->delete();
        }

        return redirect('/admin/blogs/'.$blog->id.'/edit')
            ->with('success', 'Blog updated ('.$this->statusLabel($blog).').');
    }

    public function destroy(Blog $blog)
    {
        $blog->delete(); // soft delete — recoverable from the database if needed

        return redirect('/admin/blogs')->with('success', 'Blog deleted.');
    }

    public function duplicate(Blog $blog)
    {
        $copy = $blog->replicate();
        $copy->title = Str::limit($blog->title.' (Copy)', 250, '');
        $copy->slug = Blog::uniqueSlug($copy->title);
        $copy->status = 'draft';
        $copy->published_at = null;
        $copy->is_featured = false;
        $copy->save();
        $copy->tags()->sync($blog->tags->pluck('id'));

        return redirect('/admin/blogs/'.$copy->id.'/edit')->with('success', 'Blog duplicated as a draft.');
    }

    public function preview(Blog $blog)
    {
        $blog->load(['category', 'tags']);

        $related = Blog::query()->visible()
            ->where('id', '!=', $blog->id)
            ->when($blog->category_id, fn ($q) => $q->where('category_id', $blog->category_id))
            ->orderByDesc('published_at')->limit(5)->get();

        return view('blogs.show', [
            'blog' => $blog,
            'related' => $related,
            'preview' => true,
        ]);
    }

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:blogs,id'],
            'bulk_action' => ['required', 'string', 'in:publish,draft,feature,unfeature,delete'],
        ]);

        $blogs = Blog::whereIn('id', $data['ids'])->get();
        foreach ($blogs as $blog) {
            match ($data['bulk_action']) {
                'publish' => $blog->update(['status' => 'published', 'published_at' => $blog->published_at ?: now()]),
                'draft' => $blog->update(['status' => 'draft']),
                'feature' => $blog->update(['is_featured' => true]),
                'unfeature' => $blog->update(['is_featured' => false]),
                'delete' => $blog->delete(),
                default => null,
            };
        }

        return back()->with('success', 'Bulk action applied to '.$blogs->count().' blog(s).');
    }

    // ---------------------------------------------------------------

    private function formData(Blog $blog): array
    {
        return [
            'blog' => $blog,
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
            'mediaImages' => Media::latest()->limit(100)->get(),
            'allTags' => Tag::orderBy('name')->pluck('name'),
            'tagsValue' => $blog->exists ? $blog->tags->pluck('name')->implode(', ') : '',
        ];
    }

    private function prepareData(BlogRequest $request, ?Blog $blog = null): array
    {
        $data = $request->validated();
        $action = $request->input('action', 'draft');

        $content = HtmlSanitizer::clean($request->input('content', ''));
        $data['content'] = ContentNormalizer::normalize($content);
        $data['reading_time'] = Blog::calculateReadingTime($data['content']);

        $data['status'] = match ($action) {
            'publish' => 'published',
            'schedule' => 'scheduled',
            default => 'draft',
        };

        if ($action === 'publish') {
            $data['published_at'] = $blog?->published_at ?? now();
        } elseif ($action === 'schedule') {
            $data['published_at'] = Carbon::parse($request->input('scheduled_at'));
        } else {
            $data['published_at'] = $blog?->published_at; // keep original date if any
        }

        $data['is_featured'] = $request->boolean('is_featured');
        $data['robots'] = $request->input('robots') ?: 'index,follow';
        unset($data['featured_image'], $data['featured_image_path'], $data['scheduled_at'], $data['action'], $data['tags']);

        // Featured image: new upload wins, then a media-library choice, then existing.
        if ($request->hasFile('featured_image')) {
            $file = $request->file('featured_image');
            $path = $file->store('media/'.now()->format('Y/m'), 'public');
            Media::create([
                'user_id' => $request->user()->id,
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'disk' => 'public',
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'alt_text' => $request->input('featured_image_alt'),
            ]);
            $data['featured_image'] = $path;
        } elseif ($request->filled('featured_image_path')) {
            $data['featured_image'] = $request->input('featured_image_path');
        } elseif ($blog) {
            $data['featured_image'] = $blog->featured_image;
        } else {
            $data['featured_image'] = null;
        }

        return $data;
    }

    private function syncTags(Blog $blog, ?string $tagsInput): void
    {
        $ids = [];
        foreach (array_filter(array_map('trim', explode(',', $tagsInput ?? ''))) as $name) {
            $tag = Tag::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            );
            $ids[] = $tag->id;
        }
        $blog->tags()->sync($ids);
    }

    private function statusLabel(Blog $blog): string
    {
        if ($blog->isVisible()) {
            return 'published';
        }

        return $blog->status === 'scheduled' ? 'scheduled' : 'draft';
    }
}
