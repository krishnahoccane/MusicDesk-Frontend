<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** SEO basics: titles, meta description, canonical, Open Graph, structured data, robots.txt, sitemap.xml. */
class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Http::preventStrayRequests();
        Http::fake(['ipapi.co/*' => Http::response(['error' => true], 429)]);
    }

    public function test_marketing_pages_have_unique_titles_descriptions_and_canonical(): void
    {
        $home = $this->get('/')->assertOk();
        $home->assertSee('<link rel="canonical" href="'.url('/').'">', false)
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta property="og:url" content="'.url('/').'">', false)
            ->assertSee('<meta name="twitter:card"', false)
            ->assertSee('white-label music distribution', false)
            ->assertDontSee('<meta name="robots"', false);   // indexable

        $pricing = $this->get('/pricing')->assertOk();
        $pricing->assertSee('<title>Pricing · MusicDesk</title>', false)
            ->assertSee('<link rel="canonical" href="'.route('pricing').'">', false)
            ->assertSee('license pricing for labels', false);

        // Each page's description differs from the homepage's.
        $this->assertNotSame($this->descriptionOf($home->getContent()), $this->descriptionOf($pricing->getContent()));
    }

    public function test_structured_data_is_present_and_valid_json(): void
    {
        $html = $this->get('/pricing')->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $this->assertGreaterThanOrEqual(3, count($m[1]), 'Organization graph + Product offers + Breadcrumb');

        $types = [];
        foreach ($m[1] as $block) {
            $data = json_decode($block, true);
            $this->assertNotNull($data, 'JSON-LD must be valid JSON');
            foreach ($data['@graph'] ?? [$data] as $node) {
                $types[] = $node['@type'] ?? null;
            }
        }
        foreach (['Organization', 'WebSite', 'SoftwareApplication', 'Product', 'BreadcrumbList'] as $type) {
            $this->assertContains($type, $types, "missing {$type} structured data");
        }
    }

    public function test_private_and_transactional_pages_are_noindexed(): void
    {
        foreach (['/login', '/register', '/checkout/business'] as $url) {
            $this->get($url)->assertOk()->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        }
        $customer = User::where('email', 'demo@lowtide.test')->firstOrFail();
        $this->actingAs($customer)->get(route('dashboard'))->assertOk()->assertSee('name="robots" content="noindex, nofollow"', false);
    }

    public function test_robots_txt_allows_public_blocks_private_and_links_the_sitemap(): void
    {
        $res = $this->get('/robots.txt')->assertOk();
        $res->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $body = $res->getContent();
        $this->assertStringContainsString('Disallow: /admin', $body);
        $this->assertStringContainsString('Disallow: /dashboard', $body);
        $this->assertStringContainsString('Sitemap: '.url('/sitemap.xml'), $body);
    }

    public function test_sitemap_lists_public_pages_only(): void
    {
        $res = $this->get('/sitemap.xml')->assertOk();
        $res->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = $res->getContent();
        $this->assertStringContainsString('<loc>'.url('/').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.route('pricing').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.route('legal', 'terms').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.route('trial', 'starter').'</loc>', $xml);   // starter has a trial in the seed
        $this->assertStringNotContainsString('/admin', $xml);
        $this->assertStringNotContainsString('/dashboard', $xml);

        $this->assertNotFalse(simplexml_load_string($xml), 'sitemap must be well-formed XML');
    }

    public function test_admin_can_set_meta_description_and_verification(): void
    {
        app(Settings::class)->set(['branding.meta_description' => 'Custom SEO description for the homepage.', 'branding.google_site_verification' => 'abc123verify']);
        $this->get('/')->assertOk()
            ->assertSee('<meta name="description" content="Custom SEO description for the homepage.">', false)
            ->assertSee('<meta name="google-site-verification" content="abc123verify">', false);
    }

    private function descriptionOf(string $html): string
    {
        preg_match('/<meta name="description" content="([^"]*)"/', $html, $m);

        return $m[1] ?? '';
    }
}
