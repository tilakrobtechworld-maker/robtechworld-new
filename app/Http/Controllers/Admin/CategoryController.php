<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::withCount([
            'blogs as total_blogs_count',
            'blogs as published_blogs_count' => fn ($q) => $q->whereIn('status', ['published', 'scheduled']),
            'blogs as draft_blogs_count' => fn ($q) => $q->where('status', 'draft'),
        ])->orderBy('name')->get();

        $editCategory = null;
        if ($request->filled('edit')) {
            $editCategory = Category::find($request->query('edit'));
        }

        return view('admin.categories.index', compact('categories', 'editCategory'));
    }

    public function store(Request $request): RedirectResponse
    {
        $slug = Str::slug($request->input('slug') ?: $request->input('name'));
        $request->merge(['slug' => $slug ?: Category::generateUniqueSlug((string) $request->input('name', 'category'))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:categories,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'badge_color' => ['nullable', Rule::in(['blue', 'red'])],
        ]);

        $validated['badge_color'] = $validated['badge_color'] ?? 'blue';

        Category::create($validated);

        return redirect()->route('admin.categories.index')
            ->with('success', "Category \"{$validated['name']}\" created successfully.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $slug = Str::slug($request->input('slug') ?: $request->input('name'));
        $request->merge(['slug' => $slug ?: Category::generateUniqueSlug((string) $request->input('name'), $category->id)]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'required',
                'string',
                'max:140',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('categories', 'slug')->ignore($category->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'badge_color' => ['nullable', Rule::in(['blue', 'red'])],
        ]);

        $validated['badge_color'] = $validated['badge_color'] ?? $category->badge_color ?? 'blue';

        $category->update($validated);

        return redirect()->route('admin.categories.index')
            ->with('success', "Category \"{$category->name}\" updated successfully.");
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $totalBlogs = $category->blogs()->count();
        $publishedCount = $category->blogs()->whereIn('status', ['published', 'scheduled'])->count();

        $reassignId = $request->input('reassign_category_id');

        if ($totalBlogs > 0) {
            if (! $reassignId) {
                $msg = $publishedCount > 0
                    ? "Cannot delete \"{$category->name}\" because {$publishedCount} published/scheduled blog(s) (and {$totalBlogs} total) depend on it. Please select a target category to reassign those blogs first."
                    : "Cannot delete \"{$category->name}\" because {$totalBlogs} draft blog(s) are assigned to it. Please select a category to reassign them first.";

                return redirect()->route('admin.categories.index')
                    ->withErrors(['delete_category' => $msg]);
            }

            $target = Category::where('id', '!=', $category->id)->find($reassignId);
            if (! $target) {
                return redirect()->route('admin.categories.index')
                    ->withErrors(['delete_category' => 'Please choose a valid different category for reassignment.']);
            }

            $category->blogs()->update(['category_id' => $target->id]);
        }

        $name = $category->name;
        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', "Category \"{$name}\" deleted" . ($totalBlogs > 0 ? " and {$totalBlogs} blog(s) reassigned." : '.'));
    }
}
