<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{{ $pageTitle }}</title>
  <meta name="description" content="{{ $metaDescription }}" />
  <meta name="robots" content="index, follow" />
  <link rel="canonical" href="{{ $activeCategory ? url('/blogs.html?category=' . $activeCategory->slug) : url('/blogs.html') }}" />

  <!-- Open Graph -->
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="Rob Tech World" />
  <meta property="og:title" content="{{ $pageTitle }}" />
  <meta property="og:description" content="{{ $metaDescription }}" />
  <meta property="og:url" content="{{ $activeCategory ? url('/blogs.html?category=' . $activeCategory->slug) : url('/blogs.html') }}" />
  <meta property="og:image" content="{{ $primaryFeatured ? url($primaryFeatured->featured_image_url) : url('/images/robtech-logo.webp') }}" />

  <!-- Twitter Card -->
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="{{ $pageTitle }}" />
  <meta name="twitter:description" content="{{ $metaDescription }}" />
  <meta name="twitter:image" content="{{ $primaryFeatured ? url($primaryFeatured->featured_image_url) : url('/images/robtech-logo.webp') }}" />

  <link rel="icon" type="image/png" href="/images/favicon.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="/styles.css?v=20261208d" />
  <link rel="stylesheet" href="/css/blogs.css?v=20261208d" />
  <style>
    .blogs-empty-state {
      text-align: center;
      padding: 64px 24px;
      background: #f8fafc;
      border: 1px dashed #cbd5e1;
      border-radius: 18px;
      margin: 20px 0;
    }
    .blogs-empty-state h3 {
      font-size: 1.35rem;
      margin-bottom: 10px;
      color: var(--ink-strong);
    }
    .blogs-empty-state p {
      max-width: 520px;
      margin: 0 auto 20px;
      color: #475569;
    }
    .blogs-pagination-bar {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 18px;
      margin-top: 38px;
    }
    .blogs-page-links {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      justify-content: center;
      gap: 8px;
    }
    .blogs-page-links a,
    .blogs-page-links span {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 40px;
      height: 40px;
      padding: 0 14px;
      border-radius: 10px;
      font-weight: 700;
      font-size: 0.88rem;
      border: 1px solid #e2e8f0;
      background: #ffffff;
      color: var(--ink-strong);
      transition: all 0.2s ease;
    }
    .blogs-page-links a:hover {
      border-color: var(--blue-logo);
      color: var(--blue-logo);
    }
    .blogs-page-links span.active-page {
      background: var(--blue-logo);
      border-color: var(--blue-logo);
      color: #ffffff;
    }
    .blog-filter-tabs a.tab-btn {
      text-decoration: none;
    }
  </style>

  @php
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
      ],
    ];
  @endphp
  <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
</head>
<body>
@include('frontend.partials.header')

  <main>
    <!-- BLOGS HERO (Preserving exact design & classes of blogs.html) -->
    <section class="page-hero blogs-hero">
      <div class="container">
        <div class="blogs-hero-inner" data-reveal="up">
          <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="/index.html">Home</a>
            <span>/</span>
            <span>Blogs</span>
          </nav>
          <span class="section-eyebrow">Insights &amp; Articles</span>
          <h1 class="page-hero-title">{{ $heroHeading }}</h1>
          <p class="lead-text blogs-hero-lead">
            Explore all <span id="totalBlogsCountText">{{ $totalPublishedCount }}</span> articles on SEO, Google algorithm updates, web development, AI search, and client growth stories from Rob Tech World.
          </p>

          <div class="service-tabs blog-filter-tabs" id="dynamicBlogCategoryTabs" role="tablist" aria-label="Filter Blogs by Topic">
            <a href="{{ route('blogs.index') }}"
               class="tab-btn {{ (!$activeCategory) ? 'active' : '' }}"
               data-cat-slug="all">
              All Articles ({{ $totalPublishedCount }})
            </a>
            @foreach($categories as $category)
              @if($category->published_blogs_count > 0 || ($activeCategory && $activeCategory->id === $category->id))
                <a href="{{ route('blogs.index', ['category' => $category->slug]) }}"
                   class="tab-btn {{ ($activeCategory && $activeCategory->id === $category->id) ? 'active' : '' }}"
                   data-cat-slug="{{ $category->slug }}">
                  {{ $category->name }} ({{ $category->published_blogs_count }})
                </a>
              @endif
            @endforeach
          </div>
        </div>
      </div>
    </section>

    <!-- FEATURED + BLOGS GRID -->
    <section class="section blogs-section" id="blogs">
      <div class="container">
        <div id="featuredBlogContainer">
          @if($primaryFeatured && $blogs->currentPage() === 1)
            @include('frontend.blogs._featured', ['featuredBlog' => $primaryFeatured])
          @endif
        </div>

        @if(!$primaryFeatured && $blogs->isEmpty())
          <div class="blogs-empty-state" id="emptyBlogsState">
            <h3>No Blog Articles Available Yet</h3>
            <p>
              @if($activeCategory)
                There are currently no published articles in the <strong>{{ $activeCategory->name }}</strong> category. Explore all other topics below.
              @else
                Our editorial team is preparing fresh insights on SEO, web engineering, and digital growth. Please check back soon!
              @endif
            </p>
            @if($activeCategory)
              <a href="{{ route('blogs.index') }}" class="btn btn-primary">View All Articles &rarr;</a>
            @endif
          </div>
        @else
          <div class="blogs-grid" id="blogsPageGrid">
            @include('frontend.blogs._cards', ['blogs' => $blogs])
          </div>

          <div class="blogs-pagination-bar" id="blogsPaginationBar">
            @if($blogs->hasMorePages())
              <div class="blogs-load-wrap" id="dynamicLoadMoreWrap" style="margin-top:0;">
                <button type="button"
                        class="btn btn-primary"
                        id="ajaxLoadMoreBtn"
                        data-next-page="{{ $blogs->currentPage() + 1 }}"
                        data-category="{{ $activeCategory ? $activeCategory->slug : 'all' }}">
                  Load More Articles &rarr;
                </button>
              </div>
            @endif

            @if($blogs->lastPage() > 1)
              <nav class="blogs-page-links" aria-label="Blog Pagination">
                @if(!$blogs->onFirstPage())
                  <a href="{{ $blogs->previousPageUrl() }}" rel="prev">&larr; Prev</a>
                @endif

                @for($p = 1; $p <= $blogs->lastPage(); $p++)
                  @if($p === $blogs->currentPage())
                    <span class="active-page" aria-current="page">{{ $p }}</span>
                  @elseif($p === 1 || $p === $blogs->lastPage() || abs($p - $blogs->currentPage()) <= 2)
                    <a href="{{ $blogs->url($p) }}">{{ $p }}</a>
                  @elseif(abs($p - $blogs->currentPage()) === 3)
                    <span>&hellip;</span>
                  @endif
                @endfor

                @if($blogs->hasMorePages())
                  <a href="{{ $blogs->nextPageUrl() }}" rel="next">Next &rarr;</a>
                @endif
              </nav>
            @endif
          </div>
        @endif
      </div>
    </section>

@include('frontend.partials.footer')

  <script src="/script.js?v=20261208d"></script>
  <script>
    (() => {
      const grid = document.getElementById('blogsPageGrid');
      const featuredWrap = document.getElementById('featuredBlogContainer');
      const tabsWrap = document.getElementById('dynamicBlogCategoryTabs');

      function bindLoadMore() {
        const btn = document.getElementById('ajaxLoadMoreBtn');
        if (!btn || !grid) return;

        btn.addEventListener('click', async () => {
          const nextPage = btn.dataset.nextPage;
          const category = btn.dataset.category || 'all';
          const originalText = btn.innerHTML;
          btn.disabled = true;
          btn.innerHTML = 'Loading Articles...';

          try {
            const params = new URLSearchParams({ page: nextPage, ajax: '1' });
            if (category && category !== 'all') params.set('category', category);

            const res = await fetch(`/blogs.html?${params.toString()}`, {
              headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            if (!res.ok) throw new Error('Network error');
            const data = await res.json();

            if (data.cards_html) {
              grid.insertAdjacentHTML('beforeend', data.cards_html);
            }

            if (data.has_more) {
              btn.dataset.nextPage = data.next_page;
              btn.disabled = false;
              btn.innerHTML = originalText;
            } else {
              const wrap = document.getElementById('dynamicLoadMoreWrap');
              if (wrap) wrap.style.display = 'none';
            }
          } catch (e) {
            window.location.href = `/blogs.html?page=${nextPage}` + (category !== 'all' ? `&category=${category}` : '');
          }
        });
      }

      // Enhance category tabs for instant dynamic AJAX filtering while updating URL history cleanly
      if (tabsWrap) {
        tabsWrap.querySelectorAll('a[data-cat-slug]').forEach((tab) => {
          tab.addEventListener('click', async (e) => {
            if (e.metaKey || e.ctrlKey || e.shiftKey) return;
            e.preventDefault();
            const catSlug = tab.dataset.catSlug || 'all';
            tabsWrap.querySelectorAll('a.tab-btn').forEach((t) => t.classList.toggle('active', t === tab));

            const targetUrl = catSlug === 'all' ? '/blogs.html' : `/blogs.html?category=${encodeURIComponent(catSlug)}`;
            try {
              const res = await fetch(targetUrl + (catSlug === 'all' ? '?ajax=1' : '&ajax=1'), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
              });
              if (!res.ok) throw new Error('Fallback to navigation');
              const data = await res.json();

              window.history.pushState({}, '', targetUrl);

              if (featuredWrap) {
                featuredWrap.innerHTML = data.featured_html || '';
              }

              const sectionContainer = document.querySelector('#blogs .container');
              const existingEmpty = document.getElementById('emptyBlogsState');
              if (existingEmpty) existingEmpty.remove();

              if (!data.featured_html && !data.cards_html.trim()) {
                if (grid) grid.innerHTML = '';
                const pagBar = document.getElementById('blogsPaginationBar');
                if (pagBar) pagBar.innerHTML = '';
                sectionContainer.insertAdjacentHTML('beforeend', `
                  <div class="blogs-empty-state" id="emptyBlogsState">
                    <h3>No Blog Articles Available in This Category</h3>
                    <p>There are currently no published articles in this topic. Try viewing all articles.</p>
                    <a href="/blogs.html" class="btn btn-primary">View All Articles &rarr;</a>
                  </div>
                `);
              } else {
                if (grid) {
                  grid.innerHTML = data.cards_html || '';
                } else {
                  window.location.href = targetUrl;
                  return;
                }
                const pagBar = document.getElementById('blogsPaginationBar');
                if (pagBar) {
                  pagBar.innerHTML = data.has_more ? `
                    <div class="blogs-load-wrap" id="dynamicLoadMoreWrap" style="margin-top:0;">
                      <button type="button" class="btn btn-primary" id="ajaxLoadMoreBtn" data-next-page="${data.next_page}" data-category="${catSlug}">
                        Load More Articles &rarr;
                      </button>
                    </div>
                  ` : '';
                  bindLoadMore();
                }
              }
            } catch (err) {
              window.location.href = targetUrl;
            }
          });
        });
      }

      bindLoadMore();
    })();
  </script>
</body>
</html>
