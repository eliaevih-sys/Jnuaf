<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\Prospect;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Tableau de bord épuré (lot 33) : quelques chiffres cliquables et la liste « À faire ».
 * Les graphiques détaillés restent sur la page « Statistiques » (ancien tableau de bord v2).
 */
class DashboardHomeController extends Controller
{
    private function count(string $table, callable $scope): int
    {
        try {
            return Schema::hasTable($table) ? (int) $scope(DB::table($table))->count() : 0;
        } catch (\Throwable) {
            return 0;
        }
    }

    private function link(string $route, array $params = []): ?string
    {
        return Route::has($route) ? route($route, $params) : null;
    }

    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (! $user->canCoordinate()) {
            return redirect()->route('admin.checkin.index');
        }
        $isAdmin = $user->isAdmin();
        $regs = fn () => Registration::currentEdition()->visibleTo($user);

        $tiles = [
            ['icon' => '🎟️', 'label' => 'Inscriptions confirmées', 'value' => $regs()->where('status', RegistrationStatus::Confirmed)->count(),
                'sub' => '+'.$regs()->where('status', RegistrationStatus::Confirmed)->where('created_at', '>=', now()->subDays(7))->count().' en 7 jours', 'url' => $this->link('admin.registrations.index', ['status' => 'confirmed'])],
        ];
        if ($isAdmin) {
            $tiles[] = ['icon' => '🧑‍🤝‍🧑', 'label' => 'Membres du comité', 'value' => $this->count('committee_applications', fn ($q) => $q->where('status', 'accepted')),
                'sub' => $this->count('committee_applications', fn ($q) => $q->whereIn('status', ['new', 'reviewing'])).' candidature(s) en étude', 'url' => $this->link('admin.committee.index')];
            $tiles[] = ['icon' => '🤝', 'label' => 'Partenaires signés', 'value' => $this->count('partner_inquiries', fn ($q) => $q->where('status', 'signed')),
                'sub' => $this->count('partner_inquiries', fn ($q) => $q->where('status', 'discussion')).' en discussion', 'url' => $this->link('admin.partners.index')];
            $tiles[] = ['icon' => '✉️', 'label' => 'Abonnés newsletter', 'value' => $this->count('newsletters', fn ($q) => $q->where('status', 'subscribed')->whereNull('unsubscribed_at')),
                'sub' => 'liste de diffusion active', 'url' => $this->link('admin.newsletter.index')];
            $week = 0;
            try {
                $week = (int) DB::table('site_visits')->where('day', '>=', now()->subDays(6)->toDateString())->sum('views');
            } catch (\Throwable) {
            }
            $tiles[] = ['icon' => '👀', 'label' => 'Visites du site', 'value' => \App\Support\SiteStats::visits(),
                'sub' => '+'.number_format($week, 0, ',', ' ').' en 7 jours', 'url' => $this->link('admin.stats')];
            $tiles[] = ['icon' => '🔥', 'label' => 'PHENIXIA', 'value' => $this->count('chatbot_conversations', fn ($q) => $q->where('created_at', '>=', now()->subDays(7))),
                'sub' => 'conversations en 7 jours', 'url' => $this->link('admin.chatbot.index')];
        }

        // « À faire » : seulement ce qui attend une action, avec un lien direct.
        $todo = [
            ['n' => $regs()->where('status', RegistrationStatus::Pending)->count(), 'label' => 'inscription(s) en étude (bénévoles, mentors, intervenant(e)s)', 'url' => $this->link('admin.registrations.index', ['status' => 'pending'])],
        ];
        if ($isAdmin) {
            $relaunch = 0;
            try {
                $relaunch = Prospect::whereNotIn('status', ['partenaire', 'refus'])->get()->filter->needsRelaunch()->count();
            } catch (\Throwable) {
            }
            $todo = array_merge($todo, [
                ['n' => $this->count('committee_applications', fn ($q) => $q->whereIn('status', ['new', 'reviewing'])), 'label' => 'candidature(s) au comité à étudier', 'url' => $this->link('admin.committee.index', ['status' => 'new'])],
                ['n' => $this->count('partner_inquiries', fn ($q) => $q->where('status', 'new')), 'label' => 'demande(s) partenaire sans réponse', 'url' => $this->link('admin.partners.index', ['status' => 'new'])],
                ['n' => $this->count('letters', fn ($q) => $q->where('status', 'pending')), 'label' => 'courrier(s) à valider', 'url' => $this->link('admin.letters.index', ['status' => 'pending'])],
                ['n' => $this->count('partner_logo_submissions', fn ($q) => $q->where('status', 'pending')), 'label' => 'logo(s) de partenaire à publier', 'url' => $this->link('admin.partner-logos.index')],
                ['n' => $relaunch, 'label' => 'prospect(s) à relancer', 'url' => $this->link('admin.prospects.index', ['a_relancer' => 1])],
                ['n' => $this->count('post_comments', fn ($q) => $q->where('status', 'pending')), 'label' => 'commentaire(s) du blog à modérer', 'url' => $this->link('admin.comments.index', ['status' => 'pending'])],
                ['n' => $this->count('chatbot_conversations', fn ($q) => $q->where('status', 'waiting')), 'label' => 'personne(s) qui attendent l’équipe (PHENIXIA)', 'url' => $this->link('admin.chatbot.index')],
                ['n' => $this->count('chatbot_unanswered', fn ($q) => $q->where('status', 'open')), 'label' => 'question(s) posée(s) à PHENIXIA sans réponse validée', 'url' => $this->link('admin.chatbot.index')],
            ]);
            if ($user->isSuperAdmin()) {
                $todo[] = ['n' => $this->count('sensitive_actions', fn ($q) => $q->where('status', 'pending')), 'label' => 'action(s) sensible(s) à valider', 'url' => $this->link('admin.sensitive.index')];
            }
        }
        $todo = array_values(array_filter($todo, fn ($t) => $t['n'] > 0));

        return view('admin.dashboard-home', [
            'tiles' => $tiles,
            'todo' => $todo,
            'first' => explode(' ', trim((string) $user->name))[0] ?? '',
            'daysLeft' => (int) now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse(config('jnuaf.event_date')), false),
        ]);
    }
}
