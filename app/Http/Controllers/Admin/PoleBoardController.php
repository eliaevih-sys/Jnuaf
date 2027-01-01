<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\PoleItem;
use App\Models\Prospect;
use App\Models\User;
use App\Rules\MeaningfulText;
use App\Support\PoleAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * « Mon pôle » : tableau de travail d'un pôle dans un pays (publications, besoins, sessions, établissements…).
 * Un membre voit son pôle et son pays ; il peut adresser une demande à certains autres pôles de son pays
 * (visuel à la Communication, besoin à la Logistique, aide à la Tech). Seuls les responsables suppriment.
 */
class PoleBoardController extends Controller
{
    private function poles(): array
    {
        return (array) config('jnuaf_poles.poles');
    }

    private function context(Request $request): array
    {
        $user = $request->user();
        $mine = PoleAccess::poleKey($user);
        $pole = (string) $request->query('pole', $request->input('pole', $mine ?? ($user->isAdmin() || $user->canCoordinate() ? 'communication' : '')));
        abort_unless(isset($this->poles()[$pole]), 404);
        $country = PoleAccess::country($user) ?? (string) $request->query('pays', $request->input('country', "Côte d'Ivoire"));
        abort_if($country === '', 403, 'Aucun pays n’est rattaché à votre compte : contactez le Bureau de Pilotage.');

        return [$user, $pole, $country, $mine];
    }

    public function index(Request $request): View
    {
        [$user, $pole, $country, $mine] = $this->context($request);
        $canWork = PoleAccess::canWorkOn($user, $pole, $country);
        $items = PoleItem::with(['assignee:id,name', 'author:id,name'])->where('pole', $pole)->where('country', $country)
            ->when(! $canWork, fn ($q) => $q->where('created_by', $user->id)) // simple demandeur : seulement ses demandes
            ->when($request->query('statut'), fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw("case status when 'fait' then 1 else 0 end")->orderByRaw('due_on is null')->orderBy('due_on')->latest()->get();
        abort_unless($canWork || $items->isNotEmpty() || isset($this->poles()[$pole]['requests']), 404);

        $members = User::where('territory_id', '!=', null)->get(['id', 'name', 'territory_id'])
            ->filter(fn ($u) => PoleAccess::country($u) === $country && (PoleAccess::poleKey($u) === $pole))->values();

        $todo = [];
        if ($pole === 'partenariats' && $canWork) {
            $todo['Prospects à relancer'] = Prospect::where('country', $country)->get()->filter->needsRelaunch()->count();
            $todo['Courriers à valider'] = Letter::where('country', $country)->where('status', 'pending')->count();
        }
        $todo['Tâches en retard'] = $items->filter->late()->count();

        return view('admin.poles.board', [
            'poles' => $this->poles(), 'pole' => $pole, 'def' => $this->poles()[$pole], 'country' => $country, 'mine' => $mine,
            'items' => $items, 'canWork' => $canWork, 'isLead' => PoleAccess::isLead($user) || $user->canCoordinate(),
            'members' => $members, 'todo' => $todo, 'allCountries' => PoleAccess::country($user) === null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$user, $pole, $country] = $this->context($request);
        $def = $this->poles()[$pole];
        $canWork = PoleAccess::canWorkOn($user, $pole, $country);
        $allowedTypes = $canWork ? array_keys($def['types']) : array_keys($def['requests'] ?? []);
        abort_if($allowedTypes === [], 403);

        $data = $request->validate([
            'type' => ['required', Rule::in($allowedTypes)],
            'title' => ['required', 'string', 'min:3', 'max:200', new MeaningfulText(3)],
            'details' => ['nullable', 'string', 'max:3000'],
            'channel' => ['nullable', 'string', 'max:60'],
            'quantity' => ['nullable', 'string', 'max:60'],
            'due_on' => ['nullable', 'date', 'after_or_equal:2024-01-01'],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);
        if (! $canWork) {
            $data['assignee_id'] = null;
        } elseif (! empty($data['assignee_id'])) {
            $assignee = User::find($data['assignee_id']);
            abort_unless($assignee && PoleAccess::country($assignee) === $country, 422); // jamais d'affectation hors du pays
        }
        PoleItem::create($data + ['pole' => $pole, 'country' => $country, 'status' => 'a_faire', 'created_by' => $user->id,
            'from_pole' => $canWork ? null : PoleAccess::poleKey($user)]);

        return redirect()->route('admin.poles.board', ['pole' => $pole] + ($user->isAdmin() ? ['pays' => $country] : []))->with('status', $canWork ? 'Élément ajouté.' : 'Demande envoyée au pôle.');
    }

    public function update(Request $request, PoleItem $item): RedirectResponse
    {
        $user = $request->user();
        abort_unless(PoleAccess::canWorkOn($user, $item->pole, $item->country), 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(PoleItem::STATUSES))],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'due_on' => ['nullable', 'date'],
        ]);
        if (! empty($data['assignee_id'])) {
            $assignee = User::find($data['assignee_id']);
            abort_unless($assignee && PoleAccess::country($assignee) === $item->country, 422);
        }
        $item->update($data);

        return back()->with('status', 'Mis à jour.');
    }

    public function destroy(Request $request, PoleItem $item): RedirectResponse
    {
        $user = $request->user();
        abort_unless(PoleAccess::canWorkOn($user, $item->pole, $item->country) && (PoleAccess::isLead($user) || $user->canCoordinate() || $item->created_by === $user->id), 403);
        $item->delete();

        return back()->with('status', 'Élément supprimé.');
    }
}
