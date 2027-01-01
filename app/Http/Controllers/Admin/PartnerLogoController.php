<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PartnerLogoSubmission;
use App\Models\SponsorLogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Logos déposés par les partenaires : aperçu, publication en un clic dans « Ils nous soutiennent », refus. */
class PartnerLogoController extends Controller
{
    private function guard(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 404);
    }

    public function index(Request $request): View
    {
        $this->guard($request);

        return view('admin.partner-logos.index', ['items' => PartnerLogoSubmission::with('share:id,name,email')->latest()->limit(100)->get()]);
    }

    public function show(Request $request, PartnerLogoSubmission $submission): BinaryFileResponse
    {
        $this->guard($request);
        abort_unless(is_file($submission->path()), 404);

        return response()->file($submission->path(), ['Content-Type' => $submission->mime, 'Cache-Control' => 'no-store']);
    }

    public function publish(Request $request, PartnerLogoSubmission $submission): RedirectResponse
    {
        $this->guard($request);
        abort_unless($submission->status === 'pending' && is_file($submission->path()), 409);
        $ext = ['image/png' => 'png', 'image/webp' => 'webp'][$submission->mime] ?? 'jpg';
        $name = Str::lower(Str::random(24)).'.'.$ext;
        Storage::disk('local')->put('sponsors/'.$name, (string) file_get_contents($submission->path()));
        $logo = SponsorLogo::create([
            'name' => $submission->name, 'url' => $submission->url, 'category' => 'partner',
            'path' => $name, 'mime' => $submission->mime, 'position' => (int) SponsorLogo::max('position') + 1, 'is_active' => true,
        ]);
        $submission->update(['status' => 'published', 'sponsor_logo_id' => $logo->id]);
        Cache::forget('site_figures');

        return back()->with('status', 'Logo de '.$submission->name.' publié dans « Ils nous soutiennent ».');
    }

    public function reject(Request $request, PartnerLogoSubmission $submission): RedirectResponse
    {
        $this->guard($request);
        $submission->update(['status' => 'rejected']);

        return back()->with('status', 'Logo refusé : le partenaire peut en déposer un autre depuis son espace.');
    }
}
