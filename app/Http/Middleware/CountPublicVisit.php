<?php

namespace App\Http\Middleware;

use App\Support\SiteStats;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Compte chaque ouverture d'une page du site public (pas l'admin, ni les fichiers, ni les robots). */
class CountPublicVisit
{
    private const BOTS = '/bot|crawl|spider|slurp|preview|monitor|curl|wget|python|headless|lighthouse/i';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            $request->isMethod('GET')
            && ! $request->ajax()
            && $response->getStatusCode() === 200
            && $request->routeIs('v2.*', 'events.show', 'blog.*', 'cookies')
            && ! $request->routeIs('v2.team.photo', 'v2.team.account-photo', 'v2.components', 'v2.chat')
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && ! preg_match(self::BOTS, (string) $request->userAgent())
        ) {
            SiteStats::hit();
        }

        return $response;
    }
}
