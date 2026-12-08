@extends('admin.layouts.app')

@section('title', 'All Blogs')
@section('heading', 'All Blogs')

@push('styles')
<style>
  .filter-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 18px;
  }
  .status-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }
  .status-pill {
    padding: 7px 13px;
    border-radius: 999px;
    font-size: 0.82rem;
    font-weight: 700;
    background: #ffffff;
    border: 1px solid var(--rtw-border);
    color: var(--rtw-slate);
  }
  .status-pill.active {
    background: var(--rtw-blue);
    border-color: var(--rtw-blue);
    color: #ffffff;
  }
  .blog-row-thumb {
    width: 68px;
    height: 44px;
    border-radius: 8px;
    object-fit: cover;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    display: block;
  }
  .actions-wrap {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
    justify-content: flex-end;
  }
  .cms-pagination {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 16px 20px;
    border-top: 1px solid var(--rtw-border);
  }
  .cms-page-nums {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
  }
  .cms-page-nums a, .cms-page-nums span {
    padding: 6px 12px;
    border-radius: 8px;
    border: 1px solid var(--rtw-border);
    font-size: 0.82rem;
    font-weight: 700;
    background: #ffffff;
  }
  .cms-page-nums span.current {
    background: var(--rtw-blue);
    color: #ffffff;
    border-color: var(--rtw-blue);
  }
</style>
@endpush

@section('content')
  <!-- Quick Status Filter Pills + Search & Filters -->
  <div class="filter-toolbar">
    <div class="status-pills">
      <a href="{{ route('admin.blogs.index', array_filter(['search' => request('search'), 'category_id' => request('category_id')])) }}"
         class="status-pill {{ !request('status') ? 'active' : '' }}">
        All ({{ $counts['all'] }})
      </a>
      <a href="{{ route('admin.blogs.index', array_filter(['status' => 'published', 'search' => request('search'), 'category_id' => request('category_id')])) }}"
         class="status-pill {{ request('status') === 'published' ? 'active' : '' }}">
        Published ({{ $counts['published'] }})
      </a>
      <a href="{{ route('admin.blogs.index', array_filter(['status' => 'draft', 'search' => request('search'), 'category_id' => request('category_id')])) }}"
         class="status-pill {{ request('status') === 'draft' ? 'active' : '' }}">
        Drafts ({{ $counts['draft'] }})
      </a>
      <a href="{{ route('admin.blogs.index', array_filter(['status' => 'scheduled', 'search' => request('search'), 'category_id' => request('category_id')])) }}"
         class="status-pill {{ request('status') === 'scheduled' ? 'active' : '' }}">
        Scheduled ({{ $counts['scheduled'] }})
      </a>
    </div>

    <form method="GET" action="{{ route('admin.blogs.index') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
      @if(request('status'))
        <input type="hidden" name="status" value="{{ request('status') }}" />
      @endif
      <input type="text"
             name="search"
             value="{{ request('search') }}"
             placeholder="Search by blog title or keyword..."
             class="form-control"
             style="width:240px;padding:8px 12px;" />

      <select name="category_id" class="form-control" style="width:170px;padding:8px 12px;">
        <option value="">All Categories</option>
        @foreach($categories as $cat)
          <option value="{{ $cat->id }}" {{ (string) request('category_id') === (string) $cat->id ? 'selected' : '' }}>
            {{ $cat->name }}
          </option>
        @endforeach
      </select>

      <select name="status" class="form-control" style="width:150px;padding:8px 12px;">
        <option value="">All Statuses</option>
        <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
        <option value="scheduled" {{ request('status') === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
        <option value="featured" {{ request('status') === 'featured' ? 'selected' : '' }}>Featured Only</option>
      </select>

      <button type="submit" class="btn-cms btn-cms-primary btn-cms-sm" style="padding:9px 14px;">Filter</button>
      @if(request()->hasAny(['search', 'category_id', 'status']))
        <a href="{{ route('admin.blogs.index') }}" class="btn-cms btn-cms-outline btn-cms-sm" style="padding:9px 12px;">Reset</a>
      @endif
    </form>
  </div>

  <div class="cms-card">
    <!-- Bulk Actions Form Header -->
    <div class="cms-card-header" style="background:#f8fafc;">
      <form id="bulkBlogsForm" method="POST" action="{{ route('admin.blogs.bulk') }}" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        @csrf
        <select name="action" id="bulkActionSelect" class="form-control" style="width:185px;padding:7px 11px;" required>
          <option value="">Bulk Actions...</option>
          <option value="publish">Publish Selected</option>
          <option value="draft">Move Selected to Draft</option>
          <option value="delete">Delete Selected</option>
        </select>
        <button type="submit" class="btn-cms btn-cms-outline btn-cms-sm" id="applyBulkBtn">Apply to Selected</button>
        <span id="selectedCounterText" style="font-size:0.8rem;color:var(--rtw-muted);font-weight:600;"></span>
      </form>

      <a href="{{ route('admin.blogs.create') }}" class="btn-cms btn-cms-primary btn-cms-sm">+ Add New Blog</a>
    </div>

    <div class="cms-table-wrap">
      <table class="cms-table">
        <thead>
          <tr>
            <th style="width:38px;">
              <input type="checkbox" id="selectAllBlogs" aria-label="Select all blogs on this page" />
            </th>
            <th style="width:84px;">Image</th>
            <th>Blog Title</th>
            <th>Category</th>
            <th>Author</th>
            <th>Publication Date</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($blogs as $blog)
            <tr>
              <td>
                <input type="checkbox" class="blog-row-checkbox" value="{{ $blog->id }}" aria-label="Select {{ $blog->title }}" />
              </td>
              <td>
                <img src="{{ $blog->featured_image_url }}" alt="{{ $blog->image_alt ?: $blog->title }}" class="blog-row-thumb" loading="lazy" />
              </td>
              <td style="max-width:340px;">
                <a href="{{ route('admin.blogs.edit', $blog) }}" style="font-weight:800;color:var(--rtw-navy);display:block;line-height:1.35;margin-bottom:3px;">
                  {{ $blog->title }}
                </a>
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;font-size:0.76rem;color:var(--rtw-muted);">
                  <span>/blogs/{{ $blog->slug }}</span>
                  @if($blog->is_featured)
                    <span class="badge-status badge-featured" style="padding:2px 7px;font-size:0.66rem;">Featured</span>
                  @endif
                  @if(!$blog->robots_index)
                    <span class="badge-status badge-draft" style="padding:2px 7px;font-size:0.66rem;">Noindex</span>
                  @endif
                </div>
              </td>
              <td>
                <span class="badge-status" style="background:#eef4fc;color:#1e54a3;">
                  {{ $blog->category?->name ?? 'Uncategorized' }}
                </span>
              </td>
              <td style="font-size:0.85rem;font-weight:600;">
                {{ $blog->display_author }}
              </td>
              <td style="white-space:nowrap;font-size:0.83rem;color:var(--rtw-muted);">
                @if($blog->published_at)
                  <div>{{ $blog->published_at->format('M j, Y') }}</div>
                  <div style="font-size:0.74rem;">{{ $blog->published_at->format('g:i A') }}</div>
                @else
                  <span>&mdash;</span>
                @endif
              </td>
              <td>
                @if($blog->status === 'published')
                  <span class="badge-status badge-published">Published</span>
                @elseif($blog->status === 'scheduled')
                  <span class="badge-status badge-scheduled">Scheduled</span>
                @else
                  <span class="badge-status badge-draft">Draft</span>
                @endif
              </td>
              <td style="text-align:right;">
                <div class="actions-wrap">
                  <a href="{{ route('admin.blogs.edit', $blog) }}" class="btn-cms btn-cms-outline btn-cms-sm">Edit</a>

                  @if($blog->isPubliclyVisible())
                    <a href="{{ $blog->url }}" target="_blank" class="btn-cms btn-cms-outline btn-cms-sm" title="View Live Article">Preview</a>
                  @else
                    <a href="{{ route('admin.blogs.preview', $blog) }}" target="_blank" class="btn-cms btn-cms-outline btn-cms-sm" title="Admin Preview">Preview</a>
                  @endif

                  <form method="POST" action="{{ route('admin.blogs.toggle-publish', $blog) }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn-cms btn-cms-outline btn-cms-sm">
                      {{ $blog->status === 'published' ? 'Unpublish' : 'Publish' }}
                    </button>
                  </form>

                  <form method="POST" action="{{ route('admin.blogs.duplicate', $blog) }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn-cms btn-cms-outline btn-cms-sm">Duplicate</button>
                  </form>

                  <form method="POST"
                        action="{{ route('admin.blogs.destroy', $blog) }}"
                        data-confirm-title="Delete Blog Article?"
                        data-confirm="Are you sure you want to permanently delete &ldquo;{{ $blog->title }}&rdquo;? This cannot be undone."
                        style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-cms btn-cms-danger btn-cms-sm">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" style="text-align:center;padding:48px 20px;color:var(--rtw-muted);">
                No blogs matched your filter criteria. <a href="{{ route('admin.blogs.create') }}" style="color:var(--rtw-blue);font-weight:700;">Create a new blog &rarr;</a>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if($blogs->total() > 0)
      <div class="cms-pagination">
        <div style="font-size:0.84rem;color:var(--rtw-muted);">
          Showing <strong>{{ $blogs->firstItem() }}</strong> to <strong>{{ $blogs->lastItem() }}</strong> of <strong>{{ $blogs->total() }}</strong> blogs
        </div>
        @if($blogs->lastPage() > 1)
          <div class="cms-page-nums">
            @if(!$blogs->onFirstPage())
              <a href="{{ $blogs->previousPageUrl() }}">&larr; Prev</a>
            @endif
            @for($p = 1; $p <= $blogs->lastPage(); $p++)
              @if($p === $blogs->currentPage())
                <span class="current">{{ $p }}</span>
              @elseif($p === 1 || $p === $blogs->lastPage() || abs($p - $blogs->currentPage()) <= 2)
                <a href="{{ $blogs->url($p) }}">{{ $p }}</a>
              @endif
            @endfor
            @if($blogs->hasMorePages())
              <a href="{{ $blogs->nextPageUrl() }}">Next &rarr;</a>
            @endif
          </div>
        @endif
      </div>
    @endif
  </div>
@endsection

@push('scripts')
<script>
  (() => {
    const selectAll = document.getElementById('selectAllBlogs');
    const rowChecks = Array.from(document.querySelectorAll('.blog-row-checkbox'));
    const bulkForm = document.getElementById('bulkBlogsForm');
    const actionSelect = document.getElementById('bulkActionSelect');
    const counterText = document.getElementById('selectedCounterText');

    function updateCounter() {
      const checked = rowChecks.filter((c) => c.checked);
      counterText.textContent = checked.length ? `${checked.length} selected` : '';
    }

    if (selectAll) {
      selectAll.addEventListener('change', () => {
        rowChecks.forEach((c) => { c.checked = selectAll.checked; });
        updateCounter();
      });
    }
    rowChecks.forEach((c) => c.addEventListener('change', updateCounter));

    if (bulkForm) {
      bulkForm.addEventListener('submit', (e) => {
        const checked = rowChecks.filter((c) => c.checked);
        if (!checked.length) {
          e.preventDefault();
          alert('Please select at least one blog first.');
          return;
        }
        // Inject hidden ids[] inputs
        bulkForm.querySelectorAll('input[name="ids[]"]').forEach((el) => el.remove());
        checked.forEach((c) => {
          const inp = document.createElement('input');
          inp.type = 'hidden';
          inp.name = 'ids[]';
          inp.value = c.value;
          bulkForm.appendChild(inp);
        });

        if (actionSelect.value === 'delete' && !bulkForm.dataset.confirmed) {
          bulkForm.dataset.confirmTitle = 'Bulk Delete Selected Blogs?';
          bulkForm.dataset.confirm = `Are you sure you want to permanently delete ${checked.length} selected blog(s)? This action cannot be undone.`;
        } else {
          delete bulkForm.dataset.confirm;
        }
      });
    }
  })();
</script>
@endpush
