<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\Registration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckinController extends Controller
{
    public function index(Request $request): View
    {
        $recent = Registration::currentEdition()->visibleTo($request->user())
            ->whereNotNull('checked_in_at')->with('territory')
            ->orderByDesc('checked_in_at')->limit(15)->get();

        // Lot 35 : liste filtrable des inscrit(e)s, avec sélection et actions en masse.
        $user = $request->user();
        $list = Registration::currentEdition()->visibleTo($user)->with('territory')
            ->where('status', \App\Enums\RegistrationStatus::Confirmed)
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.$request->string('q')->trim().'%';
                $q->where(fn ($w) => $w->where('last_name', 'like', $t)->orWhere('first_name', 'like', $t)->orWhere('badge_code', 'like', $t));
            })
            ->when($request->filled('territory') && $user->canAccessTerritory($request->integer('territory')), fn ($q) => $q->where('territory_id', $request->integer('territory')))
            ->when($request->filled('profile'), fn ($q) => $q->where('profile', $request->string('profile')))
            ->when($request->input('presence') === 'present', fn ($q) => $q->whereNotNull('checked_in_at'))
            ->when($request->input('presence') === 'absent', fn ($q) => $q->whereNull('checked_in_at'))
            ->orderByRaw('checked_in_at is null')->orderBy('last_name')->paginate(50)->withQueryString();
        $ids = $user->visibleTerritoryIds();

        return view('admin.checkin.index', [
            'recent' => $recent, 'list' => $list,
            'territories' => $ids === null ? \App\Models\Territory::active()->get() : \App\Models\Territory::whereIn('id', $ids)->get(),
            'profiles' => \App\Enums\Profile::options(),
            'filters' => $request->only(['q', 'territory', 'profile', 'presence']),
        ]);
    }

    /** Lot 35 : pointage manuel, annulation du pointage ou attestation, pour la sélection. */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', \Illuminate\Validation\Rule::in(['checkin', 'undo', 'attestation'])],
            'ids' => ['required', 'array', 'min:1', 'max:100'], 'ids.*' => ['integer'],
        ]);
        abort_if($data['action'] === 'attestation' && ! $request->user()->isAdmin(), 403);
        $done = 0;
        foreach (Registration::currentEdition()->visibleTo($request->user())->whereIn('id', $data['ids'])->where('status', \App\Enums\RegistrationStatus::Confirmed)->get() as $r) {
            if ($data['action'] === 'checkin' && ! $r->checked_in_at) {
                $r->forceFill(['checked_in_at' => now(), 'checked_in_by' => $request->user()->id])->save();
                $done++;
            } elseif ($data['action'] === 'undo' && $r->checked_in_at && ! $r->attestation_sent_at) {
                $r->forceFill(['checked_in_at' => null, 'checked_in_by' => null])->save();
                $done++;
            } elseif ($data['action'] === 'attestation' && $r->checked_in_at) {
                try {
                    \Illuminate\Support\Facades\Mail::to($r->email)->send(new \App\Mail\AttestationAvailable($r));
                    $r->forceFill(['attestation_sent_at' => now()])->save();
                    $done++;
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }
        $label = ['checkin' => 'personne(s) pointée(s)', 'undo' => 'pointage(s) annulé(s)', 'attestation' => 'attestation(s) envoyée(s)'][$data['action']];

        return back()->with('status', $done.' '.$label.'.');
    }

    /** Ouvert directement par un téléphone qui scanne le QR code du badge. */
    public function token(Request $request, string $token): View
    {
        $registration = Registration::where('qr_token', $token)->with('territory')->first();

        return view('admin.checkin.result', $this->evaluate($request, $registration));
    }

    /**
     * Pointage : accepte le contenu du QR (URL ou jeton) ou le code imprimé sur le badge.
     * Répond en JSON pour le scanner caméra, sinon redirige.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $input = trim((string) $request->validate(['code' => ['required', 'string', 'max:255']])['code']);

        // Le QR encode l'URL de pointage : on en extrait le jeton final.
        $token = str_contains($input, '/') ? basename(parse_url($input, PHP_URL_PATH) ?: $input) : $input;

        $registration = Registration::where('qr_token', $token)
            ->orWhere('badge_code', strtoupper($input))
            ->with('territory')->first();

        $result = $this->evaluate($request, $registration);

        if ($result['state'] === 'ok') {
            $registration->forceFill(['checked_in_at' => now(), 'checked_in_by' => $request->user()->id])->save();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'state' => $result['state'],
                'message' => $result['message'],
                'name' => $registration?->fullName(),
                'profile' => $registration?->profile->label(),
                'territory' => $registration?->territory?->city,
                'badge' => $registration?->badge_code,
                'accessibility' => $registration?->accessibility_needs,
            ], $result['state'] === 'ok' ? 200 : 422);
        }

        return redirect()->route('admin.checkin.index')->with('checkin', $result + [
            'name' => $registration?->fullName(),
            'badge' => $registration?->badge_code,
        ]);
    }

    /** @return array{state: string, message: string, registration: ?Registration} */
    private function evaluate(Request $request, ?Registration $registration): array
    {
        $user = $request->user();

        [$state, $message] = match (true) {
            $registration === null => ['unknown', 'Badge inconnu.'],
            ($registration->edition !== (string) config('jnuaf.edition') && ! $registration->isEventOnly()) => ['invalid', 'Badge d\'une autre édition.'],
            ! $user->canAccessTerritory($registration->territory_id) => ['invalid', 'Badge rattaché au territoire de '.($registration->territory?->city ?? 'un autre territoire').'.'],
            $registration->isCancelled() => ['invalid', 'Inscription annulée.'],
            $registration->status === RegistrationStatus::Waitlisted => ['invalid', 'Sur liste d\'attente : aucune place confirmée.'],
            in_array($registration->status, [RegistrationStatus::Pending, RegistrationStatus::Rejected], true) => ['invalid', 'Candidature non validée : pas de badge.'],
            $registration->anonymized_at !== null => ['invalid', 'Badge expiré.'],
            $registration->checked_in_at !== null => ['already', 'Déjà entrée à '.$registration->checked_in_at->format('H:i').'.'],
            default => ['ok', 'Entrée validée.'],
        };

        return compact('state', 'message', 'registration');
    }
}
