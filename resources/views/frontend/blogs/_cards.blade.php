@foreach($blogs as $blog)
<article class="blog-card revealed" data-blog-cat="{{ $blog->category?->slug ?? 'seo' }}">
  <a href="{{ $blog->url }}" class="blog-thumb">
    <img src="{{ $blog->featured_image_url }}" alt="{{ $blog->image_alt ?: $blog->title }}" loading="lazy" decoding="async" />
  </a>
  <div class="blog-body">
    <div class="blog-meta">
      <span class="blog-cat {{ ($blog->category?->badge_color === 'red') ? 'cat-red' : 'cat-blue' }}">
        {{ $blog->category?->name ?? 'SEO' }}
      </span>
      <span class="blog-date">{{ ($blog->published_at ?? $blog->created_at)?->format('M j, Y') }}</span>
    </div>
    <h3>{{ $blog->title }}</h3>
    <p>{{ $blog->effective_excerpt }}</p>
    <a href="{{ $blog->url }}" class="blog-link">Read Article &rarr;</a>
  </div>
</article>
@endforeach
