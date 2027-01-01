<?php

namespace App\Http\Controllers;

use App\Mail\AdminAlert;
use App\Models\ContentItem;
use App\Models\InterventionRequest;
use App\Models\MentorRequest;
use App\Models\Registration;
use App\Models\SurveyResponse;
use App\Rules\PersonName;
use App\Services\AdminNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lot 39 : pages de la plateforme (agenda, ressources, témoignages, presse, mentorat, kit campus, « Ma route », English),
 * formulaires associés (demande d'intervention, mise en relation mentor), questionnaire de satisfaction,
 * autorisation parentale. Chaque page est masquée tant qu'elle n'est pas publiée dans Admin → Pages.
 */
class PlatformController extends Controller
{
    public function agenda(Request $request): View
    {
        $events = collect();
        try {
            $events = DB::table('events as e')->leftJoin('territories as t', 't.id', '=', 'e.territory_id')
                ->where('e.is_published', 1)->where('e.starts_at', '>=', now()->startOfDay())
                ->orderBy('e.starts_at')->get(['e.*', 't.city as t_city', 't.country as t_country']);
        } catch (\Throwable) {
        }
        $countries = $events->pluck('t_country')->filter()->unique()->sort()->values();
        $types = $events->pluck('type')->filter()->unique()->values();

        return view('v2.agenda', compact('events', 'countries', 'types'));
    }

    public function listing(string $type): View
    {
        $cfg = config('jnuaf_content.'.$type);
        abort_unless($cfg, 404);
        $items = ContentItem::published($type);

        return view('v2.content-'.$type, ['items' => $items, 'cfg' => $cfg, 'categories' => $items->pluck('category')->filter()->unique()->values()]);
    }

    public function file(ContentItem $item): Response
    {
        abort_unless($item->is_published && $item->file_path && Storage::disk('local')->exists($item->file_path), 404);
        $ext = pathinfo($item->file_path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($item->file_path, \Illuminate\Support\Str::slug($item->title).'.'.$ext, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function storeIntervention(Request $request, AdminNotifier $notifier): RedirectResponse
    {
        $d = $request->validate([
            'school' => ['required', 'string', 'min:2', 'max:160'],
            'school_type' => ['required', Rule::in(array_keys(InterventionRequest::TYPES))],
            'city' => ['required', 'string', 'max:80'],
            'country' => ['required', 'string', 'max:60'],
            'contact_name' => ['required', 'string', 'min:3', 'max:120', new PersonName],
            'contact_role' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'phone' => ['nullable', 'regex:/^\+?[0-9 ().-]{8,20}$/'],
            'audience_size' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'wished_period' => ['nullable', 'string', 'max:120'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
            'consent' => ['accepted'],
            'website' => ['prohibited'],
        ]);
        $r = InterventionRequest::create(collect($d)->except(['consent', 'website'])->all() + ['consented_at' => now(), 'status' => 'new']);
        // Lot 41 : l'alerte ne doit jamais faire échouer la demande déjà enregistrée (page d'erreur signalée en production).
        try {
        $territory = \App\Models\Territory::where('city', $d['city'])->value('id');
        $notifier->sendWithLocal(new AdminAlert(
            title: 'demande d’intervention : '.$d['school'],
            intro: 'Un établissement demande une intervention de la JNUAF (Tournée du Numérique).',
            details: ['Établissement' => $d['school'].' ('.InterventionRequest::TYPES[$d['school_type']].')', 'Lieu' => $d['city'].', '.$d['country'],
                'Contact' => $d['contact_name'].' · '.$d['email'], 'Public' => ! empty($d['audience_size']) ? $d['audience_size'].' élèves' : null, 'Période souhaitée' => $d['wished_period'] ?? null],
            url: route('admin.interventions.index'), action: 'Voir la demande',
        ), $territory ? (int) $territory : null, $d['country']);
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->to(route('v2.campus').'#demande')->with('intervention_ok', $r->school);
    }

    public function storeMentorRequest(Request $request, ContentItem $item, AdminNotifier $notifier): RedirectResponse
    {
        abort_unless($item->type === 'mentor' && $item->is_published, 404);
        $d = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120', new PersonName],
            'email' => ['required', 'email:rfc', 'max:150'],
            'profile' => ['required', Rule::in(['Lycéenne', 'Étudiante', 'Jeune diplômée', 'En reconversion', 'Professionnelle'])],
            'message' => ['required', 'string', 'min:20', 'max:2000'],
            'consent' => ['accepted'],
            'website' => ['prohibited'],
        ]);
        MentorRequest::create(['content_item_id' => $item->id, 'name' => $d['name'], 'email' => $d['email'], 'profile' => $d['profile'], 'message' => $d['message'], 'consented_at' => now()]);
        try {
        $notifier->send(new AdminAlert(
            title: 'demande de mentorat',
            intro: 'Quelqu’un souhaite être mis(e) en relation avec une mentor. Vérifiez la demande avant de la transmettre.',
            details: ['Mentor' => $item->title, 'Demandeur' => $d['name'].' · '.$d['email'].' · '.$d['profile'], 'Message' => \Illuminate\Support\Str::limit($d['message'], 300)],
            url: route('admin.content.index', 'mentor'), action: 'Voir les demandes',
        ));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->to(route('v2.mentors'))->with('mentor_ok', $item->title);
    }

    // ---- Questionnaire de satisfaction (lien personnel signé envoyé après l'événement) ----

    public function survey(Request $request, Registration $registration): View
    {
        abort_unless($request->hasValidSignature(), 403);

        return view('v2.survey', ['registration' => $registration, 'done' => SurveyResponse::where('registration_id', $registration->id)->exists()]);
    }

    public function storeSurvey(Request $request, Registration $registration): RedirectResponse
    {
        abort_unless($request->hasValidSignature(), 403);
        $d = $request->validate([
            'score' => ['required', 'integer', 'min:0', 'max:10'],
            'would_return' => ['nullable', 'boolean'],
            'liked' => ['nullable', 'string', 'max:2000'],
            'improve' => ['nullable', 'string', 'max:2000'],
        ]);
        SurveyResponse::updateOrCreate(['registration_id' => $registration->id], $d);

        return back()->with('survey_ok', true);
    }

    // ---- Autorisation parentale (inscription d'une personne de moins de 15 ans) ----

    public function parentConsent(Request $request, string $token): View
    {
        $r = Registration::where('parent_token_hash', hash('sha256', $token))->firstOrFail();

        return view('v2.parent-consent', ['registration' => $r, 'token' => $token, 'done' => (bool) $r->parent_consent_at]);
    }

    public function storeParentConsent(Request $request, string $token, \App\Services\RegistrationService $service): RedirectResponse
    {
        $r = Registration::where('parent_token_hash', hash('sha256', $token))->firstOrFail();
        $request->validate(['agree' => ['accepted'], 'parent_name' => ['required', 'string', 'min:3', 'max:120', new PersonName]]);
        if (! $r->parent_consent_at) {
            $r->forceFill(['parent_consent_at' => now(), 'parent_name' => $request->string('parent_name')->trim()->toString()])->save();
            if ($r->status === \App\Enums\RegistrationStatus::Pending && $r->profile === \App\Enums\Profile::Participante) {
                $service->changeStatus($r, \App\Enums\RegistrationStatus::Confirmed);
            }
        }

        return back()->with('parent_ok', true);
    }
}
