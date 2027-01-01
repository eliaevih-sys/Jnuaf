<?php



namespace App\Http\Middleware;



use App\Services\SensitiveActionService;

use Closure;

use Illuminate\Http\Request;

use Symfony\Component\HttpFoundation\Response;



class RequireSensitiveAction

{

    public function handle(Request $request, Closure $next, string $level = '1', string $key = 'action'): Response

    {

        $user = $request->user();

        abort_unless($user, 403);



        $svc = app(SensitiveActionService::class);

        $level = (int) $level;

        $fingerprint = $svc->fingerprint($request, $key);
        // Action rejouée après la page de code : « retour » doit ramener à la page d'origine.
        if (($return = $request->session()->pull('sensitive.return_to')) && str_contains((string) $request->headers->get('referer'), 'confirmation-sensible')) {
            $request->headers->set('referer', $return);
        }

        $label = $svc->label($key);

        $done = fn (string $title) => $svc->notify($user, $title, ['Action' => $label, 'Page' => '/'.$request->path()], $request);



        if ($level >= 2) {

            if ($user->isSuperAdmin()) {

                // Un code valide ouvre une courte fenêtre (2 min) pour enchaîner les actions critiques
                // (ex. valider une candidature puis créer le compte) sans ressaisir de code.
                if ($svc->takeFresh($request, $fingerprint) || (time() - (int) $request->session()->get('sensitive.critical_at', 0)) < 120) {

                    $done("Action critique ex\u{e9}cut\u{e9}e");



                    return $next($request);

                }

            } else {

                $ticket = $svc->approvedTicket($user, $fingerprint);

                if ($ticket) {

                    $ticket->forceFill(['status' => 'consumed', 'consumed_at' => now()])->save();

                    $done("Action critique ex\u{e9}cut\u{e9}e");



                    return $next($request);

                }

                if ($svc->pendingTicket($user, $fingerprint)) {

                    return redirect()->route('admin.sensitive.index')->with('status', "Demande d\u{e9}j\u{e0} envoy\u{e9}e : en attente de validation du Bureau de Pilotage.");

                }

            }

        } elseif ($svc->recentlyVerified($request)) {

            $done("Action sensible ex\u{e9}cut\u{e9}e");



            return $next($request);

        }



        $back = $request->isMethod('GET') ? null : url()->previous();

        if ($back !== null && ! str_starts_with($back, url('/'))) {

            $back = null;

        }



        $request->session()->put('sensitive.challenge', [

            'key' => $key,

            'label' => $label,

            'level' => $level,

            'fingerprint' => $fingerprint,

            'method' => $request->method(),

            'url' => $request->fullUrl(),

            'back' => $back,
            // Pour relancer l'action dès que le code est validé (sans la refaire à la main).
            'input' => self::replayable($request),

        ]);



        return redirect()->route('admin.sensitive.challenge');

    }


    /** Données du formulaire rejouables (null si un fichier est joint : il faudra relancer à la main). */
    private static function replayable(Request $request): ?array
    {
        if ($request->isMethod('GET') || count($request->allFiles()) > 0) {
            return null;
        }

        return $request->except(['_token']);
    }
}
