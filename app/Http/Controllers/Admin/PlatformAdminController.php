<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InterventionRequest;
use App\Models\SurveyResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Lot 39 : demandes d'intervention et résultats du questionnaire de satisfaction. */
class PlatformAdminController extends Controller
{
    public function interventions(Request $request): View
    {
        $items = InterventionRequest::when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.content.interventions', ['items' => $items]);
    }

    public function updateIntervention(Request $request, InterventionRequest $intervention): RedirectResponse
    {
        $d = $request->validate(['status' => ['required', Rule::in(array_keys(InterventionRequest::STATUSES))], 'notes' => ['nullable', 'string', 'max:3000']]);
        $intervention->update($d);

        return back()->with('status', 'Demande mise à jour.');
    }

    public function surveys(): View
    {
        $all = SurveyResponse::with('registration.territory')->latest()->get();
        $n = $all->count();
        $promoters = $all->where('score', '>=', 9)->count();
        $detractors = $all->where('score', '<=', 6)->count();

        return view('admin.content.surveys', [
            'responses' => $all->take(200), 'n' => $n,
            'avg' => $n ? round($all->avg('score'), 1) : null,
            'nps' => $n ? (int) round(($promoters - $detractors) * 100 / $n) : null,
            'return' => $n ? (int) round($all->where('would_return', true)->count() * 100 / $n) : null,
        ]);
    }
}
