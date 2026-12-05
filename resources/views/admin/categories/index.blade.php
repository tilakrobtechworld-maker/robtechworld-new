@extends('layouts.admin')

@section('title', 'Categories')
@section('page_title', 'Categories')

@section('content')
  <div class="card">
    <h2>{{ $editing ? 'Edit Category' : 'Add New Category' }}</h2>
    <form method="POST" action="{{ $editing ? '/admin/categories/'.$editing->id : '/admin/categories' }}">
      @csrf
      @if ($editing) @method('PUT') @endif
      <div class="field">
        <label for="category-name">Name *</label>
        <input type="text" id="category-name" name="name" value="{{ old('name', $editing?->name) }}" required />
      </div>
      <div class="field">
        <label for="category-slug">Slug</label>
        <input type="text" id="category-slug" name="slug" value="{{ old('slug', $editing?->slug) }}" data-touched="{{ $editing ? '1' : '0' }}" placeholder="auto-generated-from-name" />
      </div>
      <div class="field">
        <label for="description">Description</label>
        <input type="text" id="description" name="description" value="{{ old('description', $editing?->description) }}" />
      </div>
      <div class="field">
        <label for="sort_order">Sort Order</label>
        <input type="number" id="sort_order" name="sort_order" min="0" value="{{ old('sort_order', $editing?->sort_order ?? 0) }}" style="max-width:160px;" />
      </div>
      <button class="btn btn-primary" type="submit">{{ $editing ? 'Update Category' : 'Add Category' }}</button>
      @if ($editing)
        <a class="btn" href="/admin/categories">Cancel</a>
      @endif
    </form>
  </div>

  <div class="card" style="padding:8px 18px;">
    @if ($categories->isEmpty())
      <p class="empty">No categories yet.</p>
    @else
    <table class="admin-table">
      <thead><tr><th>Name</th><th>Slug</th><th>Blogs</th><th>Actions</th></tr></thead>
      <tbody>
        @foreach ($categories as $category)
        <tr>
          <td><strong>{{ $category->name }}</strong></td>
          <td>{{ $category->slug }}</td>
          <td>{{ $category->blogs_count }}</td>
          <td>
            <div class="row-actions">
              <a class="btn btn-sm" href="/admin/categories?edit={{ $category->id }}">Edit</a>
              <form method="POST" action="/admin/categories/{{ $category->id }}" onsubmit="return confirm('Delete this category? Its blogs will have no category.');">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-red" type="submit">Delete</button>
              </form>
            </div>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
    @endif
  </div>
@endsection
