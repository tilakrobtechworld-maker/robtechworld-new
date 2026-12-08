<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Str;

class HtmlSanitizer
{
    /**
     * Allowed HTML tags for rich blog content (WordPress / TinyMCE / Word / Google Docs paste).
     */
    private const ALLOWED_TAGS = [
        'h2', 'h3', 'h4', 'h5', 'h6',
        'p', 'br', 'hr', 'div', 'span',
        'strong', 'b', 'em', 'i', 'u', 's', 'del', 'mark', 'sub', 'sup', 'small',
        'ul', 'ol', 'li',
        'a',
        'img', 'figure', 'figcaption', 'picture', 'source',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'colgroup', 'col',
        'blockquote', 'cite',
        'pre', 'code',
        'iframe',
    ];

    /**
     * Allowed attributes per tag (plus global safe attributes).
     */
    private const GLOBAL_ATTRS = ['class', 'id', 'title', 'style', 'dir', 'lang'];

    private const TAG_ATTRS = [
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading', 'decoding', 'srcset', 'sizes'],
        'source' => ['srcset', 'sizes', 'type', 'media'],
        'td' => ['colspan', 'rowspan', 'scope'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'col' => ['span', 'width'],
        'colgroup' => ['span'],
        'ol' => ['start', 'type', 'reversed'],
        'iframe' => ['src', 'width', 'height', 'title', 'frameborder', 'allow', 'allowfullscreen', 'loading', 'referrerpolicy'],
    ];

    /**
     * Safe CSS properties allowed in inline styles (e.g., text alignment, table width).
     */
    private const SAFE_STYLE_PROPS = [
        'text-align', 'width', 'max-width', 'min-width', 'height',
        'margin', 'margin-left', 'margin-right', 'margin-top', 'margin-bottom',
        'padding', 'border', 'border-collapse', 'background-color', 'color',
        'font-weight', 'font-style', 'text-decoration', 'list-style-type', 'float',
    ];

    public static function clean(?string $html): string
    {
        if (! $html || trim($html) === '') {
            return '';
        }

        // Remove Word/Docs XML comments & dangerous tags early
        $html = preg_replace('/<!--[\s\S]*?-->/', '', $html) ?? $html;
        $html = preg_replace('/<\s*(script|style|object|embed|applet|form|input|button|textarea|select|meta|link|base)\b[^>]*>[\s\S]*?<\s*\/\s*\1\s*>/i', '', $html) ?? $html;
        $html = preg_replace('/<\s*(script|style|object|embed|applet|form|input|button|textarea|select|meta|link|base)\b[^>]*\/?>/i', '', $html) ?? $html;

        // Convert any accidental <h1> inside article body to <h2> to preserve proper H1->H2->H3 SEO heading hierarchy
        $html = preg_replace('/<h1(\b[^>]*)>/i', '<h2$1>', $html) ?? $html;
        $html = preg_replace('/<\/h1>/i', '</h2>', $html) ?? $html;

        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__rtw_root">' . $html . '</div></body></html>';

        libxml_use_internal_errors(true);
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $root = $dom->getElementById('__rtw_root');
        if (! $root) {
            return '';
        }

        self::sanitizeNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private static function sanitizeNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    // Unwrap benign formatting containers, or remove completely if dangerous
                    if (in_array($tag, ['font', 'center', 'section', 'article', 'header', 'footer', 'main', 'aside'], true)) {
                        self::sanitizeNode($child);
                        while ($child->firstChild) {
                            $node->insertBefore($child->firstChild, $child);
                        }
                    }
                    $node->removeChild($child);
                    continue;
                }

                if ($tag === 'iframe' && ! self::isAllowedIframe($child->getAttribute('src'))) {
                    $node->removeChild($child);
                    continue;
                }

                self::sanitizeAttributes($child, $tag);
                self::sanitizeNode($child);
            }
        }
    }

    private static function sanitizeAttributes(DOMElement $el, string $tag): void
    {
        $allowed = array_merge(self::GLOBAL_ATTRS, self::TAG_ATTRS[$tag] ?? []);
        $toRemove = [];

        foreach ($el->attributes as $attr) {
            $name = strtolower($attr->name);
            $val = trim($attr->value);

            if (str_starts_with($name, 'on') || ! in_array($name, $allowed, true)) {
                $toRemove[] = $attr->name;
                continue;
            }

            if (in_array($name, ['href', 'src'], true)) {
                if (! self::isSafeUrl($val)) {
                    $toRemove[] = $attr->name;
                    continue;
                }
            }

            if ($name === 'style') {
                $cleanStyle = self::sanitizeStyle($val);
                if ($cleanStyle === '') {
                    $toRemove[] = $attr->name;
                } else {
                    $el->setAttribute('style', $cleanStyle);
                }
            }
        }

        foreach ($toRemove as $attrName) {
            $el->removeAttribute($attrName);
        }

        // Enforce lazy-loading and responsive decoding on blog content images
        if ($tag === 'img') {
            if (! $el->getAttribute('loading')) {
                $el->setAttribute('loading', 'lazy');
            }
            if (! $el->getAttribute('decoding')) {
                $el->setAttribute('decoding', 'async');
            }
            // Normalize legacy relative paths (../images/ -> /images/) so images work at any URL depth
            $src = $el->getAttribute('src');
            if (str_starts_with($src, '../images/')) {
                $el->setAttribute('src', '/' . substr($src, 3));
            } elseif (str_starts_with($src, 'images/')) {
                $el->setAttribute('src', '/' . $src);
            }
        }

        // Normalize legacy relative links inside migrated static blogs & secure external target=_blank links
        if ($tag === 'a') {
            $href = $el->getAttribute('href');
            if ($href !== '') {
                $href = self::normalizeInternalHref($href);
                $el->setAttribute('href', $href);
            }
            if (strtolower($el->getAttribute('target')) === '_blank') {
                $el->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }

    private static function normalizeInternalHref(string $href): string
    {
        if (Str::startsWith($href, ['http://', 'https://', 'mailto:', 'tel:', '#', '/'])) {
            return $href;
        }
        if (str_starts_with($href, '../')) {
            return '/' . substr($href, 3);
        }
        // Sibling blog link like "ai-powered-tools-website-ranking.html"
        if (preg_match('/^[a-z0-9\-]+\.html$/i', $href)) {
            return '/blogs/' . preg_replace('/\.html$/i', '', $href);
        }

        return '/' . ltrim($href, '/');
    }

    private static function isSafeUrl(string $url): bool
    {
        $decoded = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = strtolower(preg_replace('/[\s\x00-\x1f]+/', '', $decoded) ?? '');

        if (str_starts_with($normalized, 'javascript:')
            || str_starts_with($normalized, 'vbscript:')
            || str_starts_with($normalized, 'data:')) {
            return false;
        }

        return true;
    }

    private static function isAllowedIframe(string $src): bool
    {
        if (! $src) {
            return false;
        }
        $parsed = parse_url($src);
        $host = strtolower($parsed['host'] ?? '');

        $allowedHosts = [
            'www.youtube.com',
            'youtube.com',
            'www.youtube-nocookie.com',
            'youtube-nocookie.com',
            'player.vimeo.com',
        ];

        return in_array($host, $allowedHosts, true);
    }

    private static function sanitizeStyle(string $style): string
    {
        if (stripos($style, 'expression') !== false || stripos($style, 'url(') !== false || stripos($style, 'javascript') !== false) {
            return '';
        }

        $kept = [];
        foreach (explode(';', $style) as $decl) {
            $parts = explode(':', $decl, 2);
            if (count($parts) !== 2) {
                continue;
            }
            $prop = strtolower(trim($parts[0]));
            $val = trim($parts[1]);
            if (in_array($prop, self::SAFE_STYLE_PROPS, true) && $val !== '') {
                $kept[] = "{$prop}: {$val}";
            }
        }

        return implode('; ', $kept);
    }
}
