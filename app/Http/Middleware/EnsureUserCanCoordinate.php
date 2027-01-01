<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réservé aux comptes de coordination (coordinator) et au Bureau de Pilotage (admin).
 * Un membre du comité n'a accès qu'au pointage, aux discussions et à son profil.
 */
class EnsureUserCanCoordinate
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->canCoordinate(), 403, 'Cette page est réservée aux coordinations.');

        return $next($request);
    }
}
