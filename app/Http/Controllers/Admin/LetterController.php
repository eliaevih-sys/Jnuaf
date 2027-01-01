<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\LetterMail;
use App\Models\Letter;
use App\Models\User;
use App\Rules\MeaningfulText;
use App\Rules\PersonName;
use App\Support\LetterTemplates;
use App\Support\PoleAccess;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Courriers du pôle Partenariats & Sponsoring.
 * Cloisonnement strict : un membre ne voit et n'envoie que les courriers de SON pays.
 * Un membre rédige et soumet ; un responsable (responsable de pôle, Bureau, admin) valide et envoie.
 */
class LetterController extends Controller
{
    public const DAILY_LIMIT = 40; // envois par pays et par jour (boîte team@ partagée)

    private function guard(Request $request): User
    {
        $user = $request->user();
        abort_unless(PoleAccess::inPole($user, PoleAccess::PARTNERSHIPS), 404);
        abort_if(! $user->isAdmin() && PoleAccess::country($user) === '', 403, 'Aucun pays n’est rattaché à votre compte : contactez le Bureau de Pilotage.');

        return $user;
    }

    private function authorizeLetter(User $user, Letter $letter, bool $write = false): void
    {
        $country = PoleAccess::country($user);
        abort_unless($country === null || $letter->country === $country, 404);
        if ($write && ! PoleAccess::isLead($user)) {
            abort_unless($letter->user_id === $user->id, 403);
        }
    }

    public function index(Request $request): View
    {
        $user = $this->guard($request);
        $country = PoleAccess::country($user);
        $q = Letter::with('author:id,name')->when($country !== null, fn ($w) => $w->where('country', $country));
        if (! PoleAccess::isLead($user)) {
            $q->where('user_id', $user->id);
        }

        return view('admin.letters.index', [
            'letters' => $q->when($request->filled('status'), fn ($w) => $w->where('status', $request->string('status')))->latest()->paginate(25)->withQueryString(),
            'pending' => PoleAccess::isLead($user) ? Letter::where('status', 'pending')->when($country !== null, fn ($w) => $w->where('country', $country))->count() : 0,
            'isLead' => PoleAccess::isLead($user),
            'country' => $country,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $this->guard($request);
        $prospect = null;
        if ($request->filled('prospect')) {
            $prospect = \App\Models\Prospect::find((int) $request->query('prospect'));
            $country = PoleAccess::country($user);
            abort_unless($prospect && ($country === null || $prospect->country === $country), 404);
        }

        return view('admin.letters.create', ['country' => PoleAccess::country($user), 'prospect' => $prospect]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->guard($request);
        $country = PoleAccess::country($user);
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(Letter::KINDS))],
            'audience' => ['required', Rule::in(array_keys(Letter::AUDIENCES))],
            'request_type' => ['nullable', Rule::requiredIf($request->input('kind') === 'demande'), Rule::in(array_keys(Letter::REQUEST_TYPES))],
            'civility' => ['nullable', Rule::in(['Madame', 'Monsieur', 'Maître', 'Docteur', 'Professeur'])],
            'recipient_name' => ['required', 'string', 'min:2', 'max:150', new PersonName],
            'recipient_title' => ['nullable', 'string', 'max:150', new MeaningfulText],
            'recipient_org' => [Rule::requiredIf(in_array($request->input('audience'), ['entreprise', 'institution'], true)), 'nullable', 'string', 'max:150', new MeaningfulText],
            'recipient_email' => ['required', 'email:rfc', 'max:190'],
            'topic' => ['nullable', 'string', 'max:200', new MeaningfulText(3)],
            'amount' => ['nullable', 'string', 'max:80'],
            'country' => [Rule::requiredIf($country === null), 'nullable', Rule::in(config('jnuaf.committee.countries'))],
            'prospect_id' => ['nullable', 'integer', 'exists:prospects,id'],
        ]);
        if (! empty($data['prospect_id'])) {
            $p = \App\Models\Prospect::find($data['prospect_id']);
            abort_unless($country === null || $p->country === $country, 404);
            $country ??= $p->country;
        }
        $country ??= $data['country'];
        if ($data['kind'] === 'invitation') {
            $data['request_type'] = null;
        }
        $texts = LetterTemplates::draft($data, $country, $user);
        $letter = Letter::create(collect($data)->except('country')->all() + $texts + ['user_id' => $user->id, 'country' => $country, 'status' => 'draft', 'recipient_email' => mb_strtolower($data['recipient_email'])]);

        return redirect()->route('admin.letters.show', $letter)->with('status', 'Brouillon créé : relisez l’e-mail et la lettre, puis vérifiez l’aperçu.');
    }

    public function show(Request $request, Letter $letter): View
    {
        $user = $this->guard($request);
        $this->authorizeLetter($user, $letter);

        return view('admin.letters.show', ['letter' => $letter, 'isLead' => PoleAccess::isLead($user), 'canEdit' => $letter->editable() && (PoleAccess::isLead($user) || $letter->user_id === $user->id), 'sign' => LetterTemplates::signature($letter->author ?? $user, $letter->country)]);
    }

    public function update(Request $request, Letter $letter): RedirectResponse
    {
        $user = $this->guard($request);
        $this->authorizeLetter($user, $letter, true);
        abort_unless($letter->editable(), 409);
        $data = $request->validate([
            'subject' => ['required', 'string', 'min:5', 'max:200', new MeaningfulText(5)],
            'salutation' => ['required', 'string', 'min:5', 'max:150', new MeaningfulText(5)],
            'attachments_note' => ['nullable', 'string', 'max:255'],
            'mail_body' => ['required', 'string', 'min:20', 'max:5000', new MeaningfulText(20)],
            'letter_body' => ['required', 'string', 'min:50', 'max:8000', new MeaningfulText(50)],
            'uploads' => ['nullable', 'array', 'max:3'],
            'uploads.*' => ['file', 'mimes:pdf', 'max:5120'],
            'remove' => ['nullable', 'array'],
        ], ['uploads.*.mimes' => 'Les pièces jointes doivent être des PDF.', 'uploads.*.max' => 'Chaque pièce jointe doit faire 5 Mo au maximum.']);

        // Pièces jointes PDF (fiche projet, plan de communication…) : stockées hors du site, 3 au maximum.
        $files = (array) ($letter->files ?? []);
        foreach ((array) ($data['remove'] ?? []) as $stored) {
            if (isset($files[$stored])) {
                @unlink(Letter::storageDir().'/'.$letter->id.'/'.basename((string) $stored));
                unset($files[$stored]);
            }
        }
        foreach ($request->file('uploads', []) as $file) {
            if (count($files) >= 3) {
                break;
            }
            $dir = Letter::storageDir().'/'.$letter->id;
            \Illuminate\Support\Facades\File::ensureDirectoryExists($dir, 0750);
            $stored = \Illuminate\Support\Str::random(32).'.pdf';
            $file->move($dir, $stored);
            $files[$stored] = mb_substr(preg_replace('/[^\pL\pN ._\-]+/u', '', $file->getClientOriginalName()) ?: 'piece-jointe.pdf', 0, 120);
        }

        $letter->update(collect($data)->except(['uploads', 'remove'])->all() + ['files' => $files ?: null, 'status' => 'draft', 'review_note' => null]);

        return back()->with('status', 'Modifications enregistrées.');
    }

    private function pdf(Letter $letter): string
    {
        return \App\Support\LetterPdf::render($letter);
    }

    public function preview(Request $request, Letter $letter): Response
    {
        $user = $this->guard($request);
        $this->authorizeLetter($user, $letter);

        return response($this->pdf($letter), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="apercu.pdf"', 'Cache-Control' => 'no-store']);
    }

    public function submit(Request $request, Letter $letter): RedirectResponse
    {
        $user = $this->guard($request);
        $this->authorizeLetter($user, $letter, true);
        abort_unless($letter->editable(), 409);
        $letter->update(['status' => 'pending', 'review_note' => null]);

        return redirect()->route('admin.letters.index')->with('status', 'Courrier soumis au responsable de votre pôle pour validation.');
    }

    public function reject(Request $request, Letter $letter): RedirectResponse
    {
        $user = $this->guard($request);
        abort_unless(PoleAccess::isLead($user), 403);
        $this->authorizeLetter($user, $letter);
        $data = $request->validate(['review_note' => ['required', 'string', 'min:5', 'max:500']]);
        $letter->update(['status' => 'rejected', 'review_note' => $data['review_note'], 'reviewed_by' => $user->id]);

        return back()->with('status', 'Courrier renvoyé à son auteur avec votre remarque.');
    }

    public function send(Request $request, Letter $letter): RedirectResponse
    {
        $user = $this->guard($request);
        abort_unless(PoleAccess::isLead($user), 403);
        $this->authorizeLetter($user, $letter);
        abort_unless(in_array($letter->status, ['draft', 'pending', 'failed'], true), 409);

        $today = Letter::where('country', $letter->country)->where('status', 'sent')->where('sent_at', '>=', now()->startOfDay())->count();
        if ($today >= self::DAILY_LIMIT) {
            return back()->with('status', 'Limite de '.self::DAILY_LIMIT.' envois par jour atteinte pour ce pays : réessayez demain.');
        }

        try {
            $sign = LetterTemplates::signature($letter->author ?? $user, $letter->country);
            $mail = Mail::mailer('team')->to($letter->recipient_email);
            if ($central = config('jnuaf.notify_email')) {
                $mail->bcc($central); // copie d'archive dans la boîte centrale
            }
            $extra = [];
            foreach ((array) ($letter->files ?? []) as $stored => $name) {
                $path = Letter::storageDir().'/'.$letter->id.'/'.basename((string) $stored);
                if (is_file($path)) {
                    $extra[$name] = $path;
                }
            }
            $mail->send(new LetterMail($letter, $this->pdf($letter), $sign, $extra));
            $letter->update(['status' => 'sent', 'sent_at' => now(), 'reviewed_by' => $user->id, 'error' => null]);
            // La fiche de prospection suit automatiquement : contactée (ou relancée), date du dernier contact.
            if ($letter->prospect_id && ($p = \App\Models\Prospect::find($letter->prospect_id))) {
                $p->update([
                    'status' => in_array($p->status, ['a_contacter'], true) ? 'contacte' : (in_array($p->status, ['contacte', 'relance'], true) ? 'relance' : $p->status),
                    'last_contact_at' => now(),
                    'contact_email' => $p->contact_email ?: $letter->recipient_email,
                    'contact_name' => $p->contact_name ?: $letter->recipient_name,
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
            $letter->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 480)]);

            return back()->with('status', 'L’envoi a échoué : le courrier est conservé, vous pouvez réessayer.');
        }

        return redirect()->route('admin.letters.index')->with('status', 'Courrier envoyé à '.$letter->recipient_email.'.');
    }

    public function destroy(Request $request, Letter $letter): RedirectResponse
    {
        $user = $this->guard($request);
        $this->authorizeLetter($user, $letter, true);
        abort_if($letter->status === 'sent', 409); // un courrier envoyé reste dans l'historique
        \Illuminate\Support\Facades\File::deleteDirectory(Letter::storageDir().'/'.$letter->id);
        $letter->delete();

        return redirect()->route('admin.letters.index')->with('status', 'Brouillon supprimé.');
    }
}
