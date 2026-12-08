@extends('admin.layouts.app')

@section('title', $isEdit ? 'Edit Blog — ' . $blog->title : 'Add New Blog')
@section('heading', $isEdit ? 'Edit Blog' : 'Add New Blog')

@push('styles')
<style>
  .editor-grid {
    display: grid;
    grid-template-columns: 1fr 350px;
    gap: 24px;
    align-items: start;
  }
  .slug-bar {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    padding: 8px 12px;
    border-radius: 10px;
    font-size: 0.84rem;
    flex-wrap: wrap;
  }
  .slug-prefix {
    color: var(--rtw-muted);
    font-weight: 600;
  }
  .slug-input {
    flex: 1;
    min-width: 180px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    padding: 5px 9px;
    font-family: monospace;
    font-size: 0.85rem;
    color: var(--rtw-blue);
    font-weight: 700;
  }
  .char-counter {
    font-size: 0.76rem;
    font-weight: 800;
    padding: 2px 8px;
    border-radius: 999px;
    background: #f1f5f9;
    color: var(--rtw-muted);
  }
  .char-counter.good { background: #ecfdf5; color: #059669; }
  .char-counter.warn { background: #fffbeb; color: #d97706; }
  .char-counter.over { background: #fff1f2; color: #d9232e; }

  .serp-preview {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px 18px;
    margin-bottom: 20px;
  }
  .serp-url {
    font-size: 0.8rem;
    color: #0f766e;
    margin-bottom: 3px;
    word-break: break-all;
  }
  .serp-title {
    font-size: 1.12rem;
    font-weight: 700;
    color: #1a0dab;
    margin-bottom: 4px;
    line-height: 1.3;
  }
  .serp-desc {
    font-size: 0.86rem;
    color: #475569;
    line-height: 1.48;
  }

  .seo-tabs {
    display: flex;
    gap: 8px;
    border-bottom: 1px solid var(--rtw-border);
    margin-bottom: 18px;
    padding-bottom: 10px;
    flex-wrap: wrap;
  }
  .seo-tab-btn {
    padding: 7px 14px;
    border-radius: 8px;
    border: 1px solid var(--rtw-border);
    background: #f8fafc;
    font-weight: 700;
    font-size: 0.82rem;
    cursor: pointer;
    color: var(--rtw-slate);
    font-family: inherit;
  }
  .seo-tab-btn.active {
    background: var(--rtw-blue);
    border-color: var(--rtw-blue);
    color: #ffffff;
  }
  .seo-pane { display: none; }
  .seo-pane.active { display: block; }

  .featured-preview-box {
    border: 2px dashed #cbd5e1;
    border-radius: 12px;
    padding: 14px;
    text-align: center;
    background: #f8fafc;
    margin-bottom: 12px;
    position: relative;
  }
  .featured-preview-box img {
    width: 100%;
    max-height: 190px;
    object-fit: cover;
    border-radius: 9px;
    display: block;
    margin-bottom: 10px;
  }

  /* Media Picker Modal */
  .media-picker-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(135px, 1fr));
    gap: 12px;
    max-height: 420px;
    overflow-y: auto;
    padding: 4px;
  }
  .media-pick-item {
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
    cursor: pointer;
    background: #ffffff;
    transition: all 0.15s ease;
  }
  .media-pick-item:hover, .media-pick-item.selected {
    border-color: var(--rtw-blue);
    box-shadow: 0 0 0 3px rgba(30, 84, 163, 0.16);
  }
  .media-pick-item img {
    width: 100%;
    height: 92px;
    object-fit: cover;
    display: block;
  }
  .media-pick-item span {
    display: block;
    padding: 5px 7px;
    font-size: 0.72rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    font-weight: 600;
  }

  .toggle-switch {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 11px 13px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    margin-bottom: 14px;
  }

  @media (max-width: 1120px) {
    .editor-grid { grid-template-columns: 1fr; }
  }
</style>
@endpush

@section('content')
  <form id="blogEditorForm"
        method="POST"
        action="{{ $isEdit ? route('admin.blogs.update', $blog) : route('admin.blogs.store') }}"
        enctype="multipart/form-data">
    @csrf
    @if($isEdit)
      @method('PUT')
    @endif

    <input type="hidden" name="publish_mode" id="publishModeInput" value="" />
    <input type="hidden" name="after_save" id="afterSaveInput" value="" />

    <div class="editor-grid">
      <!-- LEFT MAIN COLUMN -->
      <div>
        <!-- 1. Basic Blog Information + WYSIWYG Editor -->
        <div class="cms-card">
          <div class="cms-card-header">
            <h2>Basic Blog Information</h2>
            @if($isEdit)
              <div style="display:flex;gap:8px;align-items:center;">
                @if($blog->isPubliclyVisible())
                  <a href="{{ $blog->url }}" target="_blank" class="btn-cms btn-cms-outline btn-cms-sm">Open Live URL &nearr;</a>
                @else
                  <a href="{{ route('admin.blogs.preview', $blog) }}" target="_blank" class="btn-cms btn-cms-outline btn-cms-sm">Saved Preview &nearr;</a>
                @endif
              </div>
            @endif
          </div>
          <div class="cms-card-body">
            <!-- Blog Title -->
            <div class="form-field">
              <label class="form-label" for="blogTitle">Blog Title *</label>
              <input type="text"
                     id="blogTitle"
                     name="title"
                     value="{{ old('title', $blog->title) }}"
                     class="form-control"
                     style="font-size:1.12rem;font-weight:700;padding:12px 14px;"
                     placeholder="e.g., Complete Technical SEO Audit Checklist for 2026"
                     required />
            </div>

            <!-- URL Slug -->
            <div class="form-field">
              <label class="form-label" for="blogSlug">
                <span>URL Slug (Permalink) *</span>
                <button type="button" id="regenerateSlugBtn" style="background:none;border:0;color:var(--rtw-blue);font-size:0.78rem;font-weight:700;cursor:pointer;">Auto-Generate from Title</button>
              </label>
              <div class="slug-bar">
                <span class="slug-prefix">{{ rtrim(config('app.url', url('/')), '/') }}/blogs/</span>
                <input type="text"
                       id="blogSlug"
                       name="slug"
                       value="{{ old('slug', $blog->slug) }}"
                       class="slug-input"
                       placeholder="your-seo-friendly-slug"
                       required />
              </div>
              @if($isEdit && $blog->status === 'published')
                <div class="form-hint">Changing the slug of a published blog automatically creates a <strong>301 Permanent Redirect</strong> from the old URL.</div>
              @endif
            </div>

            <!-- Short Description / Excerpt -->
            <div class="form-field">
              <label class="form-label" for="blogExcerpt">Short Description / Excerpt</label>
              <textarea id="blogExcerpt"
                        name="excerpt"
                        rows="3"
                        class="form-control"
                        placeholder="Concise summary displayed on the /blogs.html listing cards (auto-generated from content if left empty)...">{{ old('excerpt', $blog->excerpt) }}</textarea>
            </div>

            <!-- Main Blog Content (TinyMCE WYSIWYG) -->
            <div class="form-field">
              <div class="form-label">
                <span>Main Blog Content *</span>
                <button type="button" class="btn-cms btn-cms-outline btn-cms-sm" id="insertFromLibraryEditorBtn">
                  + Insert Image from Media Library
                </button>
              </div>
              <textarea id="blogContentEditor" name="content" rows="20" class="form-control">{{ old('content', $blog->content) }}</textarea>
              <div class="form-hint">
                Supports copy-paste from <strong>Google Docs &amp; Microsoft Word</strong>, H2/H3/H4 headings, tables, blockquotes, code blocks, YouTube embeds, and direct drag-and-drop image uploads.
              </div>
            </div>
          </div>
        </div>

        <!-- 2. Dedicated SEO Settings Card -->
        <div class="cms-card">
          <div class="cms-card-header">
            <h2>SEO &amp; Social Sharing Settings</h2>
            <span style="font-size:0.78rem;color:var(--rtw-muted);font-weight:700;">Schema JSON-LD + Open Graph + Twitter Cards</span>
          </div>
          <div class="cms-card-body">
            <!-- Live Google SERP Preview -->
            <div class="serp-preview">
              <div style="font-size:0.72rem;font-weight:800;text-transform:uppercase;letter-spacing:0.07em;color:var(--rtw-muted);margin-bottom:8px;">Google Search Snippet Preview</div>
              <div class="serp-url" id="serpUrlPreview">{{ rtrim(config('app.url', url('/')), '/') }}/blogs/{{ $blog->slug ?: 'your-blog-slug' }}</div>
              <div class="serp-title" id="serpTitlePreview">{{ $blog->meta_title ?: ($blog->title ? $blog->title . ' | Rob Tech World' : 'Blog Post Title | Rob Tech World') }}</div>
              <div class="serp-desc" id="serpDescPreview">{{ $blog->meta_description ?: ($blog->excerpt ?: 'Write a compelling meta description (120–160 characters) to maximize click-through rates from Google Search.') }}</div>
            </div>

            <div class="seo-tabs" role="tablist">
              <button type="button" class="seo-tab-btn active" data-seo-tab="seo-general">Search Engine (SEO)</button>
              <button type="button" class="seo-tab-btn" data-seo-tab="seo-og">Open Graph (Facebook / LinkedIn)</button>
              <button type="button" class="seo-tab-btn" data-seo-tab="seo-twitter">Twitter / X Card</button>
            </div>

            <!-- Tab 1: General SEO -->
            <div class="seo-pane active" id="seo-general">
              <div class="form-field">
                <label class="form-label" for="metaTitle">
                  <span>Meta Title</span>
                  <span class="char-counter" id="metaTitleCounter">0 / 60 chars</span>
                </label>
                <input type="text"
                       id="metaTitle"
                       name="meta_title"
                       value="{{ old('meta_title', $blog->meta_title) }}"
                       class="form-control"
                       placeholder="Defaults to: [Blog Title] | Rob Tech World" />
                <div class="form-hint">Recommended length: 50–60 characters.</div>
              </div>

              <div class="form-field">
                <label class="form-label" for="metaDescription">
                  <span>Meta Description</span>
                  <span class="char-counter" id="metaDescCounter">0 / 160 chars</span>
                </label>
                <textarea id="metaDescription"
                          name="meta_description"
                          rows="3"
                          class="form-control"
                          placeholder="Write an engaging 140–160 character summary with your primary keyword...">{{ old('meta_description', $blog->meta_description) }}</textarea>
                <div class="form-hint">Recommended length: 120–160 characters.</div>
              </div>

              <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-field">
                  <label class="form-label" for="focusKeyword">Focus Keyword</label>
                  <input type="text"
                         id="focusKeyword"
                         name="focus_keyword"
                         value="{{ old('focus_keyword', $blog->focus_keyword) }}"
                         class="form-control"
                         placeholder="e.g., technical seo audit" />
                </div>

                <div class="form-field">
                  <label class="form-label" for="robotsIndex">Meta Robots Indexing</label>
                  <select id="robotsIndex" name="robots_index" class="form-control">
                    <option value="1" {{ old('robots_index', $blog->robots_index ?? true) ? 'selected' : '' }}>Index, Follow (Allow Google Indexing)</option>
                    <option value="0" {{ !old('robots_index', $blog->robots_index ?? true) ? 'selected' : '' }}>Noindex, Nofollow (Hide from Search Engines)</option>
                  </select>
                </div>
              </div>

              <div class="form-field">
                <label class="form-label" for="canonicalUrl">Canonical URL</label>
                <input type="url"
                       id="canonicalUrl"
                       name="canonical_url"
                       value="{{ old('canonical_url', $blog->canonical_url) }}"
                       class="form-control"
                       placeholder="Leave blank to auto-use {{ rtrim(config('app.url', url('/')), '/') }}/blogs/{{ $blog->slug ?: 'your-slug' }}" />
              </div>
            </div>

            <!-- Tab 2: Open Graph -->
            <div class="seo-pane" id="seo-og">
              <div class="form-field">
                <label class="form-label" for="ogTitle">Open Graph Title</label>
                <input type="text" id="ogTitle" name="og_title" value="{{ old('og_title', $blog->og_title) }}" class="form-control" placeholder="Defaults to Meta Title" />
              </div>
              <div class="form-field">
                <label class="form-label" for="ogDescription">Open Graph Description</label>
                <textarea id="ogDescription" name="og_description" rows="2" class="form-control" placeholder="Defaults to Meta Description">{{ old('og_description', $blog->og_description) }}</textarea>
              </div>
              <div class="form-field">
                <label class="form-label" for="ogImage">Open Graph Image URL / Path (or upload custom)</label>
                <input type="text" id="ogImage" name="og_image" value="{{ old('og_image', $blog->og_image) }}" class="form-control" style="margin-bottom:8px;" placeholder="Defaults to Featured Image" />
                <input type="file" name="og_image_file" accept=".jpg,.jpeg,.png,.webp" class="form-control" />
              </div>
            </div>

            <!-- Tab 3: Twitter Card -->
            <div class="seo-pane" id="seo-twitter">
              <div class="form-field">
                <label class="form-label" for="twitterTitle">Twitter Card Title</label>
                <input type="text" id="twitterTitle" name="twitter_title" value="{{ old('twitter_title', $blog->twitter_title) }}" class="form-control" placeholder="Defaults to Open Graph / Meta Title" />
              </div>
              <div class="form-field">
                <label class="form-label" for="twitterDescription">Twitter Card Description</label>
                <textarea id="twitterDescription" name="twitter_description" rows="2" class="form-control" placeholder="Defaults to Open Graph / Meta Description">{{ old('twitter_description', $blog->twitter_description) }}</textarea>
              </div>
              <div class="form-field">
                <label class="form-label" for="twitterImage">Twitter Card Image URL / Path (or upload custom)</label>
                <input type="text" id="twitterImage" name="twitter_image" value="{{ old('twitter_image', $blog->twitter_image) }}" class="form-control" style="margin-bottom:8px;" placeholder="Defaults to Featured Image" />
                <input type="file" name="twitter_image_file" accept=".jpg,.jpeg,.png,.webp" class="form-control" />
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- RIGHT SIDEBAR COLUMN -->
      <div>
        <!-- Publishing Settings -->
        <div class="cms-card">
          <div class="cms-card-header">
            <h3>Publishing Settings</h3>
            @if($isEdit)
              <span class="badge-status badge-{{ $blog->status }}">{{ ucfirst($blog->status) }}</span>
            @endif
          </div>
          <div class="cms-card-body">
            <div class="form-field">
              <label class="form-label" for="blogStatusSelect">Publication Status</label>
              <select id="blogStatusSelect" name="status" class="form-control">
                <option value="published" {{ old('status', $blog->status) === 'published' ? 'selected' : '' }}>Published</option>
                <option value="draft" {{ old('status', $blog->status) === 'draft' ? 'selected' : '' }}>Draft (Private)</option>
                <option value="scheduled" {{ old('status', $blog->status) === 'scheduled' ? 'selected' : '' }}>Scheduled Publication</option>
              </select>
            </div>

            <div class="form-field">
              <label class="form-label" for="publishedAtInput">Publish / Schedule Date &amp; Time</label>
              <input type="datetime-local"
                     id="publishedAtInput"
                     name="published_at"
                     value="{{ old('published_at', ($blog->published_at ?? now())->format('Y-m-d\TH:i')) }}"
                     class="form-control" />
              <div class="form-hint">Set a future date &amp; click <strong>Schedule</strong> to auto-publish at that time.</div>
            </div>

            <!-- Featured Blog Toggle -->
            <div class="toggle-switch">
              <div>
                <strong style="display:block;font-size:0.86rem;color:var(--rtw-navy);">Featured Blog</strong>
                <span style="font-size:0.75rem;color:var(--rtw-muted);">Highlight in hero card on /blogs.html</span>
              </div>
              <input type="checkbox"
                     name="is_featured"
                     value="1"
                     style="width:18px;height:18px;cursor:pointer;"
                     {{ old('is_featured', $blog->is_featured) ? 'checked' : '' }} />
            </div>

            <!-- Preview & Save Action Buttons -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10px;">
              <button type="button" id="saveDraftBtn" class="btn-cms btn-cms-outline">
                Save as Draft
              </button>
              <button type="button" id="livePreviewBtn" class="btn-cms btn-cms-outline">
                Preview Blog &nearr;
              </button>
            </div>

            <button type="button" id="schedulePublishBtn" class="btn-cms btn-cms-outline" style="width:100%;margin-bottom:10px;border-color:#fcd34d;background:#fffbeb;color:#b45309;">
              Schedule Publication
            </button>

            <button type="button" id="publishNowBtn" class="btn-cms btn-cms-primary" style="width:100%;padding:12px;">
              {{ $isEdit && $blog->status === 'published' ? 'Update Published Blog' : 'Publish Now' }} &rarr;
            </button>
          </div>
        </div>

        <!-- Category, Author & Tags -->
        <div class="cms-card">
          <div class="cms-card-header">
            <h3>Organization &amp; Author</h3>
          </div>
          <div class="cms-card-body">
            <div class="form-field">
              <label class="form-label" for="categorySelect">
                <span>Blog Category *</span>
                <a href="{{ route('admin.categories.index') }}" style="color:var(--rtw-blue);font-size:0.76rem;">+ Manage</a>
              </label>
              <select id="categorySelect" name="category_id" class="form-control" required>
                @foreach($categories as $cat)
                  <option value="{{ $cat->id }}" {{ (string) old('category_id', $blog->category_id) === (string) $cat->id ? 'selected' : '' }}>
                    {{ $cat->name }}
                  </option>
                @endforeach
              </select>
            </div>

            <div class="form-field">
              <label class="form-label" for="authorNameInput">Author Name *</label>
              <input type="text"
                     id="authorNameInput"
                     name="author_name"
                     value="{{ old('author_name', $blog->author_name ?: 'Rob Tech World Team') }}"
                     class="form-control"
                     required />
            </div>

            <div class="form-field">
              <label class="form-label" for="tagsInput">Tags (comma-separated)</label>
              <input type="text"
                     id="tagsInput"
                     name="tags"
                     value="{{ old('tags', $tagsString) }}"
                     class="form-control"
                     placeholder="SEO Strategy, Local SEO, AI Search" />
            </div>
          </div>
        </div>

        <!-- Featured Image & Alt Text -->
        <div class="cms-card">
          <div class="cms-card-header">
            <h3>Featured Image</h3>
          </div>
          <div class="cms-card-body">
            <input type="hidden" name="existing_featured_image" id="existingFeaturedInput" value="{{ old('existing_featured_image', $blog->featured_image) }}" />
            <input type="hidden" name="remove_featured_image" id="removeFeaturedInput" value="0" />

            <div class="featured-preview-box" id="featuredPreviewBox">
              <img id="featuredPreviewImg"
                   src="{{ $blog->featured_image ? $blog->featured_image_url : '' }}"
                   alt="Featured Preview"
                   style="{{ $blog->featured_image ? '' : 'display:none;' }}" />
              <div id="featuredEmptyPlaceholder" style="{{ $blog->featured_image ? 'display:none;' : 'padding:18px 8px;color:var(--rtw-muted);font-size:0.84rem;' }}">
                No featured image selected.<br><small>Supports JPG, JPEG, PNG, WebP (max 5MB)</small>
              </div>

              <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-top:6px;">
                <label for="featuredImageFile" class="btn-cms btn-cms-outline btn-cms-sm" style="cursor:pointer;">
                  Upload File
                </label>
                <button type="button" class="btn-cms btn-cms-outline btn-cms-sm" id="chooseFeaturedFromLibraryBtn">
                  Media Library
                </button>
                <button type="button"
                        class="btn-cms btn-cms-danger btn-cms-sm"
                        id="removeFeaturedBtn"
                        style="{{ $blog->featured_image ? '' : 'display:none;' }}">
                  Remove
                </button>
              </div>
              <input type="file"
                     id="featuredImageFile"
                     name="featured_image_file"
                     accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                     style="display:none;" />
            </div>

            <div class="form-field">
              <label class="form-label" for="imageAltInput">Image Alt Text (SEO Accessibility)</label>
              <input type="text"
                     id="imageAltInput"
                     name="image_alt"
                     value="{{ old('image_alt', $blog->image_alt) }}"
                     class="form-control"
                     placeholder="Descriptive alt text for featured image" />
            </div>
          </div>
        </div>

        @if($isEdit && $blog->slugRedirects && $blog->slugRedirects->isNotEmpty())
        <div class="cms-card">
          <div class="cms-card-header">
            <h3>Active 301 Slug Redirects</h3>
          </div>
          <div class="cms-card-body" style="font-size:0.82rem;color:var(--rtw-muted);">
            @foreach($blog->slugRedirects as $red)
              <div style="padding:4px 0;"><code>/blogs/{{ $red->old_slug }}</code> &rarr; 301</div>
            @endforeach
          </div>
        </div>
        @endif
      </div>
    </div>
  </form>

  <!-- Media Library Picker Modal -->
  <div class="cms-modal-backdrop" id="mediaPickerModal" role="dialog" aria-modal="true">
    <div class="cms-modal" style="max-width:820px;">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
        <h3 style="font-size:1.15rem;">Select or Upload Image</h3>
        <button type="button" class="btn-cms btn-cms-outline btn-cms-sm" id="closeMediaPickerBtn">&times; Close</button>
      </div>

      <!-- Instant AJAX Upload inside Modal -->
      <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:12px 16px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <div style="font-size:0.84rem;font-weight:700;">Upload new image (JPG, PNG, WebP):</div>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
          <input type="file" id="modalQuickUploadFile" accept=".jpg,.jpeg,.png,.webp" style="font-size:0.82rem;" />
          <input type="text" id="modalQuickUploadAlt" placeholder="Alt text..." class="form-control" style="width:170px;padding:6px 10px;font-size:0.82rem;" />
          <button type="button" class="btn-cms btn-cms-primary btn-cms-sm" id="modalQuickUploadBtn">Upload Now</button>
        </div>
      </div>

      <div class="media-picker-grid" id="mediaPickerGrid">
        @foreach($mediaItems as $m)
          <div class="media-pick-item"
               data-url="{{ $m->url }}"
               data-path="{{ $m->file_path }}"
               data-alt="{{ $m->alt_text ?: $m->title }}">
            <img src="{{ $m->url }}" alt="{{ $m->alt_text }}" loading="lazy" />
            <span>{{ $m->filename }}</span>
          </div>
        @endforeach
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script src="/vendor/tinymce/tinymce.min.js"></script>
<script>
  (() => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const form = document.getElementById('blogEditorForm');
    const titleInput = document.getElementById('blogTitle');
    const slugInput = document.getElementById('blogSlug');
    const regenSlugBtn = document.getElementById('regenerateSlugBtn');
    const isEdit = {{ $isEdit ? 'true' : 'false' }};
    const blogId = {{ $blog->id ?? 'null' }};
    let slugManuallyEdited = isEdit;

    // 1. Initialize TinyMCE WYSIWYG Editor (Self-hosted, full Word/Google Docs paste & image upload)
    tinymce.init({
      selector: '#blogContentEditor',
      height: 540,
      menubar: 'file edit view insert format tools table',
      branding: false,
      promotion: false,
      relative_urls: false,
      remove_script_host: true,
      convert_urls: false,
      plugins: 'lists advlist link image media table code codesample fullscreen searchreplace wordcount quickbars autoresize visualblocks',
      toolbar: 'blocks | bold italic underline | alignleft aligncenter alignright alignjustify | bullist numlist | link image media table | blockquote codesample code | removeformat fullscreen',
      block_formats: 'Paragraph=p; Heading 2 (H2)=h2; Heading 3 (H3)=h3; Heading 4 (H4)=h4; Blockquote=blockquote; Preformatted=pre',
      image_caption: true,
      image_title: true,
      automatic_uploads: true,
      paste_data_images: true,
      paste_as_text: false,
      content_style: `
        body { font-family: 'Manrope', system-ui, sans-serif; font-size: 16px; line-height: 1.75; color: #0f172a; padding: 14px 18px; }
        h2 { font-family: 'Bricolage Grotesque', sans-serif; font-size: 1.5rem; margin: 24px 0 10px; color: #0b1324; }
        h3 { font-family: 'Bricolage Grotesque', sans-serif; font-size: 1.24rem; margin: 20px 0 8px; color: #0b1324; }
        h4 { font-family: 'Bricolage Grotesque', sans-serif; font-size: 1.06rem; margin: 16px 0 6px; color: #0b1324; }
        img { max-width: 100%; height: auto; border-radius: 10px; }
        blockquote { border-left: 4px solid #1e54a3; background: #f8fafc; padding: 12px 18px; margin: 18px 0; }
        table { border-collapse: collapse; width: 100%; }
        table td, table th { border: 1px solid #cbd5e1; padding: 10px; }
        pre { background: #0f172a; color: #f8fafc; padding: 14px; border-radius: 8px; }
      `,
      images_upload_handler: (blobInfo) => new Promise((resolve, reject) => {
        const fd = new FormData();
        fd.append('file', blobInfo.blob(), blobInfo.filename());

        fetch('{{ route("admin.media.store") }}', {
          method: 'POST',
          headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
          body: fd
        })
        .then((r) => r.json().then((d) => ({ ok: r.ok, data: d })))
        .then(({ ok, data }) => {
          if (!ok || !data.location) {
            reject(data.message || 'Image upload failed.');
            return;
          }
          resolve(data.location);
        })
        .catch(() => reject('Network error uploading image.'));
      })
    });

    // 2. Auto-Slug Generation & Uniqueness Check
    async function generateSlugFromServer(rawText) {
      if (!rawText.trim()) return;
      try {
        const res = await fetch('{{ route("admin.blogs.check-slug") }}', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json'
          },
          body: JSON.stringify({ slug: rawText, ignore_id: blogId })
        });
        if (res.ok) {
          const data = await res.json();
          if (data.slug) {
            slugInput.value = data.slug;
            updateSerpPreview();
          }
        }
      } catch (e) {}
    }

    let slugTimer = null;
    titleInput.addEventListener('input', () => {
      updateSerpPreview();
      if (!slugManuallyEdited) {
        clearTimeout(slugTimer);
        slugTimer = setTimeout(() => generateSlugFromServer(titleInput.value), 280);
      }
    });

    slugInput.addEventListener('input', () => {
      slugManuallyEdited = true;
      updateSerpPreview();
    });
    slugInput.addEventListener('blur', () => {
      if (slugInput.value.trim()) {
        generateSlugFromServer(slugInput.value);
      }
    });
    regenSlugBtn.addEventListener('click', () => {
      slugManuallyEdited = false;
      generateSlugFromServer(titleInput.value);
    });

    // 3. Live Character Counters & Google SERP Preview
    const metaTitle = document.getElementById('metaTitle');
    const metaDesc = document.getElementById('metaDescription');
    const excerptInput = document.getElementById('blogExcerpt');
    const titleCounter = document.getElementById('metaTitleCounter');
    const descCounter = document.getElementById('metaDescCounter');
    const serpUrl = document.getElementById('serpUrlPreview');
    const serpTitle = document.getElementById('serpTitlePreview');
    const serpDesc = document.getElementById('serpDescPreview');
    const baseSiteUrl = '{{ rtrim(config("app.url", url("/")), "/") }}';

    function setCounterState(el, len, minIdeal, maxLimit) {
      el.textContent = `${len} / ${maxLimit} chars`;
      el.classList.remove('good', 'warn', 'over');
      if (len === 0) return;
      if (len > maxLimit) el.classList.add('over');
      else if (len >= minIdeal) el.classList.add('good');
      else el.classList.add('warn');
    }

    function updateSerpPreview() {
      const mt = metaTitle.value.trim();
      const md = metaDesc.value.trim();
      setCounterState(titleCounter, mt.length, 45, 60);
      setCounterState(descCounter, md.length, 120, 160);

      const effectiveTitle = mt || (titleInput.value.trim() ? `${titleInput.value.trim()} | Rob Tech World` : 'Blog Post Title | Rob Tech World');
      const effectiveDesc = md || excerptInput.value.trim() || 'Write a compelling meta description (120–160 characters) to maximize click-through rates from Google Search.';
      const effectiveSlug = slugInput.value.trim() || 'your-blog-slug';

      serpUrl.textContent = `${baseSiteUrl}/blogs/${effectiveSlug}`;
      serpTitle.textContent = effectiveTitle;
      serpDesc.textContent = effectiveDesc;
    }

    metaTitle.addEventListener('input', updateSerpPreview);
    metaDesc.addEventListener('input', updateSerpPreview);
    excerptInput.addEventListener('input', updateSerpPreview);
    updateSerpPreview();

    // 4. SEO Tabs Switcher
    document.querySelectorAll('.seo-tab-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.seo-tab-btn').forEach((b) => b.classList.toggle('active', b === btn));
        document.querySelectorAll('.seo-pane').forEach((p) => p.classList.toggle('active', p.id === btn.dataset.seoTab));
      });
    });

    // 5. Featured Image Local Preview, Replace, Remove & Media Library Picker
    const fileInput = document.getElementById('featuredImageFile');
    const previewImg = document.getElementById('featuredPreviewImg');
    const emptyHolder = document.getElementById('featuredEmptyPlaceholder');
    const removeBtn = document.getElementById('removeFeaturedBtn');
    const existingInput = document.getElementById('existingFeaturedInput');
    const removeFlag = document.getElementById('removeFeaturedInput');
    const altInput = document.getElementById('imageAltInput');

    fileInput.addEventListener('change', () => {
      const file = fileInput.files && fileInput.files[0];
      if (!file) return;
      if (file.size > 5 * 1024 * 1024) {
        alert('Image exceeds maximum 5MB limit. Please choose a smaller JPG, PNG, or WebP file.');
        fileInput.value = '';
        return;
      }
      const reader = new FileReader();
      reader.onload = (ev) => {
        previewImg.src = ev.target.result;
        previewImg.style.display = 'block';
        emptyHolder.style.display = 'none';
        removeBtn.style.display = 'inline-flex';
        removeFlag.value = '0';
      };
      reader.readAsDataURL(file);
    });

    removeBtn.addEventListener('click', () => {
      fileInput.value = '';
      existingInput.value = '';
      removeFlag.value = '1';
      previewImg.src = '';
      previewImg.style.display = 'none';
      emptyHolder.style.display = 'block';
      removeBtn.style.display = 'none';
    });

    // Media Picker Modal (supports both Featured Image selection & TinyMCE Content insertion)
    const mediaModal = document.getElementById('mediaPickerModal');
    const closeMediaBtn = document.getElementById('closeMediaPickerBtn');
    const mediaGrid = document.getElementById('mediaPickerGrid');
    let pickerTarget = 'featured'; // 'featured' | 'editor'

    document.getElementById('chooseFeaturedFromLibraryBtn').addEventListener('click', () => {
      pickerTarget = 'featured';
      mediaModal.classList.add('open');
    });
    document.getElementById('insertFromLibraryEditorBtn').addEventListener('click', () => {
      pickerTarget = 'editor';
      mediaModal.classList.add('open');
    });
    closeMediaBtn.addEventListener('click', () => mediaModal.classList.remove('open'));

    function handleMediaPick(item) {
      const url = item.dataset.url;
      const path = item.dataset.path;
      const alt = item.dataset.alt || '';

      if (pickerTarget === 'featured') {
        fileInput.value = '';
        existingInput.value = path;
        removeFlag.value = '0';
        previewImg.src = url;
        previewImg.style.display = 'block';
        emptyHolder.style.display = 'none';
        removeBtn.style.display = 'inline-flex';
        if (!altInput.value.trim() && alt) {
          altInput.value = alt;
        }
      } else if (tinymce.activeEditor) {
        const escapedAlt = alt.replace(/"/g, '&quot;');
        tinymce.activeEditor.insertContent(`<p><img src="${url}" alt="${escapedAlt}" loading="lazy" /></p>`);
      }
      mediaModal.classList.remove('open');
    }

    mediaGrid.addEventListener('click', (e) => {
      const item = e.target.closest('.media-pick-item');
      if (item) handleMediaPick(item);
    });

    // Quick AJAX Upload inside Media Modal
    document.getElementById('modalQuickUploadBtn').addEventListener('click', async () => {
      const fInput = document.getElementById('modalQuickUploadFile');
      const aInput = document.getElementById('modalQuickUploadAlt');
      if (!fInput.files || !fInput.files[0]) {
        alert('Choose an image file to upload first.');
        return;
      }
      const btn = document.getElementById('modalQuickUploadBtn');
      btn.disabled = true;
      btn.textContent = 'Uploading...';

      const fd = new FormData();
      fd.append('image', fInput.files[0]);
      fd.append('alt_text', aInput.value);

      try {
        const res = await fetch('{{ route("admin.media.store") }}', {
          method: 'POST',
          headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
          body: fd
        });
        const data = await res.json();
        if (!res.ok) {
          alert(data.message || 'Upload failed.');
        } else {
          const card = document.createElement('div');
          card.className = 'media-pick-item selected';
          card.dataset.url = data.url;
          card.dataset.path = data.file_path;
          card.dataset.alt = data.alt_text || '';
          card.innerHTML = `<img src="${data.url}" alt="" /><span>${data.filename}</span>`;
          mediaGrid.prepend(card);
          fInput.value = '';
          aInput.value = '';
          handleMediaPick(card);
        }
      } catch (err) {
        alert('Upload error.');
      } finally {
        btn.disabled = false;
        btn.textContent = 'Upload Now';
      }
    });

    // 6. Publishing Action Buttons (Save Draft, Schedule, Publish Now, Live Preview)
    const publishModeInput = document.getElementById('publishModeInput');

    function syncEditorAndSubmit(mode) {
      if (window.tinymce) tinymce.triggerSave();
      form.action = '{{ $isEdit ? route("admin.blogs.update", $blog) : route("admin.blogs.store") }}';
      form.target = '_self';
      publishModeInput.value = mode;
      if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
      } else {
        form.submit();
      }
    }

    document.getElementById('saveDraftBtn').addEventListener('click', () => syncEditorAndSubmit('draft'));
    document.getElementById('schedulePublishBtn').addEventListener('click', () => {
      document.getElementById('blogStatusSelect').value = 'scheduled';
      syncEditorAndSubmit('schedule');
    });
    document.getElementById('publishNowBtn').addEventListener('click', () => syncEditorAndSubmit('publish_now'));

    // Live Preview before publishing (opens rendered blog detail page in a new tab!)
    document.getElementById('livePreviewBtn').addEventListener('click', () => {
      if (window.tinymce) tinymce.triggerSave();
      const origAction = form.action;
      const origTarget = form.target;
      const methodOverride = form.querySelector('input[name="_method"]');
      if (methodOverride) methodOverride.disabled = true;

      form.action = '{{ route("admin.blogs.live-preview") }}';
      form.target = '_blank';
      form.submit();

      setTimeout(() => {
        if (methodOverride) methodOverride.disabled = false;
        form.action = origAction;
        form.target = origTarget;
      }, 250);
    });
  })();
</script>
@endpush
