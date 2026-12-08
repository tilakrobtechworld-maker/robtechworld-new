{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc>{{ $host }}/blogs.html</loc>
    <lastmod>{{ ($blogs->first()?->updated_at ?? now())->toAtomString() }}</lastmod>
    <changefreq>daily</changefreq>
    <priority>0.9</priority>
  </url>
@foreach($blogs as $blog)
  <url>
    <loc>{{ $blog->canonical_url ?: ($host . '/blogs/' . $blog->slug) }}</loc>
    <lastmod>{{ ($blog->updated_at ?? $blog->published_at ?? now())->toAtomString() }}</lastmod>
    <changefreq>weekly</changefreq>
    <priority>{{ $blog->is_featured ? '0.9' : '0.8' }}</priority>
  </url>
@endforeach
</urlset>
