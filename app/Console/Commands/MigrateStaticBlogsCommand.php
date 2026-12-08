<?php

namespace App\Console\Commands;

use App\Models\Blog;
use App\Models\Category;
use App\Models\Media;
use App\Models\Tag;
use App\Models\User;
use App\Services\HtmlSanitizer;
use Carbon\Carbon;
use DOMDocument;
use DOMXPath;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MigrateStaticBlogsCommand extends Command
{
    protected $signature = 'blogs:migrate-static {--path= : Directory containing static blog HTML files} {--force : Overwrite existing slugs if already imported}';

    protected $description = 'Safely migrate all existing static HTML blog articles into the Laravel database without losing URLs, images, or SEO metadata.';

    public function handle(): int
    {
        $sourceDir = $this->option('path') ?: storage_path('app/backups/static_blogs');

        if (! File::isDirectory($sourceDir)) {
            $this->error("Static blog directory not found: {$sourceDir}");
            return self::FAILURE;
        }

        $files = collect(File::files($sourceDir))
            ->filter(fn ($f) => strtolower($f->getExtension()) === 'html')
            ->sortBy(fn ($f) => $f->getFilename())
            ->values();

        if ($files->isEmpty()) {
            $this->warn("No .html files found in {$sourceDir}");
            return self::SUCCESS;
        }

        // Ensure core Rob Tech World categories exist matching blogs.html filter tabs
        $categoryMap = [
            'SEO' => Category::firstOrCreate(
                ['slug' => 'seo'],
                [
                    'name' => 'SEO',
                    'description' => 'Search Engine Optimization strategies, technical audits, backlink building, and AI search visibility guides.',
                    'seo_title' => 'SEO Strategies & Guides | Rob Tech World',
                    'meta_description' => 'Actionable SEO guides, backlink audit playbooks, local SEO tips, and Generative Engine Optimization insights.',
                    'badge_color' => 'blue',
                ]
            ),
            'Latest Updates' => Category::firstOrCreate(
                ['slug' => 'updates'],
                [
                    'name' => 'Latest Updates',
                    'description' => 'Google algorithm updates, Search Console features, WordPress releases, and industry news.',
                    'seo_title' => 'Latest Search & Digital Marketing Updates | Rob Tech World',
                    'meta_description' => 'Stay ahead with the latest Google Search updates, AI Overviews news, and digital marketing trends.',
                    'badge_color' => 'red',
                ]
            ),
            'Development' => Category::firstOrCreate(
                ['slug' => 'development'],
                [
                    'name' => 'Development',
                    'description' => 'Custom website design, Laravel & CRM engineering, Core Web Vitals, and e-commerce performance.',
                    'seo_title' => 'Web Design & Development Insights | Rob Tech World',
                    'meta_description' => 'Expert articles on custom website design, Core Web Vitals optimization, e-commerce, and scalable web development.',
                    'badge_color' => 'blue',
                ]
            ),
        ];

        $defaultAuthor = User::first();
        $featuredSlugInOriginalListing = '10-signs-your-website-needs-a-backlink-audit';

        // Parse original blogs.html to preserve exact excerpts if present
        $listingExcerpts = $this->extractListingExcerpts(storage_path('app/backups/original_pages/blogs.html'));

        $imported = 0;
        $skipped = 0;

        foreach ($files as $file) {
            $slug = preg_replace('/\.html$/i', '', $file->getFilename());

            $existing = Blog::where('slug', $slug)->first();
            if ($existing && ! $this->option('force')) {
                $skipped++;
                continue;
            }

            $rawHtml = File::get($file->getPathname());
            $parsed = $this->parseStaticBlogHtml($rawHtml, $slug);

            $catName = $parsed['category'] ?: 'SEO';
            if (! isset($categoryMap[$catName])) {
                $catSlug = Category::generateUniqueSlug($catName);
                $categoryMap[$catName] = Category::firstOrCreate(
                    ['slug' => $catSlug],
                    [
                        'name' => $catName,
                        'description' => "{$catName} insights and articles by Rob Tech World.",
                        'seo_title' => "{$catName} | Rob Tech World",
                        'meta_description' => "Read {$catName} articles and playbooks from Rob Tech World.",
                        'badge_color' => 'blue',
                    ]
                );
            }

            $category = $categoryMap[$catName];
            $cleanContent = HtmlSanitizer::clean($parsed['content']);
            $excerpt = $listingExcerpts[$slug] ?? $parsed['excerpt'];

            $blogData = [
                'title' => $parsed['title'],
                'slug' => $slug,
                'excerpt' => $excerpt,
                'content' => $cleanContent,
                'featured_image' => $parsed['featured_image'],
                'image_alt' => $parsed['image_alt'] ?: $parsed['title'],
                'author_id' => $defaultAuthor?->id,
                'author_name' => $parsed['author_name'] ?: 'Rob Tech World Team',
                'category_id' => $category->id,
                'meta_title' => $parsed['meta_title'],
                'meta_description' => $parsed['meta_description'],
                'focus_keyword' => $parsed['focus_keyword'],
                'canonical_url' => null,
                'robots_index' => true,
                'og_title' => $parsed['meta_title'],
                'og_description' => $parsed['meta_description'],
                'og_image' => $parsed['featured_image'],
                'twitter_title' => $parsed['meta_title'],
                'twitter_description' => $parsed['meta_description'],
                'twitter_image' => $parsed['featured_image'],
                'status' => 'published',
                'is_featured' => ($slug === $featuredSlugInOriginalListing),
                'published_at' => $parsed['published_at'],
                'reading_time' => Blog::calculateReadingTime($cleanContent),
            ];

            $blog = Blog::updateOrCreate(['slug' => $slug], $blogData);

            // Auto-assign relevant tags based on category & title keywords
            $tagIds = Tag::findOrCreateFromString($this->inferTags($parsed['title'], $catName));
            if (! empty($tagIds)) {
                $blog->tags()->syncWithoutDetaching($tagIds);
            }

            // Register existing static blog featured image in Media Library for convenient reuse
            if ($parsed['featured_image']) {
                $this->registerExistingImageInMedia($parsed['featured_image'], $parsed['image_alt'] ?: $parsed['title'], $defaultAuthor?->id);
            }

            $imported++;
        }

        // Also register any other existing images inside public/images/blog/
        $blogImgDir = public_path('images/blog');
        if (File::isDirectory($blogImgDir)) {
            foreach (File::files($blogImgDir) as $imgFile) {
                $ext = strtolower($imgFile->getExtension());
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $relPath = 'images/blog/' . $imgFile->getFilename();
                    $this->registerExistingImageInMedia(
                        $relPath,
                        Str::headline(pathinfo($imgFile->getFilename(), PATHINFO_FILENAME)),
                        $defaultAuthor?->id
                    );
                }
            }
        }

        $this->info("Static blog migration complete: {$imported} imported/updated, {$skipped} skipped.");

        return self::SUCCESS;
    }

    private function extractListingExcerpts(string $blogsHtmlPath): array
    {
        if (! File::exists($blogsHtmlPath)) {
            return [];
        }

        $excerpts = [];
        $dom = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . File::get($blogsHtmlPath));
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        foreach ($xpath->query('//article[contains(@class,"blog-card") or contains(@class,"featured-blog-card")]') as $card) {
            $link = $xpath->query('.//a[@href]', $card)->item(0);
            $p = $xpath->query('.//p', $card)->item(0);
            if ($link && $p) {
                $href = $link->attributes->getNamedItem('href')?->nodeValue ?? '';
                if (preg_match('#blogs/([^/]+)\.html$#i', $href, $m)) {
                    $excerpts[$m[1]] = trim(preg_replace('/\s+/', ' ', $p->textContent));
                }
            }
        }

        return $excerpts;
    }

    private function parseStaticBlogHtml(string $html, string $slug): array
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        $metaTitle = trim($xpath->query('//head/title')->item(0)?->textContent ?? '');
        $metaDescNode = $xpath->query('//head/meta[@name="description"]/@content')->item(0);
        $metaDesc = html_entity_decode(trim($metaDescNode?->nodeValue ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $metaDesc = str_replace(['[&hellip;]', '[…]'], '...', $metaDesc);

        $h1 = trim($xpath->query('//h1[contains(@class,"bp-title")]')->item(0)?->textContent ?? '');
        if (! $h1) {
            $h1 = preg_replace('/\s*\|\s*Rob Tech World.*$/i', '', $metaTitle) ?: Str::headline($slug);
        }

        $catText = trim($xpath->query('//*[contains(@class,"bp-meta-pill")]')->item(0)?->textContent ?? 'SEO');

        $dateStr = null;
        $authorName = 'Rob Tech World Team';
        $metaSpans = $xpath->query('//*[contains(@class,"bp-meta")]/span');
        if ($metaSpans->length >= 2) {
            $dateStr = trim($metaSpans->item(1)->textContent);
        }
        if ($metaSpans->length >= 3) {
            $rawAuthor = trim($metaSpans->item(2)->textContent);
            $authorName = preg_replace('/^By\s+/i', '', $rawAuthor) ?: 'Rob Tech World Team';
        }

        $publishedAt = now();
        if ($dateStr) {
            try {
                $publishedAt = Carbon::parse($dateStr)->setTime(9, 0, 0);
            } catch (\Throwable) {
                $publishedAt = now()->subDays(7);
            }
        }

        $imgNode = $xpath->query('//*[contains(@class,"bp-featured-img")]//img')->item(0);
        $featuredImg = null;
        $imgAlt = $h1;
        if ($imgNode) {
            $src = $imgNode->attributes->getNamedItem('src')?->nodeValue ?? '';
            $src = preg_replace('#^\.\./#', '', $src);
            $featuredImg = ltrim($src, '/');
            $altAttr = trim($imgNode->attributes->getNamedItem('alt')?->nodeValue ?? '');
            if ($altAttr !== '') {
                $imgAlt = $altAttr;
            }
        }

        $contentNode = $xpath->query('//*[contains(@class,"bp-content")]')->item(0);
        $innerHtml = '';
        $firstParagraph = '';
        if ($contentNode) {
            foreach ($contentNode->childNodes as $child) {
                $innerHtml .= $dom->saveHTML($child);
            }
            $firstP = $xpath->query('.//p', $contentNode)->item(0);
            if ($firstP) {
                $firstParagraph = Str::limit(trim(preg_replace('/\s+/', ' ', $firstP->textContent)), 155);
            }
        }

        if (! $metaDesc || mb_strlen($metaDesc) < 20) {
            $metaDesc = $firstParagraph ?: Str::limit(strip_tags($innerHtml), 155);
        }

        // Derive sensible focus keyword from slug/title
        $focusKeyword = Str::of($slug)->replace('-', ' ')->words(4, '')->title()->toString();

        return [
            'title' => $h1,
            'meta_title' => $metaTitle ?: ($h1 . ' | Rob Tech World'),
            'meta_description' => Str::limit($metaDesc, 160, ''),
            'focus_keyword' => $focusKeyword,
            'category' => $catText,
            'author_name' => $authorName,
            'published_at' => $publishedAt,
            'featured_image' => $featuredImg,
            'image_alt' => $imgAlt,
            'excerpt' => $firstParagraph,
            'content' => trim($innerHtml),
        ];
    }

    private function registerExistingImageInMedia(string $relPath, string $altText, ?int $userId): void
    {
        $cleanRel = ltrim($relPath, '/');
        if (Media::where('file_path', $cleanRel)->exists()) {
            return;
        }

        $fullPath = public_path($cleanRel);
        if (! File::exists($fullPath)) {
            return;
        }

        $width = null;
        $height = null;
        $mime = File::mimeType($fullPath) ?: 'image/jpeg';
        $dims = @getimagesize($fullPath);
        if (is_array($dims)) {
            $width = $dims[0] ?? null;
            $height = $dims[1] ?? null;
        }

        Media::create([
            'filename' => basename($cleanRel),
            'original_name' => basename($cleanRel),
            'file_path' => $cleanRel,
            'disk' => 'public_root',
            'mime_type' => $mime,
            'file_size' => File::size($fullPath) ?: 0,
            'width' => $width,
            'height' => $height,
            'alt_text' => $altText,
            'title' => $altText,
            'uploaded_by' => $userId,
        ]);
    }

    private function inferTags(string $title, string $category): string
    {
        $tags = [$category];
        $lower = strtolower($title);
        $keywordMap = [
            'seo' => 'SEO Strategy',
            'local seo' => 'Local SEO',
            'backlink' => 'Link Building',
            'google search console' => 'Google Search Console',
            'spam update' => 'Google Updates',
            'ai' => 'AI Search & GEO',
            'chatgpt' => 'AI Search & GEO',
            'geo' => 'Generative Engine Optimization',
            'wordpress' => 'WordPress',
            'website design' => 'Web Design',
            'core web vitals' => 'Core Web Vitals',
            'ecommerce' => 'E-Commerce',
            'e-commerce' => 'E-Commerce',
            'chandigarh' => 'Chandigarh',
            'zirakpur' => 'Zirakpur',
        ];

        foreach ($keywordMap as $needle => $tagLabel) {
            if (str_contains($lower, $needle)) {
                $tags[] = $tagLabel;
            }
        }

        return implode(', ', array_unique(array_slice($tags, 0, 5)));
    }
}
