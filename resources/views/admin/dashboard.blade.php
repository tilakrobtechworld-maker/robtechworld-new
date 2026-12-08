@extends('admin.layouts.app')

@section('title', 'Dashboard Overview')
@section('heading', 'Dashboard Overview')

@push('styles')
<style>
  .stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 26px;
  }
  .stat-card {
    background: #ffffff;
    border: 1px solid var(--rtw-border);
    border-radius: 16px;
    padding: 22px;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 14px;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
  }
  .stat-label {
    font-size: 0.78rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--rtw-muted);
    margin-bottom: 6px;
  }
  .stat-value {
    font-family: var(--font-display);
    font-size: 2rem;
    font-weight: 800;
    color: var(--rtw-navy);
    line-height: 1.1;
  }
  .stat-sub {
    font-size: 0.78rem;
    color: var(--rtw-muted);
    margin-top: 6px;
  }
  .stat-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .dash-cols {
    display: grid;
    grid-template-columns: 1.75fr 1fr;
    gap: 22px;
  }
  .thumb-mini {
    width: 56px;
    height: 36px;
    border-radius: 7px;
    object-fit: cover;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
  }
  @media (max-width: 1100px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .dash-cols { grid-template-columns: 1fr; }
  }
  @media (max-width: 560px) {
    .stats-grid { grid-template-columns: 1fr; }
  }
</style>
@endpush

@section('content')
  <!-- Welcome Banner -->
  <div class="cms-card" style="background:linear-gradient(135deg,#0b1324 0%,#1e54a3 100%);border:0;color:#ffffff;margin-bottom:24px;">
    <div class="cms-card-body" style="padding:26px 28px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
      <div>
        <span style="display:inline-block;background:rgba(217,35,46,0.95);padding:4px 11px;border-radius:999px;font-size:0.72rem;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;margin-bottom:8px;">Rob Tech World CMS</span>
        <h2 style="color:#ffffff;font-size:1.45rem;margin-bottom:4px;">Publish SEO-Optimized Blogs in Minutes</h2>
        <p style="margin:0;color:rgba(255,255,255,0.82);font-size:0.9rem;">All published posts appear automatically on <code>/blogs.html</code> and get clean dynamic URLs with JSON-LD Schema &amp; XML Sitemap.</p>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="{{ route('admin.blogs.create') }}" class="btn-cms btn-cms-accent">+ Write New Blog</a>
        <a href="/sitemap-blogs.xml" target="_blank" class="btn-cms" style="background:rgba(255,255,255,0.12);color:#ffffff;border-color:rgba(255,255,255,0.22);">XML Sitemap</a>
      </div>
    </div>
  </div>

  <!-- 4 Core KPI Cards -->
  <div class="stats-grid">
    <div class="stat-card">
      <div>
        <div class="stat-label">Published Blogs</div>
        <div class="stat-value">{{ $totalPublished }}</div>
        <div class="stat-sub">Live on website &amp; sitemap</div>
      </div>
      <div class="stat-icon" style="background:#ecfdf5;color:#059669;">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
      </div>
    </div>

    <div class="stat-card">
      <div>
        <div class="stat-label">Draft Blogs</div>
        <div class="stat-value">{{ $totalDrafts }}</div>
        <div class="stat-sub">{{ $totalScheduled > 0 ? $totalScheduled . ' scheduled upcoming' : 'Hidden from public' }}</div>
      </div>
      <div class="stat-icon" style="background:#fffbeb;color:#d97706;">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
      </div>
    </div>

    <div class="stat-card">
      <div>
        <div class="stat-label">Blog Categories</div>
        <div class="stat-value">{{ $totalCategories }}</div>
        <div class="stat-sub">{{ $totalTags }} active topic tags</div>
      </div>
      <div class="stat-icon" style="background:#eef4fc;color:#1e54a3;">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
      </div>
    </div>

    <div class="stat-card">
      <div>
        <div class="stat-label">Media Library</div>
        <div class="stat-value">{{ $totalMedia }}</div>
        <div class="stat-sub">{{ number_format($totalViews) }} total article views</div>
      </div>
      <div class="stat-icon" style="background:#fff1f2;color:#d9232e;">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
      </div>
    </div>
  </div>

  <div class="dash-cols">
    <!-- Recently Published Blogs -->
    <div class="cms-card">
      <div class="cms-card-header">
        <h2>Recently Published Blogs</h2>
        <a href="{{ route('admin.blogs.index') }}" class="btn-cms btn-cms-outline btn-cms-sm">Manage All &rarr;</a>
      </div>
      <div class="cms-table-wrap">
        <table class="cms-table">
          <thead>
            <tr>
              <th>Article</th>
              <th>Category</th>
              <th>Published</th>
              <th style="text-align:right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @forelse($recentPublished as $blog)
              <tr>
                <td>
                  <div style="display:flex;align-items:center;gap:12px;">
                    <img src="{{ $blog->featured_image_url }}" alt="" class="thumb-mini" />
                    <div style="min-width:0;">
                      <a href="{{ route('admin.blogs.edit', $blog) }}" style="font-weight:700;color:var(--rtw-navy);display:block;max-width:340px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        {{ $blog->title }}
                      </a>
                      <div style="font-size:0.76rem;color:var(--rtw-muted);">/blogs/{{ $blog->slug }}</div>
                    </div>
                  </div>
                </td>
                <td>
                  <span class="badge-status" style="background:#eef4fc;color:#1e54a3;">{{ $blog->category?->name ?? 'SEO' }}</span>
                </td>
                <td style="white-space:nowrap;font-size:0.83rem;color:var(--rtw-muted);">
                  {{ $blog->published_at?->format('M j, Y') }}
                </td>
                <td style="text-align:right;white-space:nowrap;">
                  <a href="{{ route('admin.blogs.edit', $blog) }}" class="btn-cms btn-cms-outline btn-cms-sm">Edit</a>
                  <a href="{{ $blog->url }}" target="_blank" class="btn-cms btn-cms-outline btn-cms-sm">View</a>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="4" style="text-align:center;padding:30px;color:var(--rtw-muted);">No published blogs yet.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <!-- Right Column: Categories Breakdown + Scheduled / Drafts -->
    <div>
      <div class="cms-card">
        <div class="cms-card-header">
          <h3>Categories Breakdown</h3>
          <a href="{{ route('admin.categories.index') }}" class="btn-cms btn-cms-outline btn-cms-sm">Edit</a>
        </div>
        <div class="cms-card-body" style="padding:14px 20px;">
          @foreach($categoriesBreakdown as $cat)
            <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid #f1f5f9;">
              <div>
                <strong style="font-size:0.9rem;color:var(--rtw-navy);">{{ $cat->name }}</strong>
                <div style="font-size:0.75rem;color:var(--rtw-muted);">Slug: <code>{{ $cat->slug }}</code></div>
              </div>
              <span class="badge-status badge-published">{{ $cat->published_count }} Live</span>
            </div>
          @endforeach
        </div>
      </div>

      @if($upcomingScheduled->isNotEmpty())
      <div class="cms-card">
        <div class="cms-card-header">
          <h3>Scheduled Publications</h3>
        </div>
        <div class="cms-card-body" style="padding:14px 20px;">
          @foreach($upcomingScheduled as $sched)
            <div style="padding:10px 0;border-bottom:1px solid #f1f5f9;">
              <a href="{{ route('admin.blogs.edit', $sched) }}" style="font-weight:700;color:var(--rtw-navy);display:block;">{{ $sched->title }}</a>
              <span style="font-size:0.78rem;color:var(--rtw-warning);font-weight:700;">Scheduled: {{ $sched->published_at?->format('M j, Y g:i A') }}</span>
            </div>
          @endforeach
        </div>
      </div>
      @endif

      @if($recentDrafts->isNotEmpty())
      <div class="cms-card">
        <div class="cms-card-header">
          <h3>Recent Drafts</h3>
        </div>
        <div class="cms-card-body" style="padding:14px 20px;">
          @foreach($recentDrafts as $draft)
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px solid #f1f5f9;">
              <a href="{{ route('admin.blogs.edit', $draft) }}" style="font-weight:700;color:var(--rtw-navy);font-size:0.88rem;">{{ $draft->title }}</a>
              <a href="{{ route('admin.blogs.preview', $draft) }}" target="_blank" class="btn-cms btn-cms-outline btn-cms-sm">Preview</a>
            </div>
          @endforeach
        </div>
      </div>
      @endif
    </div>
  </div>
@endsection
