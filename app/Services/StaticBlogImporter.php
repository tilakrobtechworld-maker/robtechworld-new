<?php

namespace App\Services;

use App\Models\Blog;
use App\Models\Category;
use App\Models\Media;
use App\Models\User;
use App\Support\ContentNormalizer;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Imports the original static blog pages (legacy-static-backup/blogs/*.html,
 * preserved untouched from the pre-Laravel site) into the blogs table.
 * Idempotent: running it again updates posts by slug instead of duplicating.
 */
class StaticBlogImporter
{
    public function legacyDir(): string
    {
        $backup = base_path('legacy-static-backup/blogs');
        if (is_dir($backup)) {
            return $backup;
        }

        return base_path('blogs'); // original location, if ever restored
    }

    public function listingFile(): ?string
    {
        $backup = base_path('legacy-static-backup/blogs.html');
        if (is_file($backup)) {
            return $backup;
        }
        $original = base_path('blogs.html');

        return is_file($original) ? $original : null;
    }

    /**
     * @return array{imported:int, skipped:int, featured:?string}
     */
    public function import(): array
    {
        $dir = $this->legacyDir();
        $files = glob($dir.'/*.html') ?: [];
        sort($files);

        $listing = $this->listingCards();
        $admin = User::query()->first();
        $imported = 0;
        $skipped = 0;
        $featuredSlug = null;

        foreach ($files as $file) {
            $slug = basename($file, '.html');
            $data = $this->parsePost($file, $listing[$slug] ?? []);
            if (! $data) {
                $skipped++;
                continue;
            }

            $isFeatured = ! empty($listing[$slug]['featured']);
            if ($isFeatured) {
                $featuredSlug = $slug;
            }

            $blog = Blog::withTrashed()->updateOrCreate(
                ['slug' => $slug],
                array_merge($data, [
                    'user_id' => $admin?->id,
                    'status' => 'published',
                    'is_featured' => $isFeatured,
                ])
            );
            // updateOrCreate may have hit a soft-deleted row — bring it back.
            if ($blog->trashed()) {
                $blog->restore();
            }

            $this->ensureFeaturedMedia($blog);
            $imported++;
        }

        return ['imported' => $imported, 'skipped' => $skipped, 'featured' => $featuredSlug];
    }

    /**
     * Cards shown on the old blogs.html listing, keyed by slug.
     * Used for the featured flag and as a date/category fallback.
     */
    private function listingCards(): array
    {
        $file = $this->listingFile();
        if (! $file) {
            return [];
        }
        $html = file_get_contents($file);
        $cards = [];

        if (preg_match_all('#<article class="featured-blog-card".*?</article>#s', $html, $m)) {
            foreach ($m[0] as $card) {
                if (preg_match('#href="blogs/([a-z0-9\-]+)\.html"#', $card, $s)) {
                    $cards[$s[1]] = [
                        'featured' => true,
                        'date' => $this->matchText($card, '#<span class="blog-date">([^<]+)</span>#'),
                        'category' => $this->matchText($card, '#<span class="blog-cat[^"]*">([^<]+)</span>#'),
                    ];
                }
            }
        }
        if (preg_match_all('#<article class="blog-card" data-blog-cat="([^"]+)".*?</article>#s', $html, $m, PREG_SET_ORDER)) {
            foreach ($m as $match) {
                $card = $match[0];
                if (preg_match('#href="blogs/([a-z0-9\-]+)\.html"#', $card, $s)) {
                    $cards[$s[1]] = [
                        'featured' => false,
                        'date' => $this->matchText($card, '#<span class="blog-date">([^<]+)</span>#'),
                        'category' => $match[1],
                    ];
                }
            }
        }

        return $cards;
    }

    private function parsePost(string $file, array $listing): ?array
    {
        $html = file_get_contents($file);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($dom);

        $title = trim($this->xpathText($xpath, '//h1[contains(@class,"bp-title")]'));
        if ($title === '') {
            return null;
        }

        $metaDescription = trim($this->xpathAttr($xpath, '//meta[@name="description"]/@content'));
        $docTitle = trim($this->xpathText($xpath, '//title'));
        $metaTitle = trim(preg_replace('/\s*\|\s*Rob Tech World\s*$/', '', $docTitle));

        // Category: the pill on the post itself ("SEO", "Latest Updates", ...).
        $categoryName = trim($this->xpathText($xpath, '//*[contains(@class,"bp-meta-pill")]'));
        $category = $this->resolveCategory($categoryName, $listing['category'] ?? null);

        // Date + author from .bp-meta
        $dateText = $listing['date'] ?? null;
        $author = 'Rob Tech World Team';
        foreach ($xpath->query('//*[contains(@class,"bp-meta")]//span') as $span) {
            $text = trim($span->textContent);
            if (preg_match('/^[A-Z][a-z]{2,8}\s+\d{1,2},\s*\d{4}$/', $text)) {
                $dateText = $text;
            }
            if (str_starts_with($text, 'By ')) {
                $author = trim(substr($text, 3)) ?: $author;
            }
        }
        $publishedAt = $dateText ? Carbon::createFromFormat('M j, Y', trim($dateText)) : null;
        if ($publishedAt === false || $publishedAt === null) {
            try {
                $publishedAt = $dateText ? Carbon::parse($dateText) : now();
            } catch (\Throwable) {
                $publishedAt = now();
            }
        }
        $publishedAt = $publishedAt->startOfDay();

        // Featured image
        $featuredImage = null;
        $featuredAlt = $title;
        $img = $xpath->query('//div[contains(@class,"bp-featured-img")]//img')->item(0);
        if ($img instanceof \DOMElement) {
            $featuredImage = $this->normalizePath($img->getAttribute('src'));
            $featuredAlt = trim($img->getAttribute('alt')) ?: $title;
        }

        // Body content: inner HTML of .bp-content
        $content = '';
        $contentNode = $xpath->query('//div[contains(@class,"bp-content")]')->item(0);
        if ($contentNode) {
            foreach ($contentNode->childNodes as $child) {
                $content .= $dom->saveHTML($child);
            }
        }
        $content = ContentNormalizer::normalize(trim($content));

        // Excerpt: first paragraph text, cleaned up.
        $excerpt = '';
        $firstP = $xpath->query('//div[contains(@class,"bp-content")]//p')->item(0);
        if ($firstP) {
            $excerpt = Str::limit(trim(preg_replace('/\s+/', ' ', $firstP->textContent)), 220, '');
        }
        if ($excerpt === '') {
            $excerpt = Str::limit($metaDescription, 220, '');
        }

        return [
            'title' => $title,
            'excerpt' => $excerpt,
            'content' => $content,
            'featured_image' => $featuredImage,
            'featured_image_alt' => $featuredAlt,
            'author_name' => $author,
            'category_id' => $category?->id,
            'published_at' => $publishedAt,
            'focus_keyword' => null,
            'meta_title' => $metaTitle !== '' ? $metaTitle : null,
            'meta_description' => $metaDescription !== '' ? $metaDescription : null,
            'canonical_url' => null,
            'robots' => 'index,follow',
            'og_title' => $title,
            'og_description' => $metaDescription !== '' ? $metaDescription : null,
            'og_image' => $featuredImage,
            'twitter_title' => $title,
            'twitter_description' => $metaDescription !== '' ? $metaDescription : null,
            'twitter_image' => $featuredImage,
        ];
    }

    private function resolveCategory(string $name, ?string $listingCategory): ?Category
    {
        // Listing fallback uses the old data-blog-filter slug (seo/updates/development).
        $slugByName = ['seo' => 'seo', 'latest updates' => 'updates', 'development' => 'development'];
        $slug = $slugByName[strtolower($name)] ?? ($listingCategory && ! str_contains($listingCategory, ' ')
            ? $listingCategory
            : Str::slug($name));
        if ($slug === '') {
            $slug = 'seo';
            $name = 'SEO';
        }
        $display = $name !== '' ? $name : Str::title(str_replace('-', ' ', $slug));
        if ($slug === 'updates') {
            $display = 'Latest Updates';
        } elseif ($slug === 'seo') {
            $display = 'SEO';
        } elseif ($slug === 'development') {
            $display = 'Development';
        }

        return Category::firstOrCreate(['slug' => $slug], ['name' => $display]);
    }

    private function ensureFeaturedMedia(Blog $blog): void
    {
        $path = $blog->featured_image;
        if (! $path || ! str_starts_with($path, '/images/')) {
            return;
        }
        $relative = ltrim($path, '/');
        if (! is_file(public_path($relative))) {
            return;
        }
        Media::firstOrCreate(
            ['disk' => 'site', 'file_path' => $relative],
            [
                'user_id' => $blog->user_id,
                'file_name' => basename($relative),
                'mime' => mime_content_type(public_path($relative)) ?: null,
                'size' => filesize(public_path($relative)) ?: null,
                'alt_text' => $blog->featured_image_alt,
            ]
        );
    }

    private function normalizePath(string $src): ?string
    {
        $src = trim($src);
        if ($src === '') {
            return null;
        }
        if (str_starts_with($src, '../')) {
            return '/'.substr($src, 3);
        }

        return str_starts_with($src, '/') || str_starts_with($src, 'http') ? $src : '/'.$src;
    }

    private function matchText(string $html, string $pattern): ?string
    {
        return preg_match($pattern, $html, $m) ? trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8')) : null;
    }

    private function xpathText(\DOMXPath $xpath, string $query): string
    {
        $node = $xpath->query($query)->item(0);

        return $node ? trim(preg_replace('/\s+/', ' ', $node->textContent)) : '';
    }

    private function xpathAttr(\DOMXPath $xpath, string $query): string
    {
        $node = $xpath->query($query)->item(0);

        return $node ? trim($node->nodeValue) : '';
    }
}
