<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SensitiveActionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

/**
 * Validation des actions sensibles dans une fenêtre, sans quitter la page.
 * Le navigateur demande d'abord si l'envoi du formulaire exige un code (precheck), affiche la fenêtre,
 * envoie le code (confirm), puis soumet le formulaire normalement : le middleware « sensitive » reste
 * l'unique contrôle côté serveur, cette fenêtre ne fait que préparer sa validation.
 */
class SensitiveModalController extends Controller
{
    /** @return array{0: Route, 1: Request, 2: int, 3: string}|null */
    private function target(Request $request): ?array
    {
        $data = $request->validate(['url' => ['required', 'string', 'max:2000'], 'method' => ['required', 'string', 'in:POST,PUT,PATCH,DELETE']]);
        if (! str_starts_with($data['url'], url('/'))) {
            return null;
        }
        $input = (array) $request->input('fields', []);
        $method = strtoupper((string) ($input['_method'] ?? $data['method']));
        // Lot 37 : adresse interne de l'action. Le site est servi sous /me/public et l'admin sous une adresse secrète :
        // sans cette conversion, aucune route n'était reconnue et la fenêtre ne s'ouvrait jamais (page séparée à la place).
        $path = (string) parse_url((string) $data['url'], PHP_URL_PATH);
        $base = $request->getBaseUrl();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $secret = \App\Http\Middleware\AdminSecretPath::secret();
        if ($secret !== '' && ($path === '/'.$secret || str_starts_with($path, '/'.$secret.'/'))) {
            $path = '/admin'.substr($path, strlen('/'.$secret));
        }
        $sub = Request::create($path ?: '/', $method, $input);
        try {
            $route = app('router')->getRoutes()->match($sub);
        } catch (\Throwable) {
            return null;
        }
        $sub->setRouteResolver(fn () => $route);
        $sub->setUserResolver(fn () => $request->user());
        $sub->setLaravelSession($request->session());
        foreach ($route->gatherMiddleware() as $mw) {
            if (is_string($mw) && str_starts_with($mw, 'sensitive:')) {
                [$level, $key] = array_pad(explode(',', substr($mw, 10)), 2, 'action');

                return [$route, $sub, (int) $level, $key];
            }
        }

        return null;
    }

    public function precheck(Request $request, SensitiveActionService $svc): JsonResponse
    {
        $t = $this->target($request);
        if (! $t) {
            return response()->json(['need' => false]);
        }
        [, $sub, $level, $key] = $t;
        $user = $request->user();
        if ($level >= 2 && ! $user->isSuperAdmin()) {
            return response()->json(['need' => false]); // demande d'approbation : le parcours habituel s'applique
        }
        if ($level >= 2 && (time() - (int) $request->session()->get('sensitive.critical_at', 0)) < 120) {
            return response()->json(['need' => false]); // code saisi il y a moins de 2 minutes
        }
        if ($level < 2 && $svc->recentlyVerified($request)) {
            return response()->json(['need' => false]);
        }

        return response()->json(['need' => true, 'label' => $svc->label($key), 'critical' => $level >= 2]);
    }

    public function confirm(Request $request, SensitiveActionService $svc): JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:12', 'regex:/^\s*\d{6,8}\s*$/']], ['code.regex' => 'Le code comporte 6 chiffres.']);
        $t = $this->target($request);
        if (! $t) {
            return response()->json(['ok' => true]);
        }
        [, $sub, $level, $key] = $t;
        $user = $request->user();

        $result = $svc->checkCode($request, $user, (string) $request->input('code'));
        if ($result !== 'ok') {
            return response()->json(['ok' => false, 'message' => match ($result) {
                'no_totp' => 'Activez d’abord votre application d’authentification dans votre profil.',
                'locked' => 'Trop de tentatives : réessayez dans 15 minutes.',
                default => 'Code incorrect. Attendez le code suivant puis réessayez.',
            }], 422);
        }

        if ($level >= 2) {
            $request->session()->put('sensitive.fresh.'.$svc->fingerprint($sub, $key), time());
            $request->session()->put('sensitive.critical_at', time());
        } else {
            $request->session()->put('sensitive.verified_at', time());
        }

        return response()->json(['ok' => true]);
    }
}
