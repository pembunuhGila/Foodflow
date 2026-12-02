<?php

namespace Tests\Feature;

use Tests\TestCase;

class SeoOptimizationTest extends TestCase
{
    public function test_landing_page_includes_complete_seo_meta_open_graph_and_twitter_tags(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<meta name="description"', false);
        $response->assertSee('<meta name="keywords"', false);
        $response->assertSee('<meta name="robots" content="index, follow">', false);
        $response->assertSee('<link rel="canonical" href="'.url('/').'">', false);
        $response->assertSee('<meta property="og:type" content="website">', false);
        $response->assertSee('<meta property="og:locale" content="id_ID">', false);
        $response->assertSee('<meta property="og:image" content="'.asset('images/og-foodflow.png').'">', false);
        $response->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
        $response->assertSee('<link rel="icon" type="image/png" href="'.asset('images/Logo.png').'">', false);
        $response->assertSee('<link rel="manifest" href="'.asset('site.webmanifest').'">', false);
    }

    public function test_landing_page_outputs_valid_json_ld_structured_data(): void
    {
        $response = $this->get('/');
        $html = $response->getContent();

        $response->assertOk();
        $this->assertMatchesRegularExpression(
            '/<script type="application\/ld\+json">(.*?)<\/script>/s',
            $html
        );

        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);
        $decoded = json_decode($matches[1], true);

        $this->assertIsArray($decoded);
        $this->assertSame('https://schema.org', $decoded['@context'] ?? null);
        $this->assertCount(3, $decoded['@graph'] ?? []);

        $types = array_column($decoded['@graph'], '@type');
        $this->assertContains('WebSite', $types);
        $this->assertContains('SoftwareApplication', $types);
        $this->assertContains('FoodEstablishment', $types);
    }

    public function test_landing_page_uses_semantic_landmarks_and_has_no_dead_placeholder_links(): void
    {
        $response = $this->get('/');
        $html = (string) $response->getContent();

        $response->assertOk();
        $response->assertSee('<header>', false);
        $response->assertSee('<main id="konten-utama">', false);
        $response->assertSee('<h1', false);
        $response->assertSee('<footer', false);
        $response->assertDontSee('href="#"', false);
        $response->assertDontSee('text-white/40', false);
        $response->assertSee('width="240"', false);
        $response->assertSee('height="115"', false);
        $response->assertSee('loading="lazy"', false);

        preg_match('/<meta name="description" content="([^"]+)"/', $html, $descMatch);
        $this->assertNotEmpty($descMatch[1] ?? '');
        $this->assertLessThanOrEqual(160, mb_strlen($descMatch[1]));
    }

    public function test_login_page_blocks_search_engine_indexing_and_passes_accessibility_checks(): void
    {
        $response = $this->get('/login');
        $html = (string) $response->getContent();

        $response->assertOk();
        $response->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $response->assertDontSee('<h2', false);
        $response->assertSee('flex h-11 w-11 -translate-y-1/2', false);
        $response->assertSee('href="tel:+62341491234"', false);
        $this->assertStringContainsString('<h1', $html);
    }

    public function test_sitemap_xml_endpoint_returns_valid_xml_document(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));

        $xml = simplexml_load_string((string) $response->getContent());
        $this->assertNotFalse($xml);
        $this->assertSame(url('/'), (string) $xml->url[0]->loc);
        $this->assertSame('1.0', (string) $xml->url[0]->priority);
    }

    public function test_robots_txt_and_static_seo_assets_exist_and_are_configured(): void
    {
        $robotsPath = public_path('robots.txt');
        $manifestPath = public_path('site.webmanifest');
        $ogImagePath = public_path('images/og-foodflow.png');

        $this->assertFileExists($robotsPath);
        $this->assertFileExists($manifestPath);
        $this->assertFileExists($ogImagePath);
        $this->assertGreaterThan(0, filesize($ogImagePath));

        $robots = file_get_contents($robotsPath);
        $this->assertStringContainsString('Allow: /', (string) $robots);
        $this->assertStringContainsString('Disallow: /admin/', (string) $robots);
        $this->assertStringContainsString('Disallow: /dashboard', (string) $robots);
        $this->assertStringContainsString('Sitemap: https://foodflow-app.duckdns.org/sitemap.xml', (string) $robots);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertSame('FoodFlow', $manifest['short_name'] ?? null);
    }
}
