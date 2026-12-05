<?php

namespace App\Support;

/**
 * Sanitizes blog HTML authored in the admin editor before it is stored.
 * Admins are trusted authors (like WordPress), but stored content must never
 * be able to inject scripts, event handlers or unsafe URLs into the public site.
 * YouTube/Vimeo embed iframes are the only iframes allowed through.
 */
class HtmlSanitizer
{
    private const REMOVED_TAGS = ['script', 'style', 'object', 'embed', 'form', 'input', 'button', 'link', 'meta', 'base', 'title', 'select', 'textarea'];

    public static function clean(?string $html): string
    {
        if (! $html || ! trim($html)) {
            return '';
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        // The xml PI forces UTF-8 handling; it is skipped again below.
        // NOTE: do NOT use LIBXML_HTML_NOIMPLIED here — without implied
        // html/body nodes there is no <body> to read the fragment back from.
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        static::cleanNode($dom);

        $body = $dom->getElementsByTagName('body')->item(0) ?? $dom->documentElement;
        $out = '';
        foreach ($body->childNodes as $child) {
            if ($child->nodeType === XML_PI_NODE || $child->nodeType === XML_COMMENT_NODE) {
                continue;
            }
            $out .= $dom->saveHTML($child);
        }

        return trim($out);
    }

    private static function cleanNode(\DOMNode $node): void
    {
        // Collect first: we mutate the tree while walking it.
        $elements = [];
        static::collect($node, $elements);

        foreach ($elements as $element) {
            $tag = strtolower($element->tagName);

            if (in_array($tag, self::REMOVED_TAGS, true)) {
                $element->parentNode?->removeChild($element);
                continue;
            }

            if ($tag === 'iframe') {
                $src = $element->getAttribute('src');
                $allowed = preg_match('#^https://(www\.)?(youtube\.com/embed/|youtube-nocookie\.com/embed/|player\.vimeo\.com/video/)#', $src) === 1;
                if (! $allowed) {
                    $element->parentNode?->removeChild($element);
                    continue;
                }
                // Keep only the attributes a legit embed needs.
                foreach (iterator_to_array($element->attributes) as $attr) {
                    if (! in_array(strtolower($attr->nodeName), ['src', 'width', 'height', 'title', 'allow', 'allowfullscreen', 'frameborder', 'loading', 'referrerpolicy'], true)) {
                        $element->removeAttribute($attr->nodeName);
                    }
                }
                continue;
            }

            foreach (iterator_to_array($element->attributes) as $attr) {
                $name = strtolower($attr->nodeName);
                $value = trim($attr->nodeValue);
                $remove = false;
                if (str_starts_with($name, 'on')) {
                    $remove = true;
                } elseif (in_array($name, ['href', 'src', 'action', 'xlink:href'], true)
                    && preg_match('/^(javascript|data\s*:\s*text\/html|vbscript)\s*:/i', $value)) {
                    $remove = true;
                } elseif ($name === 'style' && preg_match('/(expression\s*\(|javascript\s*:|url\s*\(\s*["\']?\s*data\s*:)/i', $value)) {
                    $remove = true;
                } elseif ($tag === 'a' && $name === 'href' && $value === '') {
                    $remove = true;
                }
                if ($remove) {
                    $element->removeAttribute($attr->nodeName);
                }
            }

            // External links opened in a new tab keep rel protection.
            if ($tag === 'a' && $element->getAttribute('target') === '_blank') {
                $element->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }

    private static function collect(\DOMNode $node, array &$elements): void
    {
        foreach ($node->childNodes ?? [] as $child) {
            if ($child instanceof \DOMElement) {
                $elements[] = $child;
            }
            static::collect($child, $elements);
        }
    }
}
