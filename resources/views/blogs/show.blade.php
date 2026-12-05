@extends('layouts.site')

@section('title', $blog->finalMetaTitle())
@section('meta_description', $blog->finalMetaDescription())

@push('styles')
<link rel="stylesheet" href="/css/blog-post.css" />
@endpush

@section('head')
  <link rel="canonical" href="{{ $blog->finalCanonical() }}" />
  <meta name="robots" content="{{ $blog->robots ?: 'index,follow' }}" />
  @if ($blog->focus_keyword)
  <meta name="focus-keyword" content="{{ $blog->focus_keyword }}" />
  @endif
  <!-- Open Graph -->
  <meta property="og:type" content="article" />
  <meta property="og:site_name" content="Rob Tech World" />
  <meta property="og:title" content="{{ $blog->og_title ?: $blog->finalMetaTitle() }}" />
  <meta property="og:description" content="{{ $blog->og_description ?: $blog->finalMetaDescription() }}" />
  <meta property="og:url" content="{{ $blog->finalCanonical() }}" />
  <meta property="og:image" content="{{ $blog->finalOgImage() }}" />
  @if ($blog->published_at)
  <meta property="article:published_time" content="{{ $blog->published_at->toIso8601String() }}" />
  <meta property="article:modified_time" content="{{ ($blog->updated_at ?? $blog->published_at)->toIso8601String() }}" />
  @endif
  @if ($blog->category)
  <meta property="article:section" content="{{ $blog->category->name }}" />
  @endif
  <!-- Twitter Card -->
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="{{ $blog->twitter_title ?: $blog->finalMetaTitle() }}" />
  <meta name="twitter:description" content="{{ $blog->twitter_description ?: $blog->finalMetaDescription() }}" />
  <meta name="twitter:image" content="{{ $blog->finalTwitterImage() }}" />
  <script type="application/ld+json">
  {
    "@@context": "https://schema.org",
    "@@type": "Article",
    "headline": @json($blog->title),
    "description": @json($blog->finalMetaDescription()),
    "image": [@json($blog->finalOgImage())],
    "datePublished": @json($blog->published_at?->toIso8601String()),
    "dateModified": @json(($blog->updated_at ?? $blog->published_at)?->toIso8601String()),
    "author": { "@@type": "Organization", "name": @json($blog->author_name ?: 'Rob Tech World Team'), "url": @json(url('/')) },
    "publisher": {
      "@@type": "Organization",
      "name": "Rob Tech World",
      "logo": { "@@type": "ImageObject", "url": @json(asset('/images/robtech-logo.webp')) }
    },
    "mainEntityOfPage": { "@@type": "WebPage", "@@id": @json($blog->finalCanonical()) }
  }
  </script>
  <script type="application/ld+json">
  {
    "@@context": "https://schema.org",
    "@@type": "BreadcrumbList",
    "itemListElement": [
      { "@@type": "ListItem", "position": 1, "name": "Home", "item": @json(url('/index.html')) },
      { "@@type": "ListItem", "position": 2, "name": "Blogs", "item": @json(url('/blogs')) },
      { "@@type": "ListItem", "position": 3, "name": @json($blog->title), "item": @json($blog->finalCanonical()) }
    ]
  }
  </script>
@endsection

@section('content')
<main>
    @isset($preview)
    <div style="background:#fef3c7;border-bottom:1px solid #f59e0b;color:#92400e;text-align:center;padding:10px 16px;font-weight:700;font-size:.9rem;">
      Admin preview — this post is {{ $blog->status }} and is not visible to the public.
      <a href="/admin/blogs/{{ $blog->id }}/edit" style="color:#1E54A3;text-decoration:underline;">Back to editing</a>
    </div>
    @endisset

    <section class="bp-hero">
      <div class="container">
        <div class="bp-hero-inner">
          <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="/index.html">Home</a>
            <span>/</span>
            <a href="/blogs">Blogs</a>
            <span>/</span>
            <span>{{ $blog->title }}</span>
          </nav>
          <span class="section-eyebrow">Rob Tech World Insights</span>
          <h1 class="bp-title">{{ $blog->title }}</h1>
          <div class="bp-meta">
            @if ($blog->category)
            <span class="bp-meta-pill">{{ $blog->category->name }}</span>
            @endif
            <span>{{ $blog->published_at?->format('M j, Y') }}</span>
            <span>By {{ $blog->author_name ?: 'Rob Tech World Team' }}</span>
            <span>{{ $blog->finalReadingTime() }} min read</span>
          </div>
        </div>
      </div>
    </section>

    <section class="section bp-section">
      <div class="container">
        <div class="bp-layout">
          <article class="bp-article">
            <div class="bp-featured-img">
              <img src="{{ $blog->featuredImageUrl() }}" alt="{{ $blog->featured_image_alt ?: $blog->title }}" />
            </div>
            <div class="bp-content">
              {!! $blog->content !!}
            </div>

            @if ($blog->tags->isNotEmpty())
            <div class="bp-tags">
              @foreach ($blog->tags as $tag)
                <span class="bp-tag">{{ $tag->name }}</span>
              @endforeach
            </div>
            @endif

            <div class="bp-share" aria-label="Share this article">
              <span>Share:</span>
              <a href="https://twitter.com/intent/tweet?text={{ urlencode($blog->title) }}&amp;url={{ urlencode($blog->finalCanonical()) }}" target="_blank" rel="noopener noreferrer">X (Twitter)</a>
              <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($blog->finalCanonical()) }}" target="_blank" rel="noopener noreferrer">Facebook</a>
              <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($blog->finalCanonical()) }}" target="_blank" rel="noopener noreferrer">LinkedIn</a>
              <a href="https://wa.me/?text={{ urlencode($blog->title.' '.$blog->finalCanonical()) }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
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

            <div class="bp-side-card">
              <span class="bp-side-eyebrow">More From Our Blog</span>
              <h3>Related Articles</h3>
              <div class="bp-related-list">
                @foreach ($related as $rel)
                <a href="{{ $rel->url() }}">{{ $rel->title }}</a>
                @endforeach
              </div>
              <a href="/blogs" class="bp-all-link">&larr; View All Blogs</a>
            </div>
          </aside>
        </div>
      </div>
    </section>
  </main>
@endsection
