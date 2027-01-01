<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/** Plan du site pour les moteurs de recherche (lot 32) : pages publiées, articles, événements publics. */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = Cache::remember('seo_sitemap', 3600, function () {
            $status = [];
            try {
                $status = DB::table('public_pages')->pluck('status', 'page_key')->all();
            } catch (\Throwable) {
            }
            $pages = [
                ['home', null, '1.0', 'weekly'], ['v2.register', 'register', '0.9', 'weekly'], ['v2.editions', 'editions', '0.8', 'monthly'],
                ['v2.programmes', 'programmes', '0.7', 'monthly'], ['v2.speakers', 'speakers', '0.7', 'weekly'], ['v2.partners', 'partners', '0.8', 'monthly'],
                ['v2.committee', 'committee', '0.7', 'monthly'], ['v2.team', 'team', '0.6', 'monthly'], ['v2.about', 'about', '0.7', 'monthly'],
                ['v2.faq', 'faq', '0.6', 'monthly'],
                ['v2.agenda', 'agenda', '0.8', 'weekly'], ['v2.resources', 'resources', '0.6', 'weekly'], ['v2.stories', 'stories', '0.5', 'monthly'],
                ['v2.press', 'press', '0.4', 'monthly'], ['v2.mentors', 'mentors', '0.5', 'monthly'], ['v2.campus', 'campus', '0.6', 'monthly'],
                ['v2.route', 'route', '0.5', 'monthly'], ['v2.impact', 'impact', '0.6', 'monthly'], ['v2.en', 'en', '0.5', 'monthly'], ['blog.index', null, '0.8', 'weekly'], ['v2.cvbox', null, '0.5', 'monthly'], ['v2.legal', 'legal', '0.2', 'yearly'],
            ];
            $urls = [];
            foreach ($pages as [$route, $key, $prio, $freq]) {
                if (Route::has($route) && (! $key || ($status[$key] ?? 'published') === 'published')) {
                    $urls[] = ['loc' => route($route), 'prio' => $prio, 'freq' => $freq, 'mod' => null];
                }
            }
            try {
                foreach (DB::table('posts')->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())->orderByDesc('published_at')->get(['slug', 'updated_at']) as $p) {
                    $urls[] = ['loc' => route('blog.show', $p->slug), 'prio' => '0.6', 'freq' => 'monthly', 'mod' => $p->updated_at];
                }
                foreach (DB::table('events')->where('is_published', 1)->get(['slug', 'updated_at']) as $e) {
                    $urls[] = ['loc' => route('events.show', $e->slug), 'prio' => '0.6', 'freq' => 'weekly', 'mod' => $e->updated_at];
                }
            } catch (\Throwable) {
            }
            $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
            foreach ($urls as $u) {
                $out .= '  <url><loc>'.e($u['loc']).'</loc>'.($u['mod'] ? '<lastmod>'.\Illuminate\Support\Carbon::parse($u['mod'])->toDateString().'</lastmod>' : '')
                    .'<changefreq>'.$u['freq'].'</changefreq><priority>'.$u['prio'].'</priority></url>'."\n";
            }

            return $out.'</urlset>'."\n";
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
