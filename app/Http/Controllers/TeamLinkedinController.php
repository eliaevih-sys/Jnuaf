<?php

namespace App\Http\Controllers;

use App\Models\CommitteeApplication;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/** Lien LinkedIn renseigné par la personne elle-même, via un lien personnel signé (sans connexion). */
class TeamLinkedinController extends Controller
{
    public const DAYS = 30;

    public static function link(string $kind, int $id): string
    {
        return url(URL::temporarySignedRoute('v2.team.linkedin.page', now()->addDays(self::DAYS), ['kind' => $kind, 'id' => $id], false));
    }

    public function show(Request $request, string $kind, int $id): View
    {
        [$name, $current] = $this->state($kind, $id);

        return view('v2.team-linkedin', [
            'name' => $name,
            'current' => $current,
            'action' => url(URL::temporarySignedRoute('v2.team.linkedin.save', now()->addHour(), ['kind' => $kind, 'id' => $id], false)),
        ]);
    }

    public function store(Request $request, string $kind, int $id): View
    {
        [$name] = $this->state($kind, $id);
        $data = $request->validate(
            ['linkedin' => ['required', 'url', 'max:255', 'regex:#^https?://([a-z]{2,3}\.)?linkedin\.com/(in|pub|company)/#i']],
            ['linkedin.regex' => 'Collez l’adresse de votre profil, par exemple https://www.linkedin.com/in/votre-nom', 'linkedin.required' => 'Collez l’adresse de votre profil LinkedIn.', 'linkedin.url' => 'Adresse attendue : https://www.linkedin.com/in/votre-nom']
        );
        $url = trim($data['linkedin']);
        if ($kind === 'application') {
            CommitteeApplication::whereKey($id)->update(['linkedin' => $url]);
            User::where('committee_application_id', $id)->update(['linkedin' => $url]);
        } else {
            $user = User::findOrFail($id);
            $user->forceFill(['linkedin' => $url])->save();
            if ($user->committee_application_id) {
                CommitteeApplication::whereKey($user->committee_application_id)->update(['linkedin' => $url]);
            }
        }

        return view('v2.team-linkedin', ['done' => true, 'name' => $name, 'current' => $url, 'action' => null]);
    }

    /** @return array{0: string, 1: ?string} */
    private function state(string $kind, int $id): array
    {
        abort_unless(in_array($kind, ['application', 'account'], true), 404);
        if ($kind === 'application') {
            $a = CommitteeApplication::where('status', 'accepted')->findOrFail($id);

            return [(string) $a->full_name, $a->linkedin ?: User::where('committee_application_id', $a->id)->value('linkedin')];
        }
        $u = User::whereNull('anonymized_at')->whereNull('suspended_at')->findOrFail($id);

        return [(string) $u->name, $u->linkedin];
    }
}
