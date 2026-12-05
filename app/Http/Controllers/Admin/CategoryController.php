<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::query()->withCount('blogs')
            ->orderBy('sort_order')->orderBy('name')->get();
        $editing = request('edit') ? Category::find(request('edit')) : null;

        return view('admin.categories.index', compact('categories', 'editing'));
    }

    public function store(CategoryRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = $data['slug'] ?: Str::slug($data['name']);
        Category::create($data);

        return redirect('/admin/categories')->with('success', 'Category created.');
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $data = $request->validated();
        $data['slug'] = $data['slug'] ?: Str::slug($data['name']);
        $category->update($data);

        return redirect('/admin/categories')->with('success', 'Category updated.');
    }

    public function destroy(Category $category)
    {
        $count = $category->blogs()->count();
        $category->delete(); // blogs keep working; their category becomes empty (FK nullOnDelete)

        return redirect('/admin/categories')->with('success',
            $count ? "Category deleted. {$count} blog(s) now have no category — set one when editing." : 'Category deleted.');
    }
}
