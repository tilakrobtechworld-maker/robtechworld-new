<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /** Dynamic XML sitemap: static pages + every published blog. */
    public function __invoke(): Response
    {
        $static = [
            ['/', '1.0'],
            ['/index.html', '0.8'],
            ['/about.html', '0.7'],
            ['/about-team.html', '0.6'],
            ['/services.html', '0.8'],
            ['/seo-services.html', '0.7'],
            ['/portfolio.html', '0.7'],
            ['/case-studies.html', '0.6'],
            ['/success-stories.html', '0.6'],
            ['/faqs.html', '0.6'],
            ['/contact.html', '0.7'],
            ['/blogs', '0.9'],
        ];

        $urls = [];
        foreach ($static as [$path, $priority]) {
            $urls[] = ['loc' => url($path), 'lastmod' => now()->toDateString(), 'priority' => $priority];
        }

        Blog::query()->visible()->orderBy('published_at')
            ->get(['slug', 'published_at', 'updated_at'])
            ->each(function (Blog $blog) use (&$urls) {
                $urls[] = [
                    'loc' => $blog->url(),
                    'lastmod' => ($blog->updated_at ?? $blog->published_at)?->toDateString(),
                    'priority' => '0.8',
                ];
            });

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $url) {
            $xml .= '  <url><loc>'.e($url['loc']).'</loc>';
            if ($url['lastmod']) {
                $xml .= '<lastmod>'.$url['lastmod'].'</lastmod>';
            }
            $xml .= '<priority>'.$url['priority'].'</priority></url>'."\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
