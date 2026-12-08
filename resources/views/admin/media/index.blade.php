@extends('admin.layouts.app')

@section('title', 'Media Library')
@section('heading', 'Media Library')

@push('styles')
<style>
  .media-upload-banner {
    background: #ffffff;
    border: 2px dashed #cbd5e1;
    border-radius: 16px;
    padding: 22px 24px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
  }
  .media-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(235px, 1fr));
    gap: 18px;
  }
  .media-card {
    background: #ffffff;
    border: 1px solid var(--rtw-border);
    border-radius: 14px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
  }
  .media-thumb-wrap {
    height: 150px;
    background: #f1f5f9;
    position: relative;
    overflow: hidden;
  }
  .media-thumb-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }
  .media-card-body {
    padding: 13px 14px;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 8px;
  }
  .media-filename {
    font-weight: 800;
    font-size: 0.83rem;
    color: var(--rtw-navy);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .media-meta-line {
    font-size: 0.74rem;
    color: var(--rtw-muted);
    display: flex;
    justify-content: space-between;
  }
</style>
@endpush

@section('content')
  <!-- Upload New Image Banner with Local Preview -->
  <div class="media-upload-banner">
    <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;width:100%;justify-content:space-between;">
      @csrf
      <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
        <img id="libUploadPreview" src="" alt="" style="width:64px;height:48px;object-fit:cover;border-radius:8px;border:1px solid #cbd5e1;display:none;" />
        <div>
          <strong style="display:block;color:var(--rtw-navy);font-size:0.95rem;">Upload SEO-Friendly Blog Image</strong>
          <span style="font-size:0.8rem;color:var(--rtw-muted);">Supports JPG, JPEG, PNG, WebP (max 5 MB). Filenames are automatically slugified for SEO.</span>
        </div>
      </div>

      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <input type="file" id="libImageInput" name="image" accept=".jpg,.jpeg,.png,.webp" required class="form-control" style="width:230px;padding:7px;" />
        <input type="text" name="alt_text" placeholder="Image Alt Text (SEO)" class="form-control" style="width:210px;padding:8px 12px;" />
        <button type="submit" class="btn-cms btn-cms-primary">Upload to Library</button>
      </div>
    </form>
  </div>

  <!-- Search Toolbar -->
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;gap:12px;flex-wrap:wrap;">
    <div style="font-weight:700;color:var(--rtw-muted);">
      Total Media Assets: <strong>{{ $mediaItems->total() }}</strong>
    </div>
    <form method="GET" action="{{ route('admin.media.index') }}" style="display:flex;gap:8px;">
      <input type="text" name="search" value="{{ request('search') }}" placeholder="Search filename or alt text..." class="form-control" style="width:240px;padding:8px 12px;" />
      <button type="submit" class="btn-cms btn-cms-outline btn-cms-sm">Search</button>
      @if(request('search'))
        <a href="{{ route('admin.media.index') }}" class="btn-cms btn-cms-outline btn-cms-sm">Reset</a>
      @endif
    </form>
  </div>

  <!-- Media Grid -->
  <div class="media-grid">
    @forelse($mediaItems as $item)
      <div class="media-card">
        <div class="media-thumb-wrap">
          <img src="{{ $item->url }}" alt="{{ $item->alt_text }}" loading="lazy" />
        </div>
        <div class="media-card-body">
          <div class="media-filename" title="{{ $item->filename }}">{{ $item->filename }}</div>
          <div class="media-meta-line">
            <span>{{ $item->formatted_size }}</span>
            <span>{{ ($item->width && $item->height) ? $item->width . '×' . $item->height : strtoupper(pathinfo($item->filename, PATHINFO_EXTENSION)) }}</span>
          </div>

          <form method="POST" action="{{ route('admin.media.update', $item) }}" style="margin-top:4px;">
            @csrf
            @method('PUT')
            <input type="text"
                   name="alt_text"
                   value="{{ $item->alt_text }}"
                   placeholder="Alt text..."
                   class="form-control"
                   style="padding:6px 9px;font-size:0.78rem;margin-bottom:6px;" />
            <div style="display:flex;gap:6px;justify-content:space-between;">
              <button type="submit" class="btn-cms btn-cms-outline btn-cms-sm" style="flex:1;">Save Alt</button>
              <button type="button" class="btn-cms btn-cms-outline btn-cms-sm copy-media-url" data-url="{{ url($item->url) }}">Copy URL</button>
            </div>
          </form>

          <form method="POST"
                action="{{ route('admin.media.destroy', $item) }}"
                data-confirm-title="Remove Media File?"
                data-confirm="Remove &ldquo;{{ $item->filename }}&rdquo; from the Media Library?"
                style="margin-top:auto;">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn-cms btn-cms-danger btn-cms-sm" style="width:100%;">Delete</button>
          </form>
        </div>
      </div>
    @empty
      <div class="cms-card" style="grid-column:1/-1;padding:40px;text-align:center;color:var(--rtw-muted);">
        No media images found. Upload your first image above!
      </div>
    @endforelse
  </div>

  @if($mediaItems->lastPage() > 1)
    <div style="display:flex;justify-content:center;gap:8px;margin-top:26px;flex-wrap:wrap;">
      @if(!$mediaItems->onFirstPage())
        <a href="{{ $mediaItems->previousPageUrl() }}" class="btn-cms btn-cms-outline btn-cms-sm">&larr; Prev</a>
      @endif
      <span style="padding:6px 12px;font-weight:700;font-size:0.84rem;">Page {{ $mediaItems->currentPage() }} of {{ $mediaItems->lastPage() }}</span>
      @if($mediaItems->hasMorePages())
        <a href="{{ $mediaItems->nextPageUrl() }}" class="btn-cms btn-cms-outline btn-cms-sm">Next &rarr;</a>
      @endif
    </div>
  @endif
@endsection

@push('scripts')
<script>
  (() => {
    const inp = document.getElementById('libImageInput');
    const prev = document.getElementById('libUploadPreview');
    if (inp && prev) {
      inp.addEventListener('change', () => {
        const f = inp.files && inp.files[0];
        if (!f) { prev.style.display = 'none'; return; }
        const r = new FileReader();
        r.onload = (e) => { prev.src = e.target.result; prev.style.display = 'block'; };
        r.readAsDataURL(f);
      });
    }

    document.querySelectorAll('.copy-media-url').forEach((btn) => {
      btn.addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(btn.dataset.url);
          const orig = btn.textContent;
          btn.textContent = 'Copied!';
          setTimeout(() => { btn.textContent = orig; }, 1400);
        } catch (e) {}
      });
    });
  })();
</script>
@endpush
