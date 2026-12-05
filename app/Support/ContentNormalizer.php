<?php

namespace App\Support;

/**
 * Rewrites legacy relative URLs found in imported static blog HTML so they
 * keep working from the new /blogs/{slug} URLs:
 *   ../images/...            -> /images/...
 *   ../blogs.html            -> /blogs
 *   ../contact.html          -> /contact.html
 *   some-post.html           -> /blogs/some-post   (old posts in the same folder)
 * Absolute (http/https) and root-relative URLs are left untouched.
 */
class ContentNormalizer
{
    /** Static pages that live at the site root (public/*.html). */
    private const STATIC_PAGES = [
        'index', 'about', 'about-team', 'services', 'portfolio', 'contact',
        'faqs', 'blogs', 'case-studies', 'success-stories', 'seo-services',
    ];

    public static function normalize(string $html): string
    {
        // Images / assets referenced relative to the old blogs/ folder.
        $html = preg_replace('#(src|href)="\.\./(images|css)/#', '$1="/$2/', $html);

        // Links up one level: ../page.html
        $html = preg_replace_callback(
            '~href="\.\./([a-z0-9\-]+)\.html((?:#[a-z0-9\-]+)?)"~i',
            fn (array $m) => 'href="'.static::targetFor($m[1]).$m[2].'"',
            $html
        );

        // Same-folder links: post-slug.html (only bare filenames, no path).
        $html = preg_replace_callback(
            '~href="([a-z0-9\-]+)\.html((?:#[a-z0-9\-]+)?)"~i',
            fn (array $m) => 'href="'.static::targetFor($m[1]).$m[2].'"',
            $html
        );

        return $html;
    }

    private static function targetFor(string $name): string
    {
        if ($name === 'blogs') {
            return '/blogs';
        }
        if (in_array($name, self::STATIC_PAGES, true)) {
            return '/'.$name.'.html';
        }

        return '/blogs/'.$name;
    }
}
