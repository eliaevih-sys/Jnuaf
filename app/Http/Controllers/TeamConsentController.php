<?php

namespace App\Http\Controllers;

use App\Models\CommitteeApplication;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * Accord d'affichage sur la page Équipe, par lien personnel signé (envoyé par e-mail) :
 * fonctionne sans connexion, pour un membre du comité comme pour un compte sans candidature.
 */
class TeamConsentController extends Controller
{
    public const DAYS = 30;

    public static function link(string $kind, int $id): string
    {
        // Signature relative : le lien reste valide même si l'adresse du site (APP_URL, http/https) diffère.
        return url(URL::temporarySignedRoute('v2.team.consent.page', now()->addDays(self::DAYS), ['kind' => $kind, 'id' => $id], false));
    }

    public function show(Request $request, string $kind, int $id): View
    {
        [$name, $given] = $this->state($kind, $id);

        return view('v2.team-consent', [
            'name' => $name,
            'given' => $given,
            'action' => url(URL::temporarySignedRoute('v2.team.consent.save', now()->addHour(), ['kind' => $kind, 'id' => $id], false)),
        ]);
    }

    public function store(Request $request, string $kind, int $id): RedirectResponse|View
    {
        $this->state($kind, $id);
        $accept = $request->input('choice') === 'yes';
        $at = $accept ? now() : null;

        if ($kind === 'application') {
            CommitteeApplication::whereKey($id)->update(['photo_public_consent_at' => $at]);
            User::where('committee_application_id', $id)->update(['team_public_consent_at' => $at]);
        } else {
            $user = User::findOrFail($id);
            $user->forceFill(['team_public_consent_at' => $at])->save();
            if ($user->committee_application_id) {
                CommitteeApplication::whereKey($user->committee_application_id)->update(['photo_public_consent_at' => $at]);
            }
        }

        return view('v2.team-consent', ['done' => true, 'accepted' => $accept, 'name' => null, 'given' => $accept, 'action' => null]);
    }

    /** @return array{0: string, 1: bool} */
    private function state(string $kind, int $id): array
    {
        abort_unless(in_array($kind, ['application', 'account'], true), 404);

        if ($kind === 'application') {
            $a = CommitteeApplication::where('status', 'accepted')->findOrFail($id);

            return [(string) $a->full_name, $a->photo_public_consent_at !== null];
        }

        $u = User::whereNull('anonymized_at')->findOrFail($id);

        return [(string) $u->name, $u->team_public_consent_at !== null];
    }
}
