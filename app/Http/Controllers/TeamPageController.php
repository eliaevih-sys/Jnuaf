<?php



namespace App\Http\Controllers;



use App\Enums\ApplicationStatus;

use App\Models\CommitteeApplication;

use App\Models\Territory;
use App\Models\User;

use App\Services\PhotoCollectionService;

use Illuminate\Database\Eloquent\Builder;

use Illuminate\Http\Response;

use Illuminate\View\View;

use Symfony\Component\HttpFoundation\BinaryFileResponse;



class TeamPageController extends Controller

{

    /** Membres du comité affichables : candidature retenue, photo présente et accord d'affichage public. */
    public static function eligible(): Builder
    {
        return CommitteeApplication::query()
            ->where('status', ApplicationStatus::Accepted->value)
            ->whereNotNull('photo_public_consent_at')
            ->whereNotNull('photo_path');
    }

    /** Comptes sans candidature (Bureau, comptes invités) affichables : actifs, avec photo de profil et accord. */
    public static function eligibleAccounts(): Builder
    {
        return User::query()
            ->whereNull('committee_application_id')
            ->whereNull('suspended_at')
            ->whereNull('anonymized_at')
            ->whereNotNull('avatar_path')
            ->whereNotNull('team_public_consent_at');
    }

    /** Libellé du pôle (référentiel des pôles), à défaut le texte saisi. */
    private static function poleLabel(string $raw): string
    {
        $l = mb_strtolower($raw);
        foreach ((array) config('jnuaf_poles.poles') as $def) {
            foreach ($def['match'] as $w) {
                if ($w !== '' && str_contains($l, $w)) {
                    return $def['label'];
                }
            }
        }
        if (str_contains($l, 'point focal') || str_contains($l, 'délégation') || str_contains($l, 'delegation')) {
            return 'Points focaux & délégations territoriales';
        }

        return $raw !== '' ? $raw : 'Comité d’organisation';
    }

    /**
     * Page Équipe : Comité de direction, puis Responsables pays & villes, puis chaque pôle (responsable puis membres).
     * Les règles sont dans App\Support\TeamDirectory et se pilotent depuis « Grades du comité » (grade, pôle, ville).
     * Le compte technique « Bureau de Pilotage » n'est jamais affiché.
     */
    public function index(): View
    {
        return view('v2.team', ['groups' => \App\Support\TeamDirectory::group(self::people())]);
    }

    /** Toutes les fiches affichables (utilisé aussi par l'aperçu de « Grades du comité »). */
    public static function people(): array
    {
        $territories = Territory::all()->keyBy('id');
        $people = [];

        foreach (self::eligible()->get() as $m) {
            $linked = User::where('committee_application_id', $m->id)->first();
            if ($linked && $linked->isSuperAdmin()) {
                continue;
            }
            $people[] = \App\Support\TeamDirectory::forApplication($m, $linked, $territories) + [
                'kind' => 'application', 'id' => $m->id, 'name' => (string) $m->full_name,
                'linkedin' => $linked?->linkedin ?: $m->linkedin,
                'v' => substr(md5((string) $m->photo_path), 0, 8), 'photo' => true,
            ];
        }
        foreach (self::eligibleAccounts()->get() as $u) {
            if ($u->isSuperAdmin() || mb_strtolower(trim($u->name)) === 'bureau de pilotage') {
                continue; // compte technique : jamais public
            }
            $people[] = \App\Support\TeamDirectory::forAccount($u, $territories) + [
                'kind' => 'account', 'id' => $u->id, 'name' => (string) $u->name,
                'linkedin' => $u->linkedin,
                'v' => substr(md5((string) $u->avatar_path), 0, 8), 'photo' => true,
            ];
        }

        return $people;
    }

    public function photo(int $application, string $v): BinaryFileResponse|Response
    {
        $member = self::eligible()->whereKey($application)->first();
        abort_unless($member, 404);
        $path = app(PhotoCollectionService::class)->committeeRoot().'/'.basename((string) $member->photo_path);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Photo de profil d'un compte affiché sur la page Équipe (accord donné dans « Mon profil »). */
    public function accountPhoto(int $user, string $v): BinaryFileResponse|Response
    {
        $account = self::eligibleAccounts()->whereKey($user)->first();
        abort_unless($account, 404);
        $path = app(\App\Services\AvatarService::class)->path($account->avatar_path);
        abort_unless($path !== null && is_file($path), 404);

        return response()->file($path, [
            'Cache-Control' => 'public, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
