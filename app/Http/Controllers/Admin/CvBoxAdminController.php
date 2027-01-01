<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CvSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Boîte à CV VIP côté Bureau de Pilotage : tri, téléchargement, export pour un partenaire. */
class CvBoxAdminController extends Controller
{
    private function guard(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 404);
    }

    private function filtered(Request $request)
    {
        return CvSubmission::query()
            ->when($request->filled('box'), fn ($q) => $q->where('box', $request->string('box')))
            ->when($request->filled('seeking'), fn ($q) => $q->where('seeking', $request->string('seeking')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('country'), fn ($q) => $q->where('country', $request->string('country')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(fn ($w) => $w->where('full_name', 'like', $term)->orWhere('field', 'like', $term)->orWhere('city', 'like', $term));
            })
            ->latest();
    }

    public function index(Request $request): View
    {
        $this->guard($request);

        return view('admin.cvbox.index', [
            'items' => $this->filtered($request)->paginate(30)->withQueryString(),
            'shares' => \App\Models\PartnerShare::where('status', 'active')->orderBy('name')->get(['id', 'name', 'email', 'expires_at']),
            'accesses' => \App\Models\PartnerCvAccess::with('share:id,name,email,status')->get(),
        ]);
    }

    public function download(Request $request, CvSubmission $cv): BinaryFileResponse
    {
        $this->guard($request);
        abort_unless(is_file($cv->filePath()), 404);

        return response()->download($cv->filePath(), 'CV - '.$cv->full_name.'.pdf', ['Content-Type' => 'application/pdf']);
    }

    public function update(Request $request, CvSubmission $cv): RedirectResponse
    {
        $this->guard($request);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(CvSubmission::STATUSES))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $cv->update($data);

        return back()->with('status', 'Fiche mise à jour : '.$cv->full_name.'.');
    }

    public function destroy(Request $request, CvSubmission $cv): RedirectResponse
    {
        $this->guard($request);
        if (is_file($cv->filePath())) {
            @unlink($cv->filePath());
        }
        $cv->delete();

        return back()->with('status', 'CV supprimé définitivement.');
    }

    /** Liste (sans les fichiers) des CV filtrés, à joindre à un envoi partenaire. */
    public function export(Request $request): StreamedResponse
    {
        $this->guard($request);
        $rows = $this->filtered($request)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Nom', 'Email', 'Téléphone', 'Pays', 'Ville', 'Niveau', 'Domaine', 'Recherche', 'LinkedIn', 'Statut', 'Déposé le'], ';');
            foreach ($rows as $r) {
                fputcsv($out, [$r->full_name, $r->email, $r->phone, $r->country, $r->city, $r->level, $r->field, CvSubmission::SEEKING[$r->seeking] ?? $r->seeking, $r->linkedin, CvSubmission::STATUSES[$r->status] ?? $r->status, $r->created_at?->format('d/m/Y')], ';');
            }
            fclose($out);
        }, 'boite-a-cv-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Ouvre (ou met à jour) l'accès d'un espace partenaire à la Boîte VIP, éventuellement limité à certains pays. */
    public function grant(Request $request): RedirectResponse
    {
        $this->guard($request);
        $data = $request->validate([
            'partner_share_id' => ['required', 'integer', 'exists:partner_shares,id'],
            'countries' => ['nullable', 'array'],
            'countries.*' => [Rule::in(config('jnuaf.committee.countries'))],
        ]);
        \App\Models\PartnerCvAccess::updateOrCreate(['partner_share_id' => $data['partner_share_id']], [
            'countries' => array_values($data['countries'] ?? []) ?: null,
            'granted_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Accès à la Boîte VIP enregistré.');
    }

    public function revoke(Request $request, \App\Models\PartnerCvAccess $access): RedirectResponse
    {
        $this->guard($request);
        $access->delete();

        return back()->with('status', 'Accès retiré.');
    }
}
