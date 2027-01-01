<?php

namespace App\Console\Commands;

use App\Mail\TeamAuditReport;
use App\Mail\TeamWelcome;
use App\Models\User;
use App\Services\MemberCardService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Lot 42 : e-mails communs à l'équipe de JNUAF_SUPER_ADMINS (destinataires visibles, pas de copie cachée) :
 *  1. annonce de la nomination en administrateurs complets ;
 *  2. rapport d'audit des actions menées avant leur arrivée.
 */
class WelcomeTeam extends Command
{
    protected $signature = 'jnuaf:welcome-team {--only= : welcome ou audit} {--dry : affiche le rapport sans envoyer}';

    protected $description = 'Envoie à l’équipe l’annonce de sa nomination et le rapport d’audit';

    public function handle(): int
    {
        $emails = (array) config('jnuaf.super_admins', []);
        if ($emails === []) {
            $this->error('JNUAF_SUPER_ADMINS est vide dans le .env.');

            return self::FAILURE;
        }
        $members = collect($emails)->map(fn ($e) => ['email' => $e, 'name' => (string) (User::whereRaw('LOWER(email) = ?', [$e])->value('name') ?: $e)])->all();
        $central = (string) config('jnuaf.notify_email');
        $report = $this->report();
        if ($this->option('dry')) {
            foreach ($report['sections'] as $s) {
                $this->line('■ '.$s['title']);
                foreach ($s['figures'] ?? [] as $k => $v) {
                    $this->line('   '.$k.' : '.$v);
                }
                $this->line('   ('.count($s['rows'] ?? []).' ligne(s) de détail)');
            }
            $this->info('Test : rien envoyé. Destinataires (visibles entre eux) : '.implode(', ', $emails));

            return self::SUCCESS;
        }
        $only = (string) $this->option('only');
        if ($only === '' || $only === 'welcome') {
            // Destinataires visibles entre eux ; l'adresse centrale n'est jamais exposée (pas de copie).
            Mail::to($emails)->send(new TeamWelcome($members));
            $this->info('Annonce envoyée à '.count($emails).' personne(s).');
        }
        if ($only === '' || $only === 'audit') {
            Mail::to($emails)->send(new TeamAuditReport($report));
            $this->info('Rapport d’audit envoyé.');
        }

        return self::SUCCESS;
    }

    private function safe(callable $fn, $default = null)
    {
        try {
            return $fn();
        } catch (\Throwable) {
            return $default;
        }
    }

    public function report(): array
    {
        $s = [];
        $byStatus = fn (string $table, array $labels = []) => $this->safe(fn () => DB::table($table)->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status')
            ->mapWithKeys(fn ($n, $k) => [($labels[$k] ?? $k) => $n])->all(), []);

        // 1. Comptes et rôles
        $roles = $this->safe(fn () => DB::table('users')->whereNull('anonymized_at')->selectRaw('role, count(*) n')->groupBy('role')->pluck('n', 'role')->all(), []);
        $central = (string) config('jnuaf.notify_email');
        $admins = User::where('role', 'admin')->whereNull('anonymized_at')->orderBy('name')->get();
        $s[] = ['title' => '1. Comptes et rôles', 'intro' => 'Comptes actifs par rôle, et liste des administrateurs.',
            'figures' => collect($roles)->mapWithKeys(fn ($n, $r) => [['admin' => 'Administrateurs', 'coordinator' => 'Coordinations territoriales', 'member' => 'Membres du comité'][$r] ?? $r => $n])->all(),
            'head' => ['Administrateur', 'Niveau', 'Dernière connexion'],
            'rows' => $admins->map(fn ($u) => [$u->name.' · '.(mb_strtolower((string) $u->email) === mb_strtolower($central) ? 'adresse centrale (non communiquée)' : $u->email), $u->isSuperAdmin() ? 'Bureau de Pilotage' : 'Administrateur', $u->last_login_at ? \Illuminate\Support\Carbon::parse($u->last_login_at)->format('d/m/Y') : 'jamais'])->all()];

        // 2. Journal de sécurité
        $events = $this->safe(fn () => DB::table('security_events as e')->leftJoin('users as u', 'u.id', '=', 'e.user_id')->orderByDesc('e.id')->limit(30)->get(['e.created_at', 'e.action', 'u.name']), collect());
        $s[] = ['title' => '2. Journal de sécurité (actions sensibles)', 'intro' => 'Nombre d’actions par type depuis l’ouverture du journal, puis les 30 plus récentes.',
            'figures' => collect($this->safe(fn () => DB::table('security_events')->selectRaw('action, count(*) n')->groupBy('action')->orderByDesc('n')->limit(15)->pluck('n', 'action')->all(), []))
                ->mapWithKeys(fn ($n, $a) => [$this->act($a) => $n])->all(),
            'head' => ['Date', 'Qui', 'Action'],
            'rows' => collect($events)->map(fn ($e) => [\Illuminate\Support\Carbon::parse($e->created_at)->format('d/m/Y H:i'), $e->name ?? 'système', $this->act($e->action)])->all()];

        // 3. Candidatures au comité
        $apps = $this->safe(fn () => DB::table('committee_applications')->orderByDesc('id')->get(['full_name', 'pole', 'country', 'status', 'photo_path', 'photo_rejected_at', 'photo_reject_reason', 'created_at']), collect());
        $s[] = ['title' => '3. Candidatures au comité d’organisation', 'intro' => 'Toutes les candidatures déposées sur le site, avec la situation de la photo (nécessaire pour la carte de membre et la page Équipe).',
            'figures' => $byStatus('committee_applications', ['new' => 'Nouvelles', 'reviewing' => 'En étude', 'accepted' => 'Acceptées', 'declined' => 'Refusées']) + [
                'Photo refusée (à refaire)' => collect($apps)->whereNotNull('photo_rejected_at')->count(),
                'Acceptées sans photo valide' => collect($apps)->where('status', 'accepted')->filter(fn ($a) => ! $a->photo_path || $a->photo_rejected_at)->count()],
            'head' => ['Candidat(e)', 'Pôle · pays', 'Statut', 'Photo'],
            'rows' => collect($apps)->map(fn ($a) => [$a->full_name, trim($a->pole.' · '.$a->country, ' ·'),
                ['new' => 'Nouvelle', 'reviewing' => 'En étude', 'accepted' => 'Acceptée', 'declined' => 'Refusée'][$a->status] ?? $a->status,
                $a->photo_rejected_at ? 'Refusée'.($a->photo_reject_reason ? ' ('.$a->photo_reject_reason.')' : '') : ($a->photo_path ? 'Fournie' : 'Manquante')])->all()];

        // 4. Cartes de membre
        $cards = $this->safe(fn () => DB::table('member_cards')->orderByDesc('id')->get(['full_name', 'category', 'number', 'sent_at', 'revoked_at', 'revoked_reason', 'issued_at']), collect());
        $cat = MemberCardService::CATEGORIES;
        $s[] = ['title' => '4. Cartes de membre', 'intro' => 'Cartes générées, envoyées et révoquées (une carte est révoquée quand la personne quitte le comité ou qu’une nouvelle carte la remplace).',
            'figures' => ['Cartes générées' => collect($cards)->count(), 'Envoyées' => collect($cards)->whereNotNull('sent_at')->count(), 'Révoquées' => collect($cards)->whereNotNull('revoked_at')->count()]
                + collect($cards)->groupBy('category')->mapWithKeys(fn ($g, $c) => ['Catégorie « '.($cat[$c] ?? $c).' »' => $g->count()])->all(),
            'head' => ['Titulaire', 'Catégorie', 'N°', 'État'],
            'rows' => collect($cards)->map(fn ($c) => [$c->full_name, $cat[$c->category] ?? $c->category, $c->number, $c->revoked_at ? 'Révoquée'.($c->revoked_reason ? ' ('.$c->revoked_reason.')' : '') : ($c->sent_at ? 'Envoyée' : 'Générée, non envoyée')])->all()];

        // 5. Inscriptions
        $regs = $this->safe(fn () => DB::table('registrations')->selectRaw('profile, status, count(*) n, sum(checked_in_at is not null) p')->groupBy('profile', 'status')->get(), collect());
        $s[] = ['title' => '5. Inscriptions à la JNUAF', 'intro' => 'Par profil et par statut (participant(e)s confirmées directement ; bénévoles, mentors et intervenant(e)s étudiés par l’équipe).',
            'figures' => ['Total' => collect($regs)->sum('n'), 'Pointées le jour J' => collect($regs)->sum('p')],
            'head' => ['Profil', 'Statut', 'Nombre'],
            'rows' => collect($regs)->map(fn ($r) => [\App\Enums\Profile::tryFrom((string) $r->profile)?->label() ?? ucfirst((string) $r->profile), ['confirmed' => 'Confirmée', 'pending' => 'En étude', 'waitlisted' => 'Liste d’attente', 'cancelled' => 'Annulée', 'rejected' => 'Refusée'][$r->status] ?? $r->status, (string) $r->n])->all()];

        // 6. Partenariats
        $s[] = ['title' => '6. Partenariats et prospection', 'figures' => $this->prefix('Demandes de partenariat', $byStatus('partner_inquiries', ['new' => 'nouvelles', 'contacted' => 'contactées', 'discussion' => 'en discussion', 'signed' => 'signées', 'declined' => 'déclinées']))
            + $this->prefix('Courriers', $byStatus('letters', \App\Models\Letter::STATUSES))
            + $this->prefix('Prospects', $byStatus('prospects', \App\Models\Prospect::STATUSES))];

        // 7. Communication et PHENIXIA
        $s[] = ['title' => '7. Newsletter, contenus et PHENIXIA', 'figures' => $this->prefix('Newsletter', $byStatus('newsletters', ['subscribed' => 'abonnés actifs', 'unsubscribed' => 'désinscrits', 'bounced' => 'adresses en échec']))
            + ['Campagnes envoyées' => $this->safe(fn () => DB::table('newsletter_campaigns')->where('status', 'completed')->count(), 0),
               'Articles publiés' => $this->safe(fn () => DB::table('posts')->where('status', 'published')->count(), 0),
               'Pages publiques en ligne / masquées' => $this->safe(fn () => DB::table('public_pages')->where('status', 'published')->count().' / '.DB::table('public_pages')->where('status', '!=', 'published')->count(), '—'),
               'Conversations PHENIXIA' => $this->safe(fn () => DB::table('chatbot_conversations')->count(), 0),
               'Questions sans réponse validée' => $this->safe(fn () => DB::table('chatbot_unanswered')->where('status', 'open')->count(), 0)]];

        return ['date' => now()->format('d/m/Y à H:i'), 'sections' => $s];
    }

    /** Libellé lisible d'une action du journal. */
    private function act(string $a): string
    {
        $map = ['committee_grade' => 'Grade du comité modifié', 'Compte comite cree' => 'Compte comité créé', 'Pages publiques : page publiee' => 'Page publique publiée',
            'Pages publiques : page masquee' => 'Page publique masquée', 'Invitations comite envoyees' => 'Invitations comité envoyées', 'Acces comite retire' => 'Accès comité retiré'];

        return $map[$a] ?? ucfirst(str_replace('_', ' ', $a));
    }

    private function prefix(string $p, array $a): array
    {
        return collect($a)->mapWithKeys(fn ($n, $k) => [$p.' · '.$k => $n])->all();
    }
}
