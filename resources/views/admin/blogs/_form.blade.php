<form method="POST" action="{{ $blog->exists ? '/admin/blogs/'.$blog->id : '/admin/blogs' }}" enctype="multipart/form-data">
  @csrf
  @if ($blog->exists) @method('PUT') @endif

  <div class="form-grid">
    <div>
      <div class="card">
        <div class="field">
          <label for="blog-title">Blog Title *</label>
          <input type="text" id="blog-title" name="title" value="{{ old('title', $blog->title) }}" required placeholder="e.g. How to Rank Your Website on Google in 2026" />
        </div>

        <div class="field">
          <label for="blog-slug">URL Slug</label>
          <input type="text" id="blog-slug" name="slug" value="{{ old('slug', $blog->slug) }}" data-touched="{{ $blog->exists && $blog->slug ? '1' : '0' }}" placeholder="auto-generated-from-title" />
          <div class="hint">Public URL: {{ url('/blogs') }}/<span id="slug-preview">{{ old('slug', $blog->slug) ?: 'your-post-slug' }}</span> — changing a published slug automatically 301-redirects the old URL.</div>
        </div>

        <div class="field">
          <label for="excerpt">Short Description (excerpt)</label>
          <textarea id="excerpt" name="excerpt" rows="3" placeholder="Shown on the blog listing page under the title.">{{ old('excerpt', $blog->excerpt) }}</textarea>
        </div>

        <div class="field">
          <label for="blog-content">Full Blog Content *</label>
          <textarea id="blog-content" name="content" rows="22" placeholder="Write or paste your article here. Formatting from Google Docs / Word is cleaned up automatically.">{{ old('content', $blog->content) }}</textarea>
          <div class="hint">Supports headings, lists, links, images (upload directly from the editor toolbar), tables, blockquotes and YouTube embeds. Paste from Google Docs or Word works as-is.</div>
        </div>
      </div>

      <div class="card">
        <h2>SEO</h2>

        <div class="field">
          <label for="meta_title">Meta Title</label>
          <input type="text" id="meta_title" name="meta_title" value="{{ old('meta_title', $blog->meta_title) }}" placeholder="Defaults to: {{ $blog->title ? $blog->title.' | Rob Tech World' : 'Blog Title | Rob Tech World' }}" />
          <div class="counter" id="meta_title_counter"></div>
        </div>

        <div class="field">
          <label for="meta_description">Meta Description</label>
          <textarea id="meta_description" name="meta_description" rows="3">{{ old('meta_description', $blog->meta_description) }}</textarea>
          <div class="counter" id="meta_description_counter"></div>
        </div>

        <div class="field">
          <label for="focus_keyword">Focus Keyword</label>
          <input type="text" id="focus_keyword" name="focus_keyword" value="{{ old('focus_keyword', $blog->focus_keyword) }}" placeholder="e.g. local seo services" />
        </div>

        <div class="field">
          <label for="canonical_url">Canonical URL</label>
          <input type="url" id="canonical_url" name="canonical_url" value="{{ old('canonical_url', $blog->canonical_url) }}" placeholder="Leave empty for the default /blogs/{slug} URL" />
        </div>

        <div class="field">
          <label for="robots">Robots</label>
          <select id="robots" name="robots">
            @foreach (['index,follow' => 'Index, Follow', 'index,nofollow' => 'Index, NoFollow', 'noindex,follow' => 'NoIndex, Follow', 'noindex,nofollow' => 'NoIndex, NoFollow'] as $value => $label)
              <option value="{{ $value }}" {{ old('robots', $blog->robots ?: 'index,follow') === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
        </div>

        <div class="field">
          <label for="og_title">Open Graph Title</label>
          <input type="text" id="og_title" name="og_title" value="{{ old('og_title', $blog->og_title) }}" placeholder="Defaults to the meta title" />
        </div>
        <div class="field">
          <label for="og_description">Open Graph Description</label>
          <textarea id="og_description" name="og_description" rows="2">{{ old('og_description', $blog->og_description) }}</textarea>
        </div>
        <div class="field">
          <label for="og_image">Open Graph Image (URL or path)</label>
          <input type="text" id="og_image" name="og_image" value="{{ old('og_image', $blog->og_image) }}" placeholder="/images/blog/your-image.jpg or https://…" />
          <div class="hint">Leave empty to use the featured image.</div>
        </div>

        <div class="field">
          <label for="twitter_title">Twitter Title</label>
          <input type="text" id="twitter_title" name="twitter_title" value="{{ old('twitter_title', $blog->twitter_title) }}" placeholder="Defaults to the meta title" />
        </div>
        <div class="field">
          <label for="twitter_description">Twitter Description</label>
          <textarea id="twitter_description" name="twitter_description" rows="2">{{ old('twitter_description', $blog->twitter_description) }}</textarea>
        </div>
        <div class="field" style="margin-bottom:0;">
          <label for="twitter_image">Twitter Image (URL or path)</label>
          <input type="text" id="twitter_image" name="twitter_image" value="{{ old('twitter_image', $blog->twitter_image) }}" placeholder="/images/blog/your-image.jpg or https://…" />
          <div class="hint">Leave empty to use the Open Graph / featured image.</div>
        </div>
      </div>
    </div>

    <div class="side">
      <div class="card">
        <h2>Publish</h2>
        <p style="margin-top:0;color:var(--muted);font-weight:600;font-size:.88rem;">
          Status:
          @if ($blog->exists && $blog->isVisible()) <span class="badge badge-published">Published</span>
          @elseif ($blog->exists && $blog->status === 'scheduled') <span class="badge badge-scheduled">Scheduled</span>
          @elseif ($blog->exists) <span class="badge badge-draft">Draft</span>
          @else <span class="badge badge-draft">New post</span> @endif
          @if ($blog->exists && $blog->published_at)
            <br /><small>{{ $blog->published_at->format('M j, Y g:i A') }}</small>
          @endif
        </p>

        <div class="field" id="schedule-wrap">
          <label for="scheduled_at">Schedule date &amp; time</label>
          <input type="datetime-local" id="scheduled_at" name="scheduled_at" value="{{ old('scheduled_at', $blog->exists && $blog->status === 'scheduled' && $blog->published_at ? $blog->published_at->format('Y-m-d\TH:i') : '') }}" />
          <div class="hint">Set a future date/time, then click <strong>Schedule</strong>. It goes live automatically at that time.</div>
        </div>

        <label class="checkline">
          <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $blog->is_featured) ? 'checked' : '' }} />
          Featured blog (hero card on the listing page)
        </label>

        <div style="display:flex;flex-direction:column;gap:10px;margin-top:14px;">
          <button class="btn btn-red" type="submit" name="action" value="publish" data-publish-action="publish">Publish</button>
          <button class="btn" type="submit" name="action" value="schedule" data-publish-action="schedule">Schedule Publication</button>
          <button class="btn" type="submit" name="action" value="draft" data-publish-action="draft">Save as Draft</button>
          @if ($blog->exists)
            <a class="btn" href="/admin/blogs/{{ $blog->id }}/preview" target="_blank" rel="noopener" style="justify-content:center;">Preview Blog</a>
          @endif
        </div>
      </div>

      <div class="card">
        <h2>Organization</h2>
        <div class="field">
          <label for="author_name">Author Name *</label>
          <input type="text" id="author_name" name="author_name" value="{{ old('author_name', $blog->author_name ?: \App\Models\Setting::getValue('default_author', config('blog.default_author'))) }}" required />
        </div>
        <div class="field">
          <label for="category_id">Category</label>
          <select id="category_id" name="category_id">
            <option value="">— No category —</option>
            @foreach ($categories as $cat)
              <option value="{{ $cat->id }}" {{ (string) old('category_id', $blog->category_id) === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="field" style="margin-bottom:0;">
          <label for="tags">Tags (comma separated)</label>
          <input type="text" id="tags" name="tags" value="{{ old('tags', $tagsValue) }}" list="tag-suggestions" placeholder="seo, google updates, website design" />
          <datalist id="tag-suggestions">
            @foreach ($allTags as $tagName)<option value="{{ $tagName }}"></option>@endforeach
          </datalist>
        </div>
      </div>

      <div class="card">
        <h2>Featured Image</h2>
        @if ($blog->exists && $blog->featured_image)
          <img src="{{ $blog->featuredImageUrl() }}" alt="" style="width:100%;border-radius:12px;border:1px solid var(--border);margin-bottom:14px;" />
        @endif
        <div class="field">
          <label for="featured_image">Upload new image</label>
          <input type="file" id="featured_image" name="featured_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" />
          <div class="hint">JPG, JPEG, PNG or WebP, max 5 MB.</div>
        </div>
        <div class="field">
          <label for="featured_image_path">…or choose from Media Library</label>
          <select id="featured_image_path" name="featured_image_path">
            <option value="">— Keep current / none —</option>
            @foreach ($mediaImages as $media)
              <option value="{{ $media->file_path }}" {{ old('featured_image_path') === $media->file_path ? 'selected' : '' }}>{{ $media->file_name }}</option>
            @endforeach
          </select>
          <div class="hint"><a href="/admin/media" target="_blank" rel="noopener">Open Media Library</a> to upload more.</div>
        </div>
        <div class="field" style="margin-bottom:0;">
          <label for="featured_image_alt">Image Alt Text</label>
          <input type="text" id="featured_image_alt" name="featured_image_alt" value="{{ old('featured_image_alt', $blog->featured_image_alt) }}" placeholder="Describe the image for accessibility &amp; SEO" />
        </div>
      </div>
    </div>
  </div>
</form>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tinymce@7.9.1/tinymce.min.js" referrerpolicy="origin"></script>
<script>
(function () {
  // Keep the slug preview in sync.
  var slugInput = document.getElementById('blog-slug');
  var slugPreview = document.getElementById('slug-preview');
  if (slugInput && slugPreview) {
    slugInput.addEventListener('input', function () {
      slugPreview.textContent = slugInput.value || 'your-post-slug';
    });
  }

  // TinyMCE — if the CDN cannot load, the plain textarea above still works.
  if (!window.tinymce) return;

  tinymce.init({
    selector: '#blog-content',
    height: 560,
    menubar: true,
    branding: false,
    promotion: false,
    license_key: 'gpl',
    plugins: 'link image lists table media code fullscreen preview wordcount autolink searchreplace visualblocks',
    toolbar: 'undo redo | blocks | bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media table blockquote | removeformat code | fullscreen preview',
    block_formats: 'Paragraph=p; Heading 2=h2; Heading 3=h3; Heading 4=h4; Blockquote=blockquote',
    image_caption: true,
    image_advtab: true,
    image_title: true,
    automatic_uploads: true,
    paste_as_text: false,
    media_live_embeds: true,
    extended_valid_elements: 'iframe[src|width|height|title|allow|allowfullscreen|frameborder|loading|referrerpolicy]',
    content_style: "body{font-family:Manrope,system-ui,sans-serif;font-size:16px;line-height:1.7;color:#000} h2{font-size:1.55rem} h3{font-size:1.24rem} h4{font-size:1.06rem} blockquote{background:#f8fafc;border-left:4px solid #1E54A3;padding:14px 18px} img{max-width:100%;height:auto} table{border-collapse:collapse;width:100%} td,th{border:1px solid #e2e8f0;padding:8px}",
    images_upload_handler: function (blobInfo) {
      return new Promise(function (resolve, reject) {
        var form = new FormData();
        form.append('file', blobInfo.blob(), blobInfo.filename());
        form.append('_token', document.querySelector('input[name="_token"]').value);
        fetch('/admin/media/tinymce-upload', {
          method: 'POST',
          body: form,
          credentials: 'same-origin',
          headers: { 'Accept': 'application/json' }
        })
          .then(function (r) { return r.json(); })
          .then(function (json) {
            if (json.location) resolve(json.location);
            else reject('Upload failed');
          })
          .catch(function () { reject('Upload failed'); });
      });
    }
  });
})();
</script>
@endpush
