<?php

namespace App\Http\Middleware;

use Illuminate\Routing\Middleware\ThrottleRequests;

/**
 * Lot 35 : limite de débit propre à CHAQUE route.
 * Par défaut, Laravel compte toutes les routes « throttle:N,M » d'un même utilisateur dans le même compteur :
 * l'actualisation automatique des Discussions (120/min) épuisait le quota des autres pages (réactions, code
 * d'authentification…) et provoquait des erreurs 429 « Trop de requêtes ».
 */
class ThrottlePerRoute extends ThrottleRequests
{
    protected function resolveRequestSignature($request)
    {
        $route = $request->route();
        $where = $route ? ($route->getName() ?: implode('|', $route->methods()).' '.$route->uri()) : '';

        return sha1(parent::resolveRequestSignature($request).'|'.$where);
    }
}
