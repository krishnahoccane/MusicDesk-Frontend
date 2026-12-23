<?php

namespace App\Http\Controllers;

use App\Models\KbArticle;
use App\Models\KbCategory;
use App\Models\Page;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** robots.txt and sitemap.xml, built from the live routes so they use the real domain. Host-aware: the
 *  support subdomain gets its own knowledge-base sitemap and robots. */
class SeoController extends Controller
{
    public function robots(Request $request): Response
    {
        if ($this->onSupportHost($request)) {
            $lines = [
                'User-agent: *',
                'Allow: /',
                'Disallow: /ticket/',   // signed guest ticket links
                '',
                'Sitemap: '.url('/sitemap.xml'),
            ];

            return $this->text(implode("\n", $lines)."\n");
        }

        $lines = [
            'User-agent: *',
            'Allow: /$',
            'Allow: /pricing',
            'Allow: /contact',
            'Allow: /legal/',
            'Allow: /trial/',
            // Keep private / transactional areas out of search results.
            'Disallow: /dashboard',
            'Disallow: /admin',
            'Disallow: /checkout',
            'Disallow: /orders',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /install',
            'Disallow: /api/',
            '',
            'Sitemap: '.url('/sitemap.xml'),
        ];

        return $this->text(implode("\n", $lines)."\n");
    }

    public function sitemap(Request $request): Response
    {
        $support = $this->onSupportHost($request);

        if ($support) {
            $urls = $this->kbUrls();
        } else {
            $urls = [
                ['loc' => url('/'), 'changefreq' => 'weekly', 'priority' => '1.0'],
                ['loc' => route('pricing'), 'changefreq' => 'weekly', 'priority' => '0.9'],
                ['loc' => route('contact'), 'changefreq' => 'monthly', 'priority' => '0.5'],
            ];
            foreach (Page::query()->where('published', true)->get() as $page) {
                $urls[] = ['loc' => route('legal', $page->slug), 'lastmod' => optional($page->updated_at)->toAtomString(), 'changefreq' => 'yearly', 'priority' => '0.3'];
            }
            foreach (Plan::query()->where('active', true)->where('trial_enabled', true)->where('trial_days', '>', 0)->get() as $plan) {
                $urls[] = ['loc' => route('trial', $plan->code), 'changefreq' => 'monthly', 'priority' => '0.6'];
            }
            // When the support site shares this host (local / path-based), include its KB here too.
            if (! config('support.domain')) {
                $urls = array_merge($urls, $this->kbUrls());
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.htmlspecialchars($u['loc'], ENT_XML1).'</loc>';
            if (! empty($u['lastmod'])) {
                $xml .= '<lastmod>'.$u['lastmod'].'</lastmod>';
            }
            $xml .= '<changefreq>'.$u['changefreq'].'</changefreq><priority>'.$u['priority'].'</priority></url>'."\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** Knowledge-base URLs: home, published categories and articles. */
    private function kbUrls(): array
    {
        $urls = [['loc' => route('support.home'), 'changefreq' => 'weekly', 'priority' => '0.9']];
        foreach (KbCategory::published()->with(['publishedArticles'])->get() as $category) {
            $urls[] = ['loc' => route('support.kb.category', $category), 'changefreq' => 'weekly', 'priority' => '0.6'];
            foreach ($category->publishedArticles as $article) {
                $urls[] = ['loc' => route('support.kb.article', [$category, $article]), 'lastmod' => optional($article->updated_at)->toAtomString(), 'changefreq' => 'monthly', 'priority' => '0.7'];
            }
        }

        return $urls;
    }

    private function onSupportHost(Request $request): bool
    {
        return config('support.domain') && $request->getHost() === config('support.domain');
    }

    private function text(string $body): Response
    {
        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
