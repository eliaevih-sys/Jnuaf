<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::defaultView('vendor.pagination.admin');
        \Illuminate\Pagination\Paginator::defaultSimpleView('vendor.pagination.admin');

        // Les paramètres saisis dans Admin > Paramètres priment sur config/jnuaf.php et le .env.
        Setting::applyToConfig();

        // Nom d'expéditeur de tous les e-mails automatiques (la newsletter et les courriers fixent le leur).
        config(['mail.from.name' => config('jnuaf.sender_name', 'PHENIXIA de la JNUAF')]);

        // Lot 36 : toutes les adresses générées (pages, e-mails, redirections) utilisent l'adresse secrète de l'admin.
        $formatAdmin = function ($url) {
            $url->formatPathUsing(function ($path) {
                $secret = \App\Http\Middleware\AdminSecretPath::secret();

                return $secret === '' ? $path : preg_replace('#^/admin(?=/|$)#', '/'.$secret, (string) $path);
            });
        };
        // Sans forcer la création du générateur d'adresses (il a besoin de la requête) : appliqué dès qu'il existe.
        $this->app->resolved('url') ? $formatAdmin($this->app->make('url')) : $this->app->afterResolving('url', $formatAdmin);

        // Lot 34 : objet harmonisé « JNUAF · … » et version texte automatique pour chaque e-mail.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Mail\Events\MessageSending::class, [\App\Listeners\PolishOutgoingMail::class, 'handle']);

        // Limite les envois de formulaires publics (anti-spam) : 6 par minute et par IP.
        RateLimiter::for('public-forms', fn (Request $request) => Limit::perMinute(6)->by($request->ip()));


        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
