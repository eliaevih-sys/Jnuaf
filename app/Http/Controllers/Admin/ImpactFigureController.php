<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImpactFigure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Lot 38 : chiffres d'impact (valeur, période, source, date de vérification), publiés un par un. */
class ImpactFigureController extends Controller
{
    public function index(): View
    {
        return view('admin.impact.index', ['figures' => ImpactFigure::orderBy('position')->orderBy('id')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        ImpactFigure::create($this->data($request));

        return back()->with('status', 'Chiffre ajouté (non publié tant que vous ne cochez pas « Publier »).');
    }

    public function update(Request $request, ImpactFigure $figure): RedirectResponse
    {
        $figure->update($this->data($request));

        return back()->with('status', 'Chiffre mis à jour.');
    }

    public function destroy(ImpactFigure $figure): RedirectResponse
    {
        $figure->delete();

        return back()->with('status', 'Chiffre supprimé.');
    }

    private function data(Request $request): array
    {
        $d = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'value' => ['required', 'string', 'max:40', 'regex:/^[0-9 +.,%kK×x\x{00A0}\-]+$/u'],
            'period' => ['nullable', 'string', 'max:80'],
            'source' => ['required', 'string', 'min:3', 'max:200'],
            'verified_at' => ['required', 'date', 'before_or_equal:today'],
            'icon' => ['nullable', 'string', 'max:16'],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], ['value.regex' => 'La valeur ne contient que des chiffres (ex. 1 200, 300+, 85 %).', 'source.required' => 'Indiquez la source : aucun chiffre sans source.']);
        $d['position'] = (int) ($d['position'] ?? 0);
        $d['is_published'] = $request->boolean('is_published');

        return $d;
    }
}
