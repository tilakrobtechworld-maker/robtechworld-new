@extends('admin.layouts.app')

@section('title', 'Categories Management')
@section('heading', 'Blog Categories')

@push('styles')
<style>
  .cat-layout {
    display: grid;
    grid-template-columns: 390px 1fr;
    gap: 24px;
    align-items: start;
  }
  @media (max-width: 1024px) {
    .cat-layout { grid-template-columns: 1fr; }
  }
</style>
@endpush

@section('content')
  <div class="cat-layout">
    <!-- Create / Edit Category Form -->
    <div class="cms-card">
      <div class="cms-card-header">
        <h2>{{ $editCategory ? 'Edit Category: ' . $editCategory->name : 'Add New Category' }}</h2>
        @if($editCategory)
          <a href="{{ route('admin.categories.index') }}" class="btn-cms btn-cms-outline btn-cms-sm">Cancel</a>
        @endif
      </div>
      <div class="cms-card-body">
        <form method="POST" action="{{ $editCategory ? route('admin.categories.update', $editCategory) : route('admin.categories.store') }}">
          @csrf
          @if($editCategory)
            @method('PUT')
          @endif

          <div class="form-field">
            <label class="form-label" for="catName">Category Name *</label>
            <input type="text"
                   id="catName"
                   name="name"
                   value="{{ old('name', $editCategory?->name) }}"
                   class="form-control"
                   required
                   placeholder="e.g., AI & Generative SEO" />
          </div>

          <div class="form-field">
            <label class="form-label" for="catSlug">Category Slug *</label>
            <input type="text"
                   id="catSlug"
                   name="slug"
                   value="{{ old('slug', $editCategory?->slug) }}"
                   class="form-control"
                   placeholder="auto-generated-from-name" />
            <div class="form-hint">Used in filter URLs: <code>/blogs.html?category=slug</code></div>
          </div>

          <div class="form-field">
            <label class="form-label" for="catBadge">Badge Color Style</label>
            <select id="catBadge" name="badge_color" class="form-control">
              <option value="blue" {{ old('badge_color', $editCategory?->badge_color ?? 'blue') === 'blue' ? 'selected' : '' }}>Royal Blue (#1E54A3)</option>
              <option value="red" {{ old('badge_color', $editCategory?->badge_color) === 'red' ? 'selected' : '' }}>Crimson Red (#D9232E)</option>
            </select>
          </div>

          <div class="form-field">
            <label class="form-label" for="catDesc">Category Description</label>
            <textarea id="catDesc"
                      name="description"
                      rows="3"
                      class="form-control"
                      placeholder="Brief overview of articles in this category...">{{ old('description', $editCategory?->description) }}</textarea>
          </div>

          <div class="form-field">
            <label class="form-label" for="catSeoTitle">Category SEO Title</label>
            <input type="text"
                   id="catSeoTitle"
                   name="seo_title"
                   value="{{ old('seo_title', $editCategory?->seo_title) }}"
                   class="form-control"
                   placeholder="e.g., AI SEO Guides & Strategies | Rob Tech World" />
          </div>

          <div class="form-field">
            <label class="form-label" for="catMetaDesc">Category Meta Description</label>
            <textarea id="catMetaDesc"
                      name="meta_description"
                      rows="2"
                      class="form-control"
                      placeholder="Meta description for category archive view...">{{ old('meta_description', $editCategory?->meta_description) }}</textarea>
          </div>

          <button type="submit" class="btn-cms btn-cms-primary" style="width:100%;">
            {{ $editCategory ? 'Save Category Changes' : 'Create Category' }}
          </button>
        </form>
      </div>
    </div>

    <!-- Existing Categories Table -->
    <div class="cms-card">
      <div class="cms-card-header">
        <h2>Existing Categories ({{ $categories->count() }})</h2>
      </div>
      <div class="cms-table-wrap">
        <table class="cms-table">
          <thead>
            <tr>
              <th>Category</th>
              <th>Slug</th>
              <th>Published Blogs</th>
              <th>Total Blogs</th>
              <th style="text-align:right;">Actions &amp; Safe Reassignment</th>
            </tr>
          </thead>
          <tbody>
            @foreach($categories as $cat)
              <tr>
                <td>
                  <strong style="color:var(--rtw-navy);display:block;">{{ $cat->name }}</strong>
                  @if($cat->description)
                    <span style="font-size:0.78rem;color:var(--rtw-muted);display:block;max-width:260px;">{{ \Illuminate\Support\Str::limit($cat->description, 75) }}</span>
                  @endif
                </td>
                <td><code>{{ $cat->slug }}</code></td>
                <td>
                  <span class="badge-status badge-published">{{ $cat->published_blogs_count }} Published</span>
                </td>
                <td>{{ $cat->total_blogs_count }}</td>
                <td style="text-align:right;">
                  <div style="display:inline-flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
                    <a href="{{ route('blogs.index', ['category' => $cat->slug]) }}" target="_blank" class="btn-cms btn-cms-outline btn-cms-sm">View</a>
                    <a href="{{ route('admin.categories.index', ['edit' => $cat->id]) }}" class="btn-cms btn-cms-outline btn-cms-sm">Edit</a>

                    <form method="POST"
                          action="{{ route('admin.categories.destroy', $cat) }}"
                          data-confirm-title="Delete Category &ldquo;{{ $cat->name }}&rdquo;?"
                          data-confirm="{{ $cat->total_blogs_count > 0 ? 'If a reassignment category is chosen, dependent blogs will be moved safely; otherwise deletion will be blocked to protect published blogs. Continue?' : 'Delete this empty category permanently?' }}"
                          style="display:inline-flex;align-items:center;gap:6px;">
                      @csrf
                      @method('DELETE')
                      @if($cat->total_blogs_count > 0 && $categories->count() > 1)
                        <select name="reassign_category_id" class="form-control" style="width:155px;padding:5px 8px;font-size:0.76rem;" title="Reassign dependent blogs before deleting">
                          <option value="">Reassign blogs to...</option>
                          @foreach($categories as $other)
                            @if($other->id !== $cat->id)
                              <option value="{{ $other->id }}">{{ $other->name }}</option>
                            @endif
                          @endforeach
                        </select>
                      @endif
                      <button type="submit" class="btn-cms btn-cms-danger btn-cms-sm">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  (() => {
    const nameEl = document.getElementById('catName');
    const slugEl = document.getElementById('catSlug');
    const isEditing = {{ $editCategory ? 'true' : 'false' }};
    let manual = isEditing;

    slugEl.addEventListener('input', () => { manual = true; });
    nameEl.addEventListener('input', () => {
      if (!manual) {
        slugEl.value = nameEl.value
          .toLowerCase()
          .trim()
          .replace(/[^a-z0-9\s-]/g, '')
          .replace(/\s+/g, '-')
          .replace(/-+/g, '-');
      }
    });
  })();
</script>
@endpush
