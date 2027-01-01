<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lot 36 : étape 2 (après la session). Accès DIRECT à l'ancienne adresse « /admin/… » quand une adresse secrète est active :
 * - personne connectée : la page s'ouvre normalement (anciens liens, scripts) ;
 * - lien personnel à usage unique (réinitialisation, invitation, changement d'e-mail) : il fonctionne jusqu'à son expiration ;
 * - appareil déjà connecté au moins une fois (cookie signé) : redirection vers la même page à l'adresse secrète ;
 * - tous les autres (robots, inconnus) : « page introuvable », rien ne révèle l'existence de l'admin.
 */
class GuardLegacyAdminPath
{
    public const COOKIE = 'jnuaf_admdev';

    public function handle(Request $request, Closure $next): Response
    {
        $secret = AdminSecretPath::secret();
        $path = $request->getPathInfo();
        $isAdmin = $path === '/admin' || str_starts_with($path, '/admin/');
        if ($secret === '' || ! $isAdmin) {
            return $next($request);
        }
        $response = null;
        if ($request->attributes->get('admin_via_secret') || $request->user()) {
            $response = $next($request);
        } elseif (preg_match('#^/admin/(reinitialiser(/|$)|invitation(/|$)|email/(confirmer|decision)/)#', $path)) {
            $response = $next($request);
        } elseif ($request->cookie(self::COOKIE) && $request->isMethod('GET')) {
            $qs = $request->getQueryString();

            return redirect($request->getBaseUrl().'/'.$secret.substr($path, strlen('/admin')).($qs ? '?'.$qs : ''), 302);
        } else {
            abort(404);
        }
        // Appareil connecté : il pourra suivre les anciens liens des e-mails même après déconnexion.
        if ($request->user()) {
            Cookie::queue(Cookie::make(self::COOKIE, '1', 60 * 24 * 365, null, null, null, true, false, 'Lax'));
        }

        return $response;
    }
}
