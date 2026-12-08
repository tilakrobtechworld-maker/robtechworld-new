@if($featuredBlog)
<article class="featured-blog-card" data-reveal="up">
  <a href="{{ $featuredBlog->url }}" class="featured-blog-thumb">
    <img src="{{ $featuredBlog->featured_image_url }}" alt="{{ $featuredBlog->image_alt ?: $featuredBlog->title }}" loading="eager" decoding="async" />
  </a>
  <div class="featured-blog-body">
    <div class="blog-meta">
      <span class="blog-cat {{ ($featuredBlog->category?->badge_color === 'red') ? 'cat-red' : 'cat-blue' }}">
        @if($featuredBlog->is_featured)Featured &bull; @endif{{ $featuredBlog->category?->name ?? 'Insights' }}
      </span>
      <span class="blog-date">{{ ($featuredBlog->published_at ?? $featuredBlog->created_at)?->format('M j, Y') }}</span>
    </div>
    <h2>{{ $featuredBlog->title }}</h2>
    <p>{{ $featuredBlog->effective_excerpt }}</p>
    <div>
      <a href="{{ $featuredBlog->url }}" class="btn btn-primary">
        Read Full Article &rarr;
      </a>
    </div>
  </div>
</article>
@endif
