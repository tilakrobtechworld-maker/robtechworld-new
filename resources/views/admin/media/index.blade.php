@extends('layouts.admin')

@section('title', 'Media Library')
@section('page_title', 'Media Library')

@section('content')
  <div class="card">
    <h2>Upload Images</h2>
    <form method="POST" action="/admin/media" enctype="multipart/form-data">
      @csrf
      <div class="field">
        <label for="files">Image files (JPG, JPEG, PNG or WebP — max 5 MB each)</label>
        <input type="file" id="files" name="files[]" multiple accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required />
      </div>
      <div class="field">
        <label for="alt_text">Alt text for uploaded image(s) (optional)</label>
        <input type="text" id="alt_text" name="alt_text" placeholder="Describe the image…" />
      </div>
      <button class="btn btn-primary" type="submit">Upload</button>
    </form>
  </div>

  <form method="GET" action="/admin/media" class="toolbar filters">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search by filename or alt text…" aria-label="Search media" />
    <button class="btn" type="submit">Search</button>
    @if (request('q')) <a class="btn" href="/admin/media">Clear</a> @endif
  </form>

  @if ($media->isEmpty())
    <div class="card"><p class="empty">No images in the library yet. Upload your first image above.</p></div>
  @else
  <div class="media-grid">
    @foreach ($media as $item)
    <div class="media-item">
      <img src="{{ $item->url() }}" alt="{{ $item->alt_text }}" loading="lazy" />
      <div class="meta">
        <div class="name">{{ $item->file_name }}</div>
        <div class="sub">
          {{ $item->humanSize() }}
          @if ($item->width) · {{ $item->width }}×{{ $item->height }} @endif
          · {{ $item->created_at?->format('M j, Y') }}
          @if ($item->disk === 'site') · <em>existing site image</em> @endif
        </div>

        <form method="POST" action="/admin/media/{{ $item->id }}" style="margin-bottom:10px;">
          @csrf
          @method('PUT')
          <input type="text" name="alt_text" value="{{ $item->alt_text }}" placeholder="Alt text…" aria-label="Alt text for {{ $item->file_name }}" style="margin-bottom:8px;" />
          <button class="btn btn-sm" type="submit">Save Alt Text</button>
        </form>

        <form method="POST" action="/admin/media/{{ $item->id }}/replace" enctype="multipart/form-data" style="margin-bottom:10px;">
          @csrf
          <input type="file" name="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required aria-label="Replace {{ $item->file_name }}" style="margin-bottom:8px;" />
          <button class="btn btn-sm" type="submit">Replace Image</button>
        </form>

        <form method="POST" action="/admin/media/{{ $item->id }}" onsubmit="return confirm('Delete this image?');">
          @csrf
          @method('DELETE')
          <button class="btn btn-sm btn-red" type="submit">Delete</button>
        </form>
      </div>
    </div>
    @endforeach
  </div>

  @if ($media->hasPages())
    {{ $media->links('pagination.admin') }}
  @endif
  @endif
@endsection
