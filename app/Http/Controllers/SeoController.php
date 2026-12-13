<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Plan;
use Illuminate\Http\Response;

/** robots.txt and sitemap.xml, built from the live routes so they use the real domain. */
class SeoController extends Controller
{
    public function robots(): Response
    {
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

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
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
}
