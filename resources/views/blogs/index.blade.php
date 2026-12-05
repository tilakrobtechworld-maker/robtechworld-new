@extends('layouts.site')

@section('title', 'Blogs | Rob Tech World')
@section('meta_description', 'Read digital strategy articles, technical SEO guides, Google algorithm updates, and conversion UX insights from Rob Tech World.')

@push('styles')
<link rel="stylesheet" href="/css/blogs.css" />
@endpush

@section('content')
<main>
    <!-- BLOGS HERO -->
    <section class="page-hero blogs-hero">
      <div class="container">
        <div class="blogs-hero-inner" data-reveal="up">
          <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="/index.html">Home</a>
            <span>/</span>
            <span>Blogs</span>
          </nav>
          <span class="section-eyebrow">Insights &amp; Articles</span>
          <h1 class="page-hero-title">Digital Growth Insights &amp; Playbooks</h1>
          <p class="lead-text blogs-hero-lead">
            Explore all {{ $total }} articles on SEO, Google algorithm updates, web development, AI search, and client growth stories from Rob Tech World.
          </p>

          <div class="service-tabs blog-filter-tabs" role="tablist" aria-label="Filter Blogs by Topic">
            <a href="/blogs" class="tab-btn blog-tab{{ $category ? '' : ' active' }}" data-blog-filter="all">All Articles ({{ $total }})</a>
            @foreach ($categories as $cat)
              <a href="/blogs?category={{ $cat->slug }}" class="tab-btn blog-tab{{ $category && $category->id === $cat->id ? ' active' : '' }}" data-blog-filter="{{ $cat->slug }}">{{ $cat->name }} ({{ $cat->visible_count }})</a>
            @endforeach
          </div>
        </div>
      </div>
    </section>

    <!-- FEATURED + BLOGS GRID -->
    <section class="section blogs-section" id="blogs">
      <div class="container">
        @if ($featured)
        <article class="featured-blog-card" data-reveal="up">
          <a href="{{ $featured->url() }}" class="featured-blog-thumb">
            <img src="{{ $featured->featuredImageUrl() }}" alt="{{ $featured->featured_image_alt ?: $featured->title }}" />
          </a>
          <div class="featured-blog-body">
            <div class="blog-meta">
              <span class="blog-cat cat-blue">Featured &bull; {{ $featured->category?->name }}</span>
              <span class="blog-date">{{ $featured->published_at?->format('M j, Y') }}</span>
            </div>
            <h2>{{ $featured->title }}</h2>
            <p>{{ \Illuminate\Support\Str::limit($featured->excerpt ?: $featured->finalMetaDescription(), 180) }}</p>
            <div>
              <a href="{{ $featured->url() }}" class="btn btn-primary">
                Read Full Article &rarr;
              </a>
            </div>
          </div>
        </article>
        @endif

        <div class="blogs-grid" id="blogsPageGrid">
        @forelse ($blogs as $blog)
          <article class="blog-card" data-blog-cat="{{ $blog->category?->slug }}">
            <a href="{{ $blog->url() }}" class="blog-thumb">
              <img src="{{ $blog->featuredImageUrl() }}" alt="{{ $blog->featured_image_alt ?: $blog->title }}" loading="lazy" />
            </a>
            <div class="blog-body">
              <div class="blog-meta">
                <span class="blog-cat {{ $blog->category?->cssClass() ?? 'cat-blue' }}">{{ $blog->category?->name ?? 'Blog' }}</span>
                <span class="blog-date">{{ $blog->published_at?->format('M j, Y') }}</span>
              </div>
              <h3>{{ $blog->title }}</h3>
              <p>{{ \Illuminate\Support\Str::limit($blog->excerpt ?: $blog->finalMetaDescription(), 150) }}</p>
              <a href="{{ $blog->url() }}" class="blog-link">Read Article &rarr;</a>
            </div>
          </article>
        @empty
          <p style="padding:24px 0;">No articles published in this category yet. Please check back soon.</p>
        @endforelse
        </div>

        @if ($blogs->hasPages())
        <nav class="blog-pagination" aria-label="Blog pages">
          @if ($blogs->onFirstPage())
            <span class="blog-page-btn is-disabled">&larr; Previous</span>
          @else
            <a class="blog-page-btn" href="{{ $blogs->previousPageUrl() }}">&larr; Previous</a>
          @endif

          @foreach (range(1, $blogs->lastPage()) as $page)
            @if ($page === $blogs->currentPage())
              <span class="blog-page-btn is-current">{{ $page }}</span>
            @else
              <a class="blog-page-btn" href="{{ $blogs->url($page) }}">{{ $page }}</a>
            @endif
          @endforeach

          @if ($blogs->hasMorePages())
            <a class="blog-page-btn" href="{{ $blogs->nextPageUrl() }}">Next &rarr;</a>
          @else
            <span class="blog-page-btn is-disabled">Next &rarr;</span>
          @endif
        </nav>
        @endif
      </div>
    </section>
  </main>
@endsection
