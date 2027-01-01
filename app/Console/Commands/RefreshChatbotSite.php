<?php

namespace App\Console\Commands;

use App\Services\Chatbot\KnowledgeIngest;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Le chatbot se met à jour tout seul : chaque heure, il relit les pages PUBLIQUES du site (accueil, éditions,
 * programmes, intervenantes, équipe, partenaires, FAQ, comité, boîte à CV, blog…) et remplace ses connaissances.
 * Les articles du blog sont déjà synchronisés à chaque publication.
 * Volontairement exclus : l'administration, le Drive, les espaces personnels et partenaires (données privées),
 * et les commentaires (texte non vérifié écrit par des visiteurs).
 */
class RefreshChatbotSite extends Command
{
    protected $signature = 'chatbot:refresh-site';

    protected $description = 'Met à jour les connaissances du chatbot à partir des pages publiques du site';

    public const PAGES = [
        'home' => 'Accueil', 'v2.about' => 'À propos', 'v2.editions' => 'Éditions', 'v2.programmes' => 'Programmes',
        'v2.speakers' => 'Intervenant(e)s', 'v2.team' => 'Équipe', 'v2.partners' => 'Partenaires', 'v2.faq' => 'FAQ',
        'v2.committee' => 'Rejoindre le comité', 'v2.cvbox' => 'Boîte à CV', 'v2.register' => 'Inscription', 'blog.index' => 'Blog',
        // Lot 39 : pages de la plateforme (lues seulement quand elles sont publiées).
        'v2.agenda' => 'Agenda', 'v2.resources' => 'Ressources', 'v2.stories' => 'Témoignages', 'v2.press' => 'Presse',
        'v2.mentors' => 'Mentorat', 'v2.campus' => 'Organiser sur mon campus', 'v2.route' => 'Ma route JNUAF', 'v2.impact' => 'Impact',
    ];

    public function handle(KnowledgeIngest $ingest): int
    {
        $prefix = rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/');
        $done = 0;
        foreach (self::PAGES as $route => $label) {
            try {
                $url = route($route);
                if (rtrim($url, '/') === rtrim(url('/'), '/')) {
                    $url = rtrim(url('/'), '/').'/';
                }
                $request = Request::create($url, 'GET', [], [], [], [
                    'HTTP_ACCEPT' => 'text/html', 'HTTP_USER_AGENT' => 'JNUAF-Chatbot-bot (indexation interne)',
                    'SCRIPT_NAME' => $prefix.'/index.php', 'PHP_SELF' => $prefix.'/index.php', 'SCRIPT_FILENAME' => public_path('index.php'),
                ]);
                $response = app()->handle($request);
                if ($response->getStatusCode() !== 200) {
                    // Lot 39 : page masquée ou supprimée → retirée des connaissances de PHENIXIA.
                    DB::table('chatbot_sources')->where('type', 'site')->where('url', $url)->update(['active' => 0, 'updated_at' => now()]);
                    $this->warn(" - {$label} : réponse {$response->getStatusCode()}, retirée des réponses");
                    continue;
                }
                [, $text] = $ingest->htmlText((string) $response->getContent());
                $text = trim(preg_replace("/\n{3,}/", "\n\n", (string) $text));
                if (mb_strlen($text) < 40) {
                    continue;
                }
                $id = DB::table('chatbot_sources')->where('type', 'site')->where('url', $url)->value('id')
                    ?? DB::table('chatbot_sources')->insertGetId(['type' => 'site', 'title' => 'Site JNUAF · '.$label, 'url' => $url, 'active' => 1, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('chatbot_sources')->where('id', $id)->update(['active' => 1, 'updated_at' => now()]);
                $n = $ingest->replacePassages((int) $id, [[null, $text]]);
                $done++;
                $this->line(" ✓ {$label} : {$n} passage(s)");
            } catch (\Throwable $e) {
                report($e);
                $this->warn(" - {$label} : ".mb_substr($e->getMessage(), 0, 120));
            }
        }
        $this->info($done.' page(s) publiques indexée(s) pour le chatbot.');

        return self::SUCCESS;
    }
}
