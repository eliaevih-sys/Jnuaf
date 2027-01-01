<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Mail\AccountCreated;
use App\Models\CommitteeApplication;
use App\Models\Territory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Comptes du comité : création à partir d'une candidature retenue, puis alignement
 * du rôle technique et du périmètre sur le grade (après validation du super admin).
 *
 * Grade → rôle technique :
 *   member, pole_lead      → member      (pointage, discussions, profil)
 *   city_colead            → coordinator (sa ville)
 *   country_lead           → coordinator (tout son pays, via user_scopes « country »)
 */
class CommitteeAccountService
{
    /** Grades qui donnent un rôle de coordination. */
    public const COORDINATION_GRADES = ['city_colead', 'country_lead'];

    public bool $mailSent = false;

    /** Message complémentaire pour l'interface (ex. rôle de coordination à valider). */
    public ?string $notice = null;

    public static function roleForGrade(string $grade): Role
    {
        return in_array($grade, self::COORDINATION_GRADES, true) ? Role::Coordinator : Role::Member;
    }

    public function create(
        CommitteeApplication $application,
        User $actor,
        ?Request $request = null
    ): User {
        $this->notice = null;

        if ($application->status !== ApplicationStatus::Accepted) {
            throw new \DomainException('Seules les candidatures retenues peuvent recevoir un compte.');
        }

        // Un grade absent sur une candidature acceptée est traité comme membre.
        $grade = trim((string) ($application->grade ?: 'member'));

        if (! in_array($grade, (array) config('jnuaf_access.grades', []), true)) {
            throw new \DomainException('Ce grade n\'ouvre aucun accès.');
        }

        // Grade « bureau » : étiquette d'affichage, la ville est facultative (Global / Bureau).
        // Sans ville : rattachement au PAYS de la candidature (responsabilités nationales), ou au Bureau.
        $territory = (! $application->territory_id && ($grade === 'bureau' || filled($application->country))) ? null : $this->territoryOf($application);

        $email = mb_strtolower(trim((string) $application->email));

        if (
            User::where('committee_application_id', $application->id)->exists()
            || User::whereRaw('LOWER(email) = ?', [$email])->exists()
        ) {
            throw new \DomainException('Un compte existe déjà pour cette personne.');
        }

        // Un rôle de coordination n'est attribué qu'avec la validation du super admin.
        $wanted = self::roleForGrade($grade);
        $elevated = $wanted === Role::Coordinator && $actor->isSuperAdmin();
        $technicalRole = $elevated ? Role::Coordinator : Role::Member;

        if ($wanted === Role::Coordinator && ! $elevated) {
            $this->notice = 'Rôle de coordination à valider : enregistrez le grade dans « Grades du comité » (validation du super admin).';
        }

        if ($elevated && $grade === 'country_lead' && ($territory?->country ?? $application->country)) {
            $this->assertCountryFree((string) ($territory?->country ?? $application->country), null);
        }

        $user = DB::transaction(function () use ($application, $email, $grade, $technicalRole, $elevated, $territory) {
            $user = new User([
                'name' => $application->full_name,
                'email' => $email,
                'password' => Str::password(32),
                'territory_id' => $territory?->id,
            ]);

            $user->forceFill([
                'role' => $technicalRole,
                'access_source' => 'committee',
                'committee_application_id' => $application->id,
                'must_change_password' => true,
                'team_country' => $territory?->country ?? ($grade === 'bureau' ? null : $application->country),
                'linkedin' => $application->linkedin,
            ])->save();

            if ($elevated && $territory) {
                $this->rebuildCommitteeScopes($user, $grade, $territory);
            }

            return $user;
        });

        $this->importApplicationPhoto($application, $user);

        try {
            $token = Password::broker('invitations')->createToken($user);
            $url = route('invitation.show', [
                'token' => $token,
                'email' => $user->email,
            ]);
            Mail::to($user->email)->send(new AccountCreated($user, $url));
            $this->mailSent = true;
        } catch (\Throwable $e) {
            report($e);
        }

        $details = [
            'Candidature' => (string) $application->id,
            'Grade' => $grade,
            'Role technique' => $technicalRole->value,
            'Périmètre' => $this->perimeterLabel($grade, $territory),
        ];

        $this->audit($request, $actor, $user, 'Compte comité créé', $details);

        return $user;
    }

    /**
     * Compte pour une candidature retenue : création, ou fusion avec le compte qui existe déjà
     * pour la même adresse e-mail (un seul compte par personne, jamais de doublon).
     *
     * @return array{0: User, 1: string} le compte et « créé » ou « fusionné »
     */
    public function createOrLink(CommitteeApplication $application, User $actor, ?Request $request = null): array
    {
        $email = mb_strtolower(trim((string) $application->email));
        $existing = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if ($existing) {
            return [$this->linkExisting($application, $existing, $actor, $request), 'fusionné'];
        }

        return [$this->create($application, $actor, $request), 'créé'];
    }

    /**
     * Rattache une candidature retenue au compte existant de la même personne.
     * Ne retire jamais de droits : un admin reste admin, une coordination reste coordination.
     */
    public function linkExisting(CommitteeApplication $application, User $user, User $actor, ?Request $request = null): User
    {
        if ($application->status !== ApplicationStatus::Accepted) {
            throw new \DomainException('Seules les candidatures retenues peuvent être rattachées à un compte.');
        }

        if ($user->committee_application_id && (int) $user->committee_application_id !== (int) $application->id) {
            throw new \DomainException('Ce compte est déjà rattaché à une autre candidature.');
        }

        if (User::where('committee_application_id', $application->id)->whereKeyNot($user->id)->exists()) {
            throw new \DomainException('Cette candidature est déjà rattachée à un autre compte.');
        }

        $grade = trim((string) ($application->grade ?: 'member'));
        $changes = ['committee_application_id' => $application->id];

        if (! $user->territory_id && $application->territory_id) {
            $changes['territory_id'] = $application->territory_id;
        }

        if (! $user->isAdmin() && self::roleForGrade($grade) === Role::Coordinator && $actor->isSuperAdmin()) {
            $changes['role'] = Role::Coordinator;
        }

        if ($application->photo_public_consent_at && ! $user->team_public_consent_at) {
            $changes['team_public_consent_at'] = $application->photo_public_consent_at;
        }

        DB::transaction(function () use ($user, $changes, $grade, $application) {
            $user->forceFill($changes)->save();

            if (! $user->isAdmin() && $grade === 'country_lead' && $application->territory_id && ($changes['role'] ?? null) === Role::Coordinator) {
                $this->rebuildCommitteeScopes($user, $grade, Territory::findOrFail($application->territory_id));
            }
        });

        $this->importApplicationPhoto($application, $user->fresh());

        $this->audit($request, $actor, $user, 'Candidature rattachée au compte existant', [
            'Candidature' => (string) $application->id,
            'Grade' => $grade,
        ]);

        return $user->fresh();
    }

    /**
     * Aligne le compte lié à la candidature sur son grade et sa ville.
     * À n'appeler que derrière la route protégée par « sensitive:2,update_committee_grade » :
     * le super admin exécute lui-même ou a approuvé la demande, valeurs comprises.
     *
     * @return string|null Résumé du changement, null s'il n'y a pas de compte.
     */
    public function syncFromApplication(CommitteeApplication $application, User $actor, ?Request $request = null): ?string
    {
        // Compte du comité ou compte existant fusionné avec la candidature.
        $user = User::where('committee_application_id', $application->id)->first();

        if (! $user) {
            return null;
        }

        // Règle de production : un administrateur n'est jamais modifié par ce mécanisme.
        if ($user->isAdmin()) {
            return 'compte administrateur : rôle inchangé';
        }

        $grade = trim((string) ($application->grade ?: 'member'));

        // Grade « Bureau de Pilotage » : étiquette d'affichage seulement, les droits du compte ne changent pas.
        if ($grade === 'bureau') {
            DB::transaction(function () use ($user, $application) {
                if ($application->territory_id) {
                    $user->forceFill(['territory_id' => $application->territory_id])->save();
                }
                $this->rebuildCommitteeScopes($user, 'bureau', null);
            });
            $user->forgetTerritoryCache();
            $this->audit($request, $actor, $user, 'Compte comité aligné sur le grade', [
                'Candidature' => (string) $application->id,
                'Grade' => 'bureau (affichage, droits inchangés)',
            ]);

            return 'Bureau de Pilotage (affichage), droits inchangés';
        }

        $territory = $this->territoryOf($application);
        $role = self::roleForGrade($grade);

        if ($grade === 'country_lead') {
            $this->assertCountryFree($territory->country, $user->id);
        }

        $before = [
            'role' => $user->role instanceof Role ? $user->role->value : (string) $user->role,
            'territory' => (string) $user->territory_id,
        ];

        DB::transaction(function () use ($user, $role, $territory, $grade) {
            $user->forceFill(['role' => $role, 'territory_id' => $territory->id])->save();
            $this->rebuildCommitteeScopes($user, $grade, $territory);
        });

        $user->forgetTerritoryCache();

        $details = [
            'Candidature' => (string) $application->id,
            'Grade' => $grade,
            'Role technique' => $before['role'].' → '.$role->value,
            'Territoire' => $before['territory'].' → '.$territory->id,
            'Périmètre' => $this->perimeterLabel($grade, $territory),
        ];

        $this->audit($request, $actor, $user, 'Compte comité aligné sur le grade', $details);

        return $role->label().', '.$this->perimeterLabel($grade, $territory);
    }

    private function territoryOf(CommitteeApplication $application): Territory
    {
        if (! $application->territory_id) {
            throw new \DomainException("Choisissez d'abord une ville pour cette candidature.");
        }

        $territory = Territory::find($application->territory_id);

        if (! $territory) {
            throw new \DomainException('La ville choisie est introuvable.');
        }

        return $territory;
    }

    private function assertCountryFree(string $country, ?int $exceptUserId): void
    {
        $taken = DB::table('user_scopes')
            ->join('users', 'users.id', '=', 'user_scopes.user_id')
            ->where('user_scopes.scope_type', 'country')
            ->where('user_scopes.scope_value', $country)
            ->whereNull('users.suspended_at')
            ->where('users.access_source', 'committee')
            ->when($exceptUserId, fn ($q) => $q->where('users.id', '!=', $exceptUserId))
            ->exists();

        if ($taken) {
            throw new \DomainException('Un responsable de pays existe déjà pour ce pays.');
        }
    }

    /**
     * Remplace les périmètres posés par le comité. Les périmètres ajoutés à la main
     * (continent, global…) par le super admin sont conservés.
     */
    private function rebuildCommitteeScopes(User $user, string $grade, ?Territory $territory): void
    {
        $hasSource = Schema::hasColumn('user_scopes', 'source');

        DB::table('user_scopes')
            ->where('user_id', $user->id)
            ->when(
                $hasSource,
                fn ($q) => $q->where('source', 'committee'),
                // Avant la migration : seul le comité posait des périmètres « pays ».
                fn ($q) => $q->where('scope_type', 'country')
            )
            ->delete();

        if ($grade !== 'country_lead' || ! $territory) {
            return;
        }

        $row = [
            'user_id' => $user->id,
            'scope_type' => 'country',
            'scope_id' => null,
            'scope_value' => $territory->country,
            'role' => 'coordinator',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if ($hasSource) {
            $row['source'] = 'committee';
        }

        DB::table('user_scopes')->insert($row);
    }

    /** La photo fournie lors de la candidature devient la photo de profil. */
    private function importApplicationPhoto(CommitteeApplication $application, User $user): void
    {
        if (! $application->photo_path || $user->avatar_path) {
            return;
        }

        try {
            $photos = app(PhotoCollectionService::class);
            $path = $photos->committeeRoot().'/'.basename((string) $application->photo_path);

            if (! is_file($path)) {
                return;
            }

            $name = app(AvatarService::class)->save($user, $photos->fresh($path));
            $user->forceFill(['avatar_path' => $name])->save();
        } catch (\Throwable $e) {
            // La photo n'est pas bloquante pour l'ouverture du compte.
            report($e);
        }
    }

    private function perimeterLabel(string $grade, ?Territory $territory): string
    {
        if (! $territory) {
            return $grade === 'bureau' ? 'global (Bureau)' : 'pays (sans ville)';
        }

        return $grade === 'country_lead' ? 'pays '.$territory->country : 'ville '.$territory->city;
    }

    private function audit(?Request $request, User $actor, User $user, string $title, array $details): void
    {
        $audit = app(SensitiveActionService::class);

        if ($request) {
            try {
                $audit->log($request, $actor, $title, $details + ['Compte' => $user->email]);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $audit->notify($user, $title, $details + ['Par' => (string) $actor->name], $request);
    }
}
