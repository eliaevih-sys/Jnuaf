<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Prospect;
use App\Models\User;
use App\Rules\MeaningfulText;
use App\Support\PoleAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Prospection du pôle Partenariats : entreprises à démarcher, cloisonnées par pays. */
class ProspectController extends Controller
{
    private function guard(Request $request): array
    {
        $user = $request->user();
        abort_unless(PoleAccess::inPole($user, PoleAccess::PARTNERSHIPS), 404);
        $country = PoleAccess::country($user) ?? (string) $request->query('pays', $request->input('country', 'France'));
        abort_if($country === '', 403, 'Aucun pays n’est rattaché à votre compte.');

        return [$user, $country];
    }

    private function own(Request $request, Prospect $prospect): User
    {
        [$user] = $this->guard($request);
        $country = PoleAccess::country($user);
        abort_unless($country === null || $prospect->country === $country, 404);

        return $user;
    }

    public function index(Request $request): View
    {
        [$user, $country] = $this->guard($request);
        $q = Prospect::with('owner:id,name')->withCount('letters')->where('country', $country)
            ->when($request->query('statut'), fn ($w, $s) => $w->where('status', $s))
            ->when($request->boolean('prioritaires'), fn ($w) => $w->where('priority', true))
            ->when($request->query('q'), fn ($w, $t) => $w->where(fn ($x) => $x->where('company', 'like', "%$t%")->orWhere('sector', 'like', "%$t%")))
            ->orderByDesc('priority')->orderBy('company');
        $all = $q->get();
        if ($request->boolean('a_relancer')) {
            $all = $all->filter->needsRelaunch()->values();
        }

        return view('admin.prospects.index', ['prospects' => $all, 'country' => $country, 'allCountries' => PoleAccess::country($user) === null,
            'counts' => Prospect::where('country', $country)->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status'),
            'members' => User::whereNotNull('territory_id')->get(['id', 'name', 'territory_id'])->filter(fn ($u) => PoleAccess::country($u) === $country && PoleAccess::inPole($u, PoleAccess::PARTNERSHIPS))->values()]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$user, $country] = $this->guard($request);
        $data = $request->validate([
            'company' => ['required', 'string', 'min:2', 'max:150', new MeaningfulText, Rule::unique('prospects')->where('country', $country)],
            'sector' => ['nullable', 'string', 'max:100'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'contact_email' => ['nullable', 'email:rfc', 'max:190'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'url', 'max:255'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ], ['company.unique' => 'Cette entreprise est déjà dans la prospection de ce pays.']);
        Prospect::create($data + ['country' => $country, 'owner_id' => $user->id, 'status' => 'a_contacter', 'source' => 'manuel']);

        return back()->with('status', 'Entreprise ajoutée à la prospection.');
    }

    public function update(Request $request, Prospect $prospect): RedirectResponse
    {
        $user = $this->own($request, $prospect);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Prospect::STATUSES))],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'contact_email' => ['nullable', 'email:rfc', 'max:190'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'next_action_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);
        if (! empty($data['owner_id'])) {
            $owner = User::find($data['owner_id']);
            abort_unless($owner && PoleAccess::country($owner) === $prospect->country, 422);
        }
        if (in_array($data['status'], ['contacte', 'relance', 'discussion'], true) && $data['status'] !== $prospect->status) {
            $data['last_contact_at'] = now();
        }
        $prospect->update($data);

        return back()->with('status', $prospect->company.' : fiche mise à jour.');
    }

    public function destroy(Request $request, Prospect $prospect): RedirectResponse
    {
        $user = $this->own($request, $prospect);
        abort_unless(PoleAccess::isLead($user), 403);
        abort_if($prospect->letters()->exists(), 409, 'Des courriers sont liés à cette entreprise : passez-la plutôt en « Refus ».');
        $prospect->delete();

        return back()->with('status', 'Entreprise retirée de la prospection.');
    }
}
