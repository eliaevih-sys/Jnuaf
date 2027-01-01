<?php



namespace App\Http\Controllers\Admin;



use App\Enums\ApplicationStatus;

use App\Http\Controllers\Controller;

use App\Models\CommitteeApplication;

use App\Models\Territory;
use App\Models\User;

use App\Services\CommitteeAccountService;
use App\Services\SensitiveActionService;
use Illuminate\Support\Facades\DB;

use Illuminate\Http\RedirectResponse;

use Illuminate\Http\Request;

use Illuminate\Validation\Rule;

use Illuminate\View\View;



class CommitteeGradeController extends Controller

{

    /** Grades du comité : ils décident aussi de la section et de la fonction affichées sur la page Équipe. */
    public static function grades(): array
    {
        return \App\Support\TeamDirectory::GRADES;
    }

    /** Pôles proposés (référentiel du comité, sans « Peu importe »). */
    public static function poleOptions(): array
    {
        return array_values(array_filter((array) config('jnuaf.committee.poles'), fn ($p) => $p !== 'Peu importe'));
    }

    /** Aperçu « où et comment cette personne apparaît sur la page Équipe » (mêmes règles que la page publique). */
    private function teamPreview($applications, $accounts, $others): array
    {
        $territories = Territory::all()->keyBy('id');
        $out = [];
        foreach ($applications as $a) {
            $out['a:'.$a->id] = \App\Support\TeamDirectory::forApplication($a, $accounts[$a->id] ?? null, $territories);
        }
        foreach ($others as $u) {
            // Compte technique « Bureau de Pilotage » et super-administrateur : jamais affichés sur la page Équipe.
            if ($u->isSuperAdmin() || mb_strtolower(trim((string) $u->name)) === 'bureau de pilotage') {
                continue;
            }
            $out['u:'.$u->id] = \App\Support\TeamDirectory::forAccount($u, $territories);
        }

        return $out;
    }



    /**
     * Tout le monde au même endroit : candidatures (avec leur compte) et comptes sans candidature,
     * avec cases à cocher pour les actions groupées.
     */
    public function index(Request $request): View
    {
        $applications = CommitteeApplication::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByRaw("(status = 'accepted') desc")
            ->orderBy('full_name')
            ->get();

        $accounts = User::whereNotNull('committee_application_id')->whereNull('anonymized_at')
            ->get()->keyBy('committee_application_id');

        $others = User::whereNull('committee_application_id')->whereNull('anonymized_at')->orderBy('name')->get();
        $all = $accounts->values()->merge($others);

        return view('admin.committee.grades', [
            'applications' => $applications,
            'accounts' => $accounts,
            'others' => $others,
            'statuses' => ApplicationStatus::options(),
            'grades' => self::grades(),
            'poleOptions' => self::poleOptions(),
            'preview' => $this->teamPreview($applications, $accounts, $others),
            'cities' => Territory::orderBy('city')->pluck('city', 'id'),
            'stats' => [
                'Comptes' => $all->count(),
                'Invitation en attente' => $all->filter(fn ($u) => $u->must_change_password && ! $u->suspended_at)->count(),
                'Sans photo' => $all->filter(fn ($u) => ! $u->avatar_path && ! $u->suspended_at)->count(),
                'Suspendus' => $all->filter(fn ($u) => $u->suspended_at)->count(),
                'Retenues sans compte' => $applications->filter(fn ($a) => $a->status->value === 'accepted' && ! isset($accounts[$a->id]))->count(),
            ],
        ]);
    }

    /**
     * Ville et pôle affichés pour un compte sans candidature (page Équipe).
     * La ville d'un compte non administrateur fixe aussi son périmètre : elle se change dans « Comptes ».
     */
    public function updateAccount(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_if($user->committee_application_id !== null || $user->anonymized_at !== null, 404);

        $data = $request->validate([
            'team_pole' => ['nullable', 'string', 'max:120'],
            'territory_id' => ['nullable', 'integer', 'exists:territories,id'],
            'team_country' => ['nullable', Rule::in(config('jnuaf.committee.countries'))],
            'team_grade' => ['nullable', Rule::in(array_keys(self::grades()))],
            'team_pole_group' => ['nullable', Rule::in(self::poleOptions())],
            'linkedin' => ['nullable', 'url', 'max:255', 'regex:#^https?://([a-z]{2,3}\.)?linkedin\.com/#i'],
        ], ['linkedin.regex' => 'Lien LinkedIn attendu (https://www.linkedin.com/in/...).']);

        $changes = ['team_pole' => trim((string) ($data['team_pole'] ?? '')) ?: null, 'team_country' => $data['team_country'] ?? null, 'linkedin' => $data['linkedin'] ?? null];
        if ($request->has('team_grade')) {
            $changes['team_grade'] = $data['team_grade'] ?? null;
        }
        if ($request->has('team_pole_group')) {
            $changes['team_pole_group'] = $data['team_pole_group'] ?? null;
        }
        $before = ['pôle' => (string) $user->team_pole, 'ville' => (string) $user->territory_id];

        if ($user->isAdmin()) {
            $changes['territory_id'] = $data['territory_id'] ?? null;
        }

        $user->forceFill($changes)->save();

        try {
            app(SensitiveActionService::class)->log($request, $request->user(), 'Ville et pôle affichés modifiés', [
                'Compte' => $user->email,
                'Pôle' => $before['pôle'].' → '.(string) $user->team_pole,
                'Ville' => $before['ville'].' → '.(string) $user->territory_id,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('status', 'Ville et pôle enregistrés pour '.$user->name.'.'
            .(! $user->isAdmin() && array_key_exists('territory_id', $data) && (int) $data['territory_id'] !== (int) $user->territory_id ? ' La ville de ce compte se change dans « Comptes » (elle fixe ses droits).' : ''));
    }

    /** Actions groupées sur les lignes cochées (a:ID = candidature, u:ID = compte sans candidature). */
    public function bulk(Request $request, CommitteeAccountService $service): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['create_accounts', 'set_grade', 'set_city', 'request_consent', 'request_photo', 'request_linkedin'])],
            'ids' => ['required', 'array', 'min:1', 'max:50'],
            'ids.*' => ['string', 'regex:/^[au]:\d+$/'],
            'grade' => ['nullable', Rule::in(array_keys(self::grades()))],
            'territory_id' => ['nullable', 'integer', 'exists:territories,id'],
        ]);

        $appIds = $userIds = [];
        foreach (array_unique($data['ids']) as $id) {
            [$kind, $n] = explode(':', $id);
            $kind === 'a' ? $appIds[] = (int) $n : $userIds[] = (int) $n;
        }

        $apps = CommitteeApplication::whereIn('id', $appIds)->get();
        $users = User::whereIn('id', $userIds)->whereNull('anonymized_at')->get();
        $actor = $request->user();
        $ok = 0;
        $skipped = [];

        switch ($data['action']) {
            case 'create_accounts':
                foreach ($apps as $a) {
                    if ($a->status->value !== 'accepted' || User::where('committee_application_id', $a->id)->exists()) {
                        $skipped[] = $a->full_name.' (non retenue ou compte déjà lié)';
                        continue;
                    }
                    try {
                        $service->createOrLink($a, $actor, $request);
                        $ok++;
                    } catch (\Throwable $e) {
                        $skipped[] = $a->full_name.' ('.$e->getMessage().')';
                    }
                }
                $label = 'compte(s) créé(s) ou fusionné(s)';
                break;

            case 'set_grade':
            case 'set_city':
                if ($data['action'] === 'set_grade' && empty($data['grade'])) {
                    return back()->withErrors(['grade' => 'Choisissez le grade à appliquer.']);
                }
                if ($data['action'] === 'set_city' && empty($data['territory_id'])) {
                    return back()->withErrors(['territory_id' => 'Choisissez la ville à appliquer.']);
                }
                foreach ($apps as $a) {
                    if ($a->status->value !== 'accepted') {
                        $skipped[] = $a->full_name.' (non retenue)';
                        continue;
                    }
                    try {
                        DB::transaction(function () use ($a, $data, $actor, $request, $service) {
                            $changes = [];
                            if ($data['action'] === 'set_grade' && $a->grade !== $data['grade']) {
                                $changes += ['grade' => $data['grade'], 'grade_changed_by' => $actor->id, 'grade_changed_at' => now()];
                            }
                            if (! empty($data['territory_id'])) {
                                $changes['territory_id'] = (int) $data['territory_id'];
                            }
                            $a->forceFill($changes)->save();
                            $service->syncFromApplication($a->fresh(), $actor, $request);
                        });
                        $ok++;
                    } catch (\DomainException $e) {
                        $skipped[] = $a->full_name.' ('.$e->getMessage().')';
                    }
                }
                foreach ($users as $u) {
                    $skipped[] = $u->name.' (compte sans candidature : ville et pôle se modifient sur sa ligne, en bas de page)';
                }
                $label = $data['action'] === 'set_grade' ? 'grade(s) mis à jour' : 'ville(s) mise(s) à jour';
                break;

            case 'request_consent':
                $targets = [];
                foreach ($apps as $a) {
                    if ($a->status->value === 'accepted' && ! $a->photo_public_consent_at) {
                        $targets[] = ['application', $a->id, (string) $a->email, (string) $a->full_name];
                    } else {
                        $skipped[] = $a->full_name.' (non retenue ou accord déjà donné)';
                    }
                }
                foreach ($users as $u) {
                    if (! $u->team_public_consent_at && ! $u->suspended_at) {
                        $targets[] = ['account', $u->id, (string) $u->email, (string) $u->name];
                    } else {
                        $skipped[] = $u->name.' (accord déjà donné ou compte suspendu)';
                    }
                }
                $ok = app(\App\Services\TeamConsentService::class)->send($targets, $skipped);
                $label = 'demande(s) d’accord envoyée(s)';
                break;

            case 'request_photo':
                $targets = [];
                foreach ($apps as $a) {
                    $acct = User::where('committee_application_id', $a->id)->first();
                    if (! $a->photo_path || ($acct && ! $acct->avatar_path)) {
                        $targets[(string) $a->email] = (string) $a->full_name;
                    } else {
                        $skipped[] = $a->full_name.' (a déjà une photo)';
                    }
                }
                foreach ($users as $u) {
                    $u->avatar_path ? $skipped[] = $u->name.' (a déjà une photo)' : $targets[(string) $u->email] = (string) $u->name;
                }
                $ok = app(\App\Services\TeamConsentService::class)->sendPhotoRequests($targets, $skipped);
                $label = 'demande(s) de photo envoyée(s)';
                break;
            case 'request_linkedin':
                $linkedin = app(\App\Services\LinkedinRequestService::class);
                foreach ($apps as $a) {
                    $linkedin->sendToApplication($a, $skipped, force: true) && $ok++;
                }
                foreach ($users as $u) {
                    $linkedin->sendToAccount($u, $skipped, force: true) && $ok++;
                }
                $label = 'demande(s) de lien LinkedIn envoyée(s)';
                break;
        }

        return back()->with('status', $ok.' '.$label.'.'.($skipped ? ' Ignoré(s) : '.implode(' ; ', $skipped).'.' : ''));
    }

    public function update(Request $request, CommitteeApplication $application, CommitteeAccountService $accounts): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'grade' => ['required', Rule::in(array_keys(self::grades()))],
            'territory_id' => ['nullable', 'integer', 'exists:territories,id'],
            'country' => ['nullable', Rule::in(config('jnuaf.committee.countries'))],
            'assigned_pole' => ['nullable', Rule::in(self::poleOptions())],
            'linkedin' => ['nullable', 'url', 'max:255', 'regex:#^https?://([a-z]{2,3}\.)?linkedin\.com/#i'],
        ], ['linkedin.regex' => 'Lien LinkedIn attendu (https://www.linkedin.com/in/...).']);
        // Pôle : même effet que « changer de pôle » sur la fiche (carte de membre et accès « Mon pôle » suivent).
        if (filled($data['assigned_pole'] ?? null) && $data['assigned_pole'] !== ($application->assigned_pole ?: $application->pole)) {
            $fromPole = $application->assigned_pole ?: $application->pole;
            $application->forceFill(['assigned_pole' => $data['assigned_pole']])->save();
            \App\Models\CommitteePoleProposal::syncCardLabel($application, $fromPole, $data['assigned_pole']);
        }
        if ($request->has('linkedin')) {
            $application->forceFill(['linkedin' => $data['linkedin'] ?? null])->save();
            \App\Models\User::where('committee_application_id', $application->id)->update(['linkedin' => $data['linkedin'] ?? null]);
        }

        if ($application->status->value !== 'accepted') {
            return back()->withErrors(['grade' => "Seules les candidatures accept\u{e9}es peuvent recevoir un grade."]);
        }

        $oldGrade = $application->grade;
        $oldTerritory = $application->territory_id;
        $gradeChanged = $oldGrade !== $data['grade'];

        // Grade et compte changent ensemble ou pas du tout (ex. pays déjà doté d'un responsable).
        try {
            $synced = DB::transaction(function () use ($application, $data, $gradeChanged, $request, $accounts) {
                $application->forceFill([
                    'grade' => $data['grade'],
                    'territory_id' => $data['territory_id'] ?? null,
                ] + (filled($data['country'] ?? null) ? ['country' => $data['country']] : []) + ($gradeChanged ? [
                    'grade_changed_by' => $request->user()->id,
                    'grade_changed_at' => now(),
                ] : []))->save();

                return $accounts->syncFromApplication($application, $request->user(), $request);
            });
        } catch (\DomainException $e) {
            $application->refresh();

            return back()->withErrors(['grade' => $e->getMessage()]);
        }

        try {
            app(SensitiveActionService::class)->log($request, $request->user(), 'committee_grade', [
                'application' => $application->id,
                'from' => $oldGrade,
                'to' => $data['grade'],
                'territory_from' => $oldTerritory,
                'territory_to' => $data['territory_id'] ?? null,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

        $message = "Grade enregistr\u{e9} pour ".$application->full_name.'.';

        if ($synced !== null) {
            $message .= " Compte mis \u{e0} jour : ".$synced.'.';
        }

        return back()->with('status', $message);
    }
}
