<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lot 36 : l'admin répond sur une adresse secrète (JNUAF_ADMIN_PATH dans le .env, ex. « espace-k7m2 »).
 * Étape 1 (avant le routage) : « /espace-k7m2/… » est traité comme « /admin/… » à l'intérieur du site.
 * Les pages restent donc les mêmes ; seules les adresses visibles changent (voir AppServiceProvider).
 */
class AdminSecretPath
{
    public static function secret(): string
    {
        $s = trim((string) config('jnuaf.admin_path'), '/ ');

        return preg_match('/^[a-z0-9][a-z0-9\-]{5,60}$/i', $s) && strtolower($s) !== 'admin' ? $s : '';
    }

    public function handle(Request $request, Closure $next): Response
    {
        $secret = self::secret();
        if ($secret === '') {
            return $next($request);
        }
        $path = $request->getPathInfo();
        $prefix = '/'.$secret;
        if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
            $inner = '/admin'.substr($path, strlen($prefix));
            $query = (string) $request->server->get('QUERY_STRING');
            $request->server->set('REQUEST_URI', $request->getBaseUrl().$inner.($query !== '' ? '?'.$query : ''));
            $request->initialize(
                $request->query->all(), $request->request->all(), $request->attributes->all(),
                $request->cookies->all(), $request->files->all(), $request->server->all(), $request->getContent()
            );
            $request->attributes->set('admin_via_secret', true);
        }

        return $next($request);
    }
}
