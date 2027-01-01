<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * Parcourt les pages publiques du site (depuis l'accueil) et signale :
 *  - les liens cassés (erreur 404, 500…) ;
 *  - les liens publics qui mènent vers l'administration ou la connexion admin ;
 *  - les liens vers des pages obsolètes ou réservées.
 * Lecture seule. --mail envoie le rapport au Gmail central (s'il y a un problème).
 */
class CheckLinks extends Command
{
    protected $signature = 'jnuaf:check-links {--max=150 : Nombre maximal de pages parcourues} {--mail : Envoyer le rapport par e-mail en cas de problème}';

    protected $description = 'Vérifie les liens des pages publiques (liens cassés, liens vers l admin ou des pages obsolètes)';

    /** Chemins qu'aucune page publique ne doit proposer. */
    public const FORBIDDEN = ['admin', 'nouvel-accueil', 'ancien-accueil', 'composants', 'old_dashboard', '_deploy', 'storage/'];

    public function handle(): int
    {
        $base = rtrim(url('/'), '/');
        $queue = ['/'];
        $seen = [];
        $issues = [];
        $pages = 0;

        while ($queue && $pages < (int) $this->option('max')) {
            $path = array_shift($queue);
            if (isset($seen[$path])) {
                continue;
            }
            $seen[$path] = true;
            [$status, $html, $location] = $this->fetch($base.$path);
            $pages++;

            if ($status >= 400) {
                $issues[] = ['page' => $path, 'lien' => $path, 'probleme' => 'Erreur '.$status];
                continue;
            }
            if ($status >= 300 && $location && $this->forbidden($location, $base)) {
                $issues[] = ['page' => $path, 'lien' => $location, 'probleme' => 'Redirige vers une page réservée'];
                continue;
            }
            if ($status !== 200 || ! $html) {
                continue;
            }

            preg_match_all('/<a\s[^>]*href="([^"#]+)/i', $html, $m);
            foreach (array_unique($m[1]) as $href) {
                $href = html_entity_decode($href);
                if (preg_match('#^(mailto:|tel:|javascript:|https?://(?!'.preg_quote(parse_url($base, PHP_URL_HOST), '#').'))#i', $href)) {
                    continue;
                }
                $rel = str_starts_with($href, $base) ? substr($href, strlen($base)) : (str_starts_with($href, '/') ? $href : null);
                // Lien écrit « /me/public/... » : on retire le sous-dossier, sinon on testerait /me/public/me/public/...
                $prefix = rtrim((string) parse_url($base, PHP_URL_PATH), '/');
                if ($rel !== null && $prefix !== '' && str_starts_with($rel, $prefix.'/')) {
                    $rel = substr($rel, strlen($prefix));
                }
                if ($rel === null || $rel === '') {
                    continue;
                }
                $rel = strtok($rel, '?') ?: '/';
                if ($this->forbidden($rel, '')) {
                    $issues[] = ['page' => $path, 'lien' => $rel, 'probleme' => 'Lien public vers une page réservée ou obsolète'];
                    continue;
                }
                if (preg_match('#\.(pdf|jpe?g|png|webp|svg|ico|css|js|zip|docx?)$#i', $rel) || preg_match('#^/(medias|mon-inscription|espace-partenaire|equipe/consentement)/#', $rel)) {
                    continue; // fichiers et liens personnels : non parcourus
                }
                if (! isset($seen[$rel])) {
                    $queue[] = $rel;
                }
            }
        }

        $this->info($pages.' page(s) parcourue(s).');
        if (! $issues) {
            $this->info('Aucun lien cassé ni lien vers une page réservée.');

            return self::SUCCESS;
        }
        $issues = array_values(array_unique($issues, SORT_REGULAR));
        $this->table(['Page', 'Lien', 'Problème'], $issues);
        if ($this->option('mail') && ($to = config('jnuaf.notify_email'))) {
            $body = "Vérification automatique des liens du site : ".count($issues)." problème(s).\n\n"
                .implode("\n", array_map(fn ($i) => "- {$i['page']} → {$i['lien']} : {$i['probleme']}", $issues));
            try {
                Mail::raw($body, fn ($msg) => $msg->to($to)->subject('JNUAF – liens à corriger sur le site'));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return self::FAILURE;
    }

    private function forbidden(string $url, string $base): bool
    {
        $path = ltrim($base !== '' && str_starts_with($url, $base) ? substr($url, strlen($base)) : (string) parse_url($url, PHP_URL_PATH), '/');
        $prefix = ltrim((string) parse_url(url('/'), PHP_URL_PATH), '/');
        if ($prefix !== '' && str_starts_with($path, $prefix)) {
            $path = ltrim(substr($path, strlen($prefix)), '/');
        }
        foreach (self::FORBIDDEN as $f) {
            if ($path === rtrim($f, '/') || str_starts_with($path, rtrim($f, '/').'/') || ($f === 'storage/' && str_starts_with($path, 'storage/'))) {
                return true;
            }
        }

        return false;
    }

    /** @return array{0:int,1:?string,2:?string} */
    private function fetch(string $url): array
    {
        try {
            // Le site vit dans un sous-dossier (/me/public) : on le déclare comme le ferait le serveur web,
            // sinon le routeur cherche « /me/public/... » et répond 404.
            $prefix = rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/');
            $request = Request::create($url, 'GET', [], [], [], [
                'HTTP_ACCEPT' => 'text/html', 'HTTP_USER_AGENT' => 'JNUAF-LinkCheck-bot (crawler interne)',
                'SCRIPT_NAME' => $prefix.'/index.php', 'PHP_SELF' => $prefix.'/index.php', 'SCRIPT_FILENAME' => public_path('index.php'),
            ]);
            $response = app()->handle($request);
            $location = $response->headers->get('Location');

            return [$response->getStatusCode(), (string) $response->getContent(), $location];
        } catch (\Throwable $e) {
            return [500, null, null];
        }
    }
}
