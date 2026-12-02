<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * Hasilkan XML Sitemap dinamis untuk halaman publik FoodFlow.
     */
    public function __invoke(): Response
    {
        $welcomePath = resource_path('views/welcome.blade.php');
        $lastModTimestamp = file_exists($welcomePath) ? filemtime($welcomePath) : time();
        $lastMod = Carbon::createFromTimestamp($lastModTimestamp)->toAtomString();

        $urls = [
            [
                'loc' => url('/'),
                'lastmod' => $lastMod,
                'changefreq' => 'weekly',
                'priority' => '1.0',
            ],
        ];

        $xmlLines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($urls as $entry) {
            $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xmlLines[] = '    <url>';
            $xmlLines[] = "        <loc>{$loc}</loc>";
            $xmlLines[] = "        <lastmod>{$entry['lastmod']}</lastmod>";
            $xmlLines[] = "        <changefreq>{$entry['changefreq']}</changefreq>";
            $xmlLines[] = "        <priority>{$entry['priority']}</priority>";
            $xmlLines[] = '    </url>';
        }

        $xmlLines[] = '</urlset>';

        return response(implode("\n", $xmlLines)."\n", 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
