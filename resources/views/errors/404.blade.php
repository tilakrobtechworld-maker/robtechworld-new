<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Page Not Found (404) | Rob Tech World</title>
  <meta name="robots" content="noindex, follow" />
  <link rel="icon" type="image/png" href="/images/favicon.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="/styles.css?v=20261208d" />
  <link rel="stylesheet" href="/css/blogs.css?v=20261208d" />
</head>
<body>
  @include('frontend.partials.header')

  <main>
    <section class="section" style="padding:80px 0 60px;background:#f8fafc;border-bottom:1px solid var(--border);">
      <div class="container" style="text-align:center;max-width:720px;">
        <span class="section-eyebrow">Error 404</span>
        <h1 class="page-hero-title" style="margin-bottom:16px;">Article or Page Not Found</h1>
        <p class="lead-text" style="margin-bottom:28px;color:#334155;">
          The page or blog post you are looking for may have been moved, unpublished, or deleted. Explore our latest digital growth insights below or return to the homepage.
        </p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
          <a href="/blogs.html" class="btn btn-primary">Explore All Blogs &rarr;</a>
          <a href="/index.html" class="btn btn-outline" style="color:var(--ink-strong);border-color:#cbd5e1;">Back to Homepage</a>
        </div>
      </div>
    </section>

    @php
      $suggested = $recentBlogs ?? \App\Models\Blog::with('category')->publiclyVisible()->orderByDesc('published_at')->limit(3)->get();
    @endphp
    @if($suggested->isNotEmpty())
    <section class="section blogs-section">
      <div class="container">
        <h2 class="section-title" style="margin-bottom:24px;text-align:center;">Latest Published Articles</h2>
        <div class="blogs-grid">
          @include('frontend.blogs._cards', ['blogs' => $suggested])
        </div>
      </div>
    </section>
    @endif

  @include('frontend.partials.footer')
  <script src="/script.js?v=20261208d"></script>
</body>
</html>
