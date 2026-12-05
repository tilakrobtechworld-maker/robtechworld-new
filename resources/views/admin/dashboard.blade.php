@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')
  <div class="stat-grid">
    <div class="stat blue"><div class="num">{{ $stats['total'] }}</div><div class="lbl">Total Blogs</div></div>
    <div class="stat green"><div class="num">{{ $stats['published'] }}</div><div class="lbl">Published</div></div>
    <div class="stat amber"><div class="num">{{ $stats['draft'] }}</div><div class="lbl">Drafts</div></div>
    <div class="stat red"><div class="num">{{ $stats['scheduled'] }}</div><div class="lbl">Scheduled</div></div>
  </div>

  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
      <h2 style="margin:0;">Recent Blog Posts</h2>
      <a class="btn btn-primary" href="/admin/blogs/create">＋ Add New Blog</a>
    </div>
    @if ($recent->isEmpty())
      <p class="empty">No blog posts yet. <a href="/admin/blogs/create">Create your first blog</a>.</p>
    @else
    <table class="admin-table" style="margin-top:14px;">
      <thead><tr><th>Title</th><th class="hide-sm">Category</th><th>Status</th><th class="hide-sm">Updated</th><th>Actions</th></tr></thead>
      <tbody>
        @foreach ($recent as $blog)
        <tr>
          <td><strong>{{ $blog->title }}</strong><br /><small style="color:var(--muted);">/blogs/{{ $blog->slug }}</small></td>
          <td class="hide-sm">{{ $blog->category?->name ?? '—' }}</td>
          <td>
            @if ($blog->isVisible()) <span class="badge badge-published">Published</span>
            @elseif ($blog->status === 'scheduled') <span class="badge badge-scheduled">Scheduled</span>
            @else <span class="badge badge-draft">Draft</span> @endif
            @if ($blog->is_featured) <span class="badge badge-featured">Featured</span> @endif
          </td>
          <td class="hide-sm">{{ $blog->updated_at?->format('M j, Y') }}</td>
          <td>
            <div class="row-actions">
              <a class="btn btn-sm" href="/admin/blogs/{{ $blog->id }}/edit">Edit</a>
              <a class="btn btn-sm" href="/admin/blogs/{{ $blog->id }}/preview" target="_blank" rel="noopener">Preview</a>
            </div>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
    @endif
  </div>
@endsection
