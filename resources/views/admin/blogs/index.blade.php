@extends('layouts.admin')

@section('title', 'All Blogs')
@section('page_title', 'All Blogs')

@section('content')
  <div class="toolbar">
    <a class="btn btn-primary" href="/admin/blogs/create">＋ Add New Blog</a>
  </div>

  <form method="GET" action="/admin/blogs" class="toolbar filters">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search blogs…" aria-label="Search blogs" />
    <select name="category" aria-label="Filter by category">
      <option value="">All Categories</option>
      @foreach ($categories as $cat)
        <option value="{{ $cat->id }}" {{ (string) request('category') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
      @endforeach
    </select>
    <select name="status" aria-label="Filter by status">
      <option value="">All Statuses</option>
      <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
      <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
      <option value="scheduled" {{ request('status') === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
    </select>
    <label class="checkline" style="margin:0;">
      <input type="checkbox" name="featured" value="1" {{ request('featured') ? 'checked' : '' }} /> Featured only
    </label>
    <button class="btn" type="submit">Filter</button>
    @if (count(request()->query()) > 0)
      <a class="btn" href="/admin/blogs">Clear</a>
    @endif
  </form>

  <form method="POST" action="/admin/blogs/bulk" id="bulk-form">
    @csrf
    <div class="toolbar">
      <select name="bulk_action" id="bulk_action" aria-label="Bulk action" style="width:auto;">
        <option value="publish">Publish</option>
        <option value="draft">Move to Draft</option>
        <option value="feature">Mark Featured</option>
        <option value="unfeature">Unmark Featured</option>
        <option value="delete">Delete</option>
      </select>
      <button class="btn" type="submit" data-confirm="Apply this action to the selected blog(s)?">Apply Bulk Action</button>
    </div>

    <div class="card" style="padding:8px 18px;">
      @if ($blogs->isEmpty())
        <p class="empty">No blogs match. <a href="/admin/blogs/create">Add a new blog</a>.</p>
      @else
      <table class="admin-table">
        <thead>
          <tr>
            <th style="width:36px;"><input type="checkbox" id="bulk-master" aria-label="Select all" /></th>
            <th style="width:92px;">Image</th>
            <th>Title</th>
            <th class="hide-sm">Category</th>
            <th class="hide-sm">Author</th>
            <th class="hide-sm">Date</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($blogs as $blog)
          <tr>
            <td><input type="checkbox" class="bulk-check" name="ids[]" value="{{ $blog->id }}" form="bulk-form" aria-label="Select {{ $blog->title }}" /></td>
            <td><img class="thumb" src="{{ $blog->featuredImageUrl() }}" alt="" /></td>
            <td>
              <strong>{{ $blog->title }}</strong>
              @if ($blog->is_featured) <span class="badge badge-featured">Featured</span> @endif
              <br /><small style="color:var(--muted);">/blogs/{{ $blog->slug }}</small>
            </td>
            <td class="hide-sm">{{ $blog->category?->name ?? '—' }}</td>
            <td class="hide-sm">{{ $blog->author_name }}</td>
            <td class="hide-sm">{{ ($blog->published_at ?? $blog->created_at)?->format('M j, Y') }}</td>
            <td>
              @if ($blog->isVisible()) <span class="badge badge-published">Published</span>
              @elseif ($blog->status === 'scheduled') <span class="badge badge-scheduled">Scheduled{{ $blog->published_at ? ' · '.$blog->published_at->format('M j, Y g:i A') : '' }}</span>
              @else <span class="badge badge-draft">Draft</span> @endif
            </td>
            <td>
              <div class="row-actions">
                <a class="btn btn-sm" href="/admin/blogs/{{ $blog->id }}/edit">Edit</a>
                <a class="btn btn-sm" href="/admin/blogs/{{ $blog->id }}/preview" target="_blank" rel="noopener">Preview</a>
                <form method="POST" action="/admin/blogs/{{ $blog->id }}/duplicate" style="display:inline;">
                  @csrf
                  <button class="btn btn-sm" type="submit">Duplicate</button>
                </form>
                <form method="POST" action="/admin/blogs/{{ $blog->id }}" style="display:inline;" onsubmit="return confirm('Delete this blog permanently? This cannot be undone from the panel.');">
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
  </form>

  @if ($blogs->hasPages())
    {{ $blogs->links('pagination.admin') }}
  @endif
@endsection
