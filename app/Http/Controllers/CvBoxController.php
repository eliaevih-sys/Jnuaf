<?php

namespace App\Http\Controllers;

use App\Rules\MeaningfulText;
use App\Rules\PersonName;

use App\Models\CvSubmission;
use App\Models\Registration;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Boîte à CV VIP : dépôt public d'un CV, proposé ensuite aux partenaires de la JNUAF. */
class CvBoxController extends Controller
{
    public function show(): View
    {
        return view('v2.cvbox');
    }

    public function store(Request $request): RedirectResponse
    {
        if (filled($request->input('website'))) {
            return back()->with('cvbox', true);
        }

        $vip = $request->input('box', 'vip') === 'vip';
        $data = $request->validateWithBag('cvbox', [
            'box' => ['required', Rule::in(['vip', 'libre'])],
            'badge_code' => [Rule::requiredIf($vip), 'nullable', 'string', 'max:40'],
            'full_name' => ['required', 'string', 'min:3', 'max:150', new PersonName],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'country' => ['required', Rule::in(config('jnuaf.committee.countries'))],
            'city' => ['nullable', 'string', 'max:80', new MeaningfulText],
            'level' => ['required', Rule::in(CvSubmission::LEVELS)],
            'field' => ['required', 'string', 'min:2', 'max:120', new MeaningfulText(3)],
            'seeking' => ['required', Rule::in(array_keys(CvSubmission::SEEKING))],
            'linkedin' => ['nullable', 'url:https,http', 'max:255', 'regex:#^https?://([a-z]{2,3}\.)?linkedin\.com/#i'],
            'cv' => ['required', 'file', 'mimes:pdf', 'max:'.(int) config('jnuaf.committee.max_file_kb', 2048)],
            'consent' => ['accepted'],
        ], [
            'cv.mimes' => 'Le CV doit être un fichier PDF.',
            'cv.max' => 'Le CV ne doit pas dépasser 2 Mo.',
            'linkedin.url' => 'Collez l’adresse complète de votre profil, ex. https://www.linkedin.com/in/votre-nom.',
            'linkedin.regex' => 'Le lien doit être celui d’un profil LinkedIn (linkedin.com).',
            'badge_code.required' => 'Indiquez l’identifiant de votre badge JNUAF (il figure sur votre badge et dans votre e-mail de confirmation).',
            'consent.accepted' => 'Votre accord est nécessaire pour transmettre votre CV à nos partenaires.',
        ]);

        $email = mb_strtolower(trim($data['email']));
        $registration = null;
        if ($vip) {
            // Boîte VIP : réservée aux personnes inscrites ET présentes (badge émis par la JNUAF puis scanné à l'entrée).
            $registration = Registration::with('territory')
                ->whereRaw('upper(badge_code) = ?', [strtoupper(trim((string) $data['badge_code']))])
                ->whereRaw('lower(email) = ?', [$email])
                ->whereNotNull('checked_in_at')->whereNull('anonymized_at')->first();
            if (! $registration) {
                throw ValidationException::withMessages(['badge_code' => 'Nous ne retrouvons pas de participation à un événement JNUAF pour cette adresse et ce badge. La Boîte VIP est réservée aux participant·es ; vous pouvez utiliser le dépôt libre.'])->errorBag('cvbox');
            }
        }

        $dir = CvSubmission::root();
        File::ensureDirectoryExists($dir, 0750);
        $name = Str::random(40).'.pdf';
        $request->file('cv')->move($dir, $name);

        $existing = CvSubmission::where('email', $email)->first();
        if ($existing && is_file($existing->filePath())) {
            @unlink($existing->filePath()); // le nouveau CV remplace l'ancien
        }

        $fields = collect($data)->except(['email', 'cv', 'consent', 'badge_code'])->all();
        if ($registration) {
            $fields['country'] = $registration->territory?->country ?: $fields['country'];
        }
        CvSubmission::updateOrCreate(['email' => $email], $fields + [
            'box' => $vip ? 'vip' : 'libre',
            'registration_id' => $registration?->id,
            'verified_at' => $registration ? now() : null,
            'cv_path' => $name,
            'consent_at' => now(),
            'status' => $existing->status ?? 'new',
        ]);

        return back()->with('cvbox', $vip ? 'vip' : 'libre');
    }
}
