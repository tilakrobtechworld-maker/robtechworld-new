@php
  $canonicalUrl = $blog->canonical_url ?: url('/blogs/' . $blog->slug);
  $metaTitle = $blog->effective_meta_title;
  $metaDesc = $blog->effective_meta_description;
  $robotsDirective = (!empty($isPreview) || !$blog->robots_index) ? 'noindex, nofollow' : 'index, follow, max-image-preview:large, max-snippet:-1';
  $ogTitle = $blog->og_title ?: $metaTitle;
  $ogDesc = $blog->og_description ?: $metaDesc;
  $ogImg = str_starts_with($blog->og_image_url, 'http') ? $blog->og_image_url : url($blog->og_image_url);
  $twTitle = $blog->twitter_title ?: $ogTitle;
  $twDesc = $blog->twitter_description ?: $ogDesc;
  $twImg = str_starts_with($blog->twitter_image_url, 'http') ? $blog->twitter_image_url : url($blog->twitter_image_url);
  $publishedIso = ($blog->published_at ?? $blog->created_at ?? now())->toIso8601String();
  $modifiedIso = ($blog->updated_at ?? $blog->published_at ?? now())->toIso8601String();
  $readingMinutes = $blog->reading_time ?: \App\Models\Blog::calculateReadingTime($blog->content);

  $articleSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'BlogPosting',
    'mainEntityOfPage' => [
      '@type' => 'WebPage',
      '@id' => $canonicalUrl,
    ],
    'headline' => $blog->title,
    'description' => $metaDesc,
    'image' => [$ogImg],
    'author' => [
      '@type' => 'Person',
      'name' => $blog->display_author,
    ],
    'publisher' => [
      '@type' => 'Organization',
      'name' => 'Rob Tech World',
      'logo' => [
        '@type' => 'ImageObject',
        'url' => url('/images/robtech-logo.webp'),
      ],
    ],
    'datePublished' => $publishedIso,
    'dateModified' => $modifiedIso,
    'articleSection' => $blog->category?->name ?? 'Digital Marketing',
    'keywords' => $blog->focus_keyword ?: ($blog->tags->pluck('name')->implode(', ') ?: $blog->category?->name),
  ];

  $breadcrumbSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
      [
        '@type' => 'ListItem',
        'position' => 1,
        'name' => 'Home',
        'item' => url('/index.html'),
      ],
      [
        '@type' => 'ListItem',
        'position' => 2,
        'name' => 'Blogs',
        'item' => url('/blogs.html'),
      ],
      [
        '@type' => 'ListItem',
        'position' => 3,
        'name' => $blog->title,
        'item' => $canonicalUrl,
      ],
    ],
  ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{{ $metaTitle }}</title>
  <meta name="description" content="{{ $metaDesc }}" />
  <meta name="robots" content="{{ $robotsDirective }}" />
  @if($blog->focus_keyword)
  <meta name="keywords" content="{{ $blog->focus_keyword }}" />
  @endif
  <link rel="canonical" href="{{ $canonicalUrl }}" />

  <!-- Open Graph Tags -->
  <meta property="og:type" content="article" />
  <meta property="og:site_name" content="Rob Tech World" />
  <meta property="og:title" content="{{ $ogTitle }}" />
  <meta property="og:description" content="{{ $ogDesc }}" />
  <meta property="og:url" content="{{ $canonicalUrl }}" />
  <meta property="og:image" content="{{ $ogImg }}" />
  <meta property="article:published_time" content="{{ $publishedIso }}" />
  <meta property="article:modified_time" content="{{ $modifiedIso }}" />
  @if($blog->category)
  <meta property="article:section" content="{{ $blog->category->name }}" />
  @endif

  <!-- Twitter Card Tags -->
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="{{ $twTitle }}" />
  <meta name="twitter:description" content="{{ $twDesc }}" />
  <meta name="twitter:image" content="{{ $twImg }}" />

  <link rel="icon" type="image/png" href="/images/favicon.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="/styles.css?v=20261208d" />
  <link rel="stylesheet" href="/css/blog-post.css?v=20261208d" />
  <style>
    /* Rich WYSIWYG Content Enhancements matching Rob Tech World brand */
    .bp-content img {
      max-width: 100%;
      height: auto;
      border-radius: 12px;
      margin: 22px 0;
      border: 1px solid #e2e8f0;
    }
    .bp-content figure {
      margin: 24px 0;
    }
    .bp-content figure img {
      margin-bottom: 8px;
    }
    .bp-content figcaption {
      font-size: 0.86rem;
      color: #475569;
      text-align: center;
      font-style: italic;
    }
    .bp-content table {
      width: 100%;
      border-collapse: collapse;
      margin: 24px 0;
      font-size: 0.94rem;
      overflow-x: auto;
      display: block;
    }
    @media (min-width: 680px) {
      .bp-content table { display: table; }
    }
    .bp-content th,
    .bp-content td {
      border: 1px solid #e2e8f0;
      padding: 12px 14px;
      text-align: left;
    }
    .bp-content th {
      background: #eef4fc;
      color: var(--ink-strong);
      font-weight: 800;
    }
    .bp-content tr:nth-child(even) td {
      background: #f8fafc;
    }
    .bp-content pre {
      background: #0f172a;
      color: #f8fafc;
      padding: 18px 20px;
      border-radius: 12px;
      overflow-x: auto;
      font-size: 0.88rem;
      line-height: 1.65;
      margin: 22px 0;
    }
    .bp-content code {
      background: #eef4fc;
      color: #1e54a3;
      padding: 2px 6px;
      border-radius: 5px;
      font-size: 0.9em;
    }
    .bp-content pre code {
      background: transparent;
      color: inherit;
      padding: 0;
    }
    .bp-content iframe {
      max-width: 100%;
      width: 100%;
      aspect-ratio: 16 / 9;
      height: auto;
      border: 0;
      border-radius: 14px;
      margin: 24px 0;
    }
    .bp-tags-row {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
      margin-top: 32px;
      padding-top: 22px;
      border-top: 1px solid #e2e8f0;
    }
    .bp-tag-chip {
      font-size: 0.8rem;
      font-weight: 700;
      color: var(--blue-logo);
      background: #eef4fc;
      padding: 5px 12px;
      border-radius: 999px;
    }
    .bp-share-bar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      margin-top: 26px;
      padding: 18px 22px;
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 14px;
    }
    .bp-share-label {
      font-family: var(--font-display);
      font-weight: 800;
      font-size: 0.92rem;
      color: var(--ink-strong);
    }
    .bp-share-links {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
    }
    .bp-share-btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      border-radius: 10px;
      font-size: 0.82rem;
      font-weight: 700;
      background: #ffffff;
      border: 1px solid #cbd5e1;
      color: var(--ink-strong);
      cursor: pointer;
      transition: all 0.18s ease;
    }
    .bp-share-btn:hover {
      border-color: var(--blue-logo);
      color: var(--blue-logo);
      transform: translateY(-1px);
    }
    .admin-preview-banner {
      background: #0b1324;
      color: #ffffff;
      padding: 11px 20px;
      font-size: 0.86rem;
      font-weight: 600;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      position: sticky;
      top: 0;
      z-index: 2500;
      border-bottom: 3px solid #d9232e;
    }
    .admin-preview-banner a {
      color: #ffffff;
      background: #1e54a3;
      padding: 6px 14px;
      border-radius: 8px;
      font-weight: 700;
      font-size: 0.82rem;
    }
  </style>

  <!-- JSON-LD Structured Data: BlogPosting + BreadcrumbList -->
  <script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
  <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
</head>
<body>
  @if(!empty($isPreview))
  <div class="admin-preview-banner">
    <span>
      <strong>ADMIN PREVIEW MODE</strong> &mdash; Status: <span style="text-transform:uppercase;color:#fca5a5;">{{ $blog->status }}</span> (Search indexing disabled on preview)
    </span>
    <div style="display:flex;gap:10px;">
      @if($blog->exists)
        <a href="{{ route('admin.blogs.edit', $blog) }}">&larr; Back to Editor</a>
      @endif
      <a href="{{ route('admin.blogs.index') }}" style="background:#334155;">All Blogs</a>
    </div>
  </div>
  @endif

  @include('frontend.partials.header')

  <main>
    <section class="bp-hero">
      <div class="container">
        <div class="bp-hero-inner">
          <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="/index.html">Home</a>
            <span>/</span>
            <a href="/blogs.html">Blogs</a>
            @if($blog->category)
              <span>/</span>
              <a href="{{ route('blogs.index', ['category' => $blog->category->slug]) }}">{{ $blog->category->name }}</a>
            @endif
            <span>/</span>
            <span>{{ $blog->title }}</span>
          </nav>
          <span class="section-eyebrow">Rob Tech World Insights</span>
          <h1 class="bp-title">{{ $blog->title }}</h1>
          <div class="bp-meta">
            @if($blog->category)
              <a href="{{ route('blogs.index', ['category' => $blog->category->slug]) }}" class="bp-meta-pill">{{ $blog->category->name }}</a>
            @endif
            <span>{{ ($blog->published_at ?? $blog->created_at ?? now())->format('M j, Y') }}</span>
            <span>&bull;</span>
            <span>By {{ $blog->display_author }}</span>
            <span>&bull;</span>
            <span>{{ $readingMinutes }} min read</span>
          </div>
        </div>
      </div>
    </section>

    <section class="section bp-section">
      <div class="container">
        <div class="bp-layout">
          <article class="bp-article">
            @if($blog->featured_image)
            <div class="bp-featured-img">
              <img src="{{ $blog->featured_image_url }}"
                   alt="{{ $blog->image_alt ?: $blog->title }}"
                   loading="eager"
                   decoding="async" />
            </div>
            @endif

            <div class="bp-content">
              {!! $blog->content !!}
            </div>

            @if($blog->tags && $blog->tags->isNotEmpty())
            <div class="bp-tags-row" aria-label="Article Tags">
              <strong style="font-size:0.84rem;color:var(--ink-strong);">Topics:</strong>
              @foreach($blog->tags as $tag)
                <span class="bp-tag-chip">#{{ $tag->name }}</span>
              @endforeach
            </div>
            @endif

            @php
              $shareUrl = urlencode($canonicalUrl);
              $shareTitle = urlencode($blog->title);
            @endphp
            <div class="bp-share-bar">
              <span class="bp-share-label">Share This Article:</span>
              <div class="bp-share-links">
                <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ $shareUrl }}" target="_blank" rel="noopener noreferrer" class="bp-share-btn" aria-label="Share on LinkedIn">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg>
                  LinkedIn
                </a>
                <a href="https://twitter.com/intent/tweet?url={{ $shareUrl }}&text={{ $shareTitle }}" target="_blank" rel="noopener noreferrer" class="bp-share-btn" aria-label="Share on X / Twitter">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                  Post on X
                </a>
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener noreferrer" class="bp-share-btn" aria-label="Share on Facebook">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                  Facebook
                </a>
                <a href="https://api.whatsapp.com/send?text={{ $shareTitle }}%20{{ $shareUrl }}" target="_blank" rel="noopener noreferrer" class="bp-share-btn" aria-label="Share on WhatsApp">
                  WhatsApp
                </a>
                <button type="button" class="bp-share-btn" id="copyArticleLinkBtn" data-url="{{ $canonicalUrl }}">
                  Copy Link
                </button>
              </div>
            </div>
          </article>

          <aside class="bp-sidebar">
            <div class="bp-side-card bp-cta-card">
              <span class="bp-side-eyebrow">Free Growth Audit</span>
              <h3>Want Higher Rankings &amp; Qualified Leads?</h3>
              <p>Get a tailored SEO, website design, or performance marketing roadmap built for your business goals.</p>
              <ul class="bp-cta-list">
                <li>
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                  Technical SEO &amp; Backlink Audit
                </li>
                <li>
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                  Conversion-Focused UI/UX Review
                </li>
                <li>
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                  Custom 90-Day Growth Roadmap
                </li>
              </ul>
              <a href="/contact.html" class="btn btn-primary" style="width:100%;justify-content:center;">Book Free Consultation &rarr;</a>
              <a href="tel:+919816143435" class="bp-cta-call">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                Call +91 98161 43435
              </a>
            </div>

            @if($relatedBlogs && $relatedBlogs->isNotEmpty())
            <div class="bp-side-card">
              <span class="bp-side-eyebrow">More From Our Blog</span>
              <h3>Related Articles</h3>
              <div class="bp-related-list">
                @foreach($relatedBlogs as $rel)
                  <a href="{{ $rel->url }}">{{ $rel->title }}</a>
                @endforeach
              </div>
              <a href="/blogs.html" class="bp-all-link">&larr; View All Blogs</a>
            </div>
            @endif
          </aside>
        </div>
      </div>
    </section>

  @include('frontend.partials.footer')

  <script src="/script.js?v=20261208d"></script>
  <script>
    const copyBtn = document.getElementById('copyArticleLinkBtn');
    if (copyBtn) {
      copyBtn.addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(copyBtn.dataset.url || window.location.href);
          const orig = copyBtn.textContent;
          copyBtn.textContent = 'Copied!';
          setTimeout(() => { copyBtn.textContent = orig; }, 1800);
        } catch (e) {}
      });
    }
  </script>
</body>
</html>
