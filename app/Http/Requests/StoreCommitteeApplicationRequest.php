<?php

namespace App\Http\Requests;

use App\Rules\MeaningfulText;
use App\Rules\PersonName;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommitteeApplicationRequest extends FormRequest
{
    /** Sac d'erreurs distinct : le formulaire d'inscription est sur la même page. */
    protected $errorBag = 'committee';

    public function authorize(): bool
    {
        return true;
    }

    protected function getRedirectUrl(): string
    {
        return route('v2.committee');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
        ]);
    }

    public function rules(): array
    {
        $max = config('jnuaf.committee.max_file_kb');

        return [
            'full_name' => ['required', 'string', 'min:3', 'max:120', new PersonName],
            'email' => [
                'required',
                'email:rfc',
                'max:150',
                Rule::unique('committee_applications', 'email'),
            ],
            'phone' => ['required', 'regex:/^\+?[0-9 ().-]{8,20}$/'],
            'country' => ['required', Rule::in(config('jnuaf.committee.countries'))],
            // Ville de candidature : uniquement une ville active de la JNUAF dans le pays choisi.
            'territory_id' => ['required', 'integer', Rule::exists('territories', 'id')->where('is_active', true)->where('country', (string) $this->input('country'))],
            'linkedin' => ['required', 'url', 'max:255', 'regex:#^https?://([a-z]{2,3}\.)?linkedin\.com/#i'],
            'pole' => ['required', Rule::in(config('jnuaf.committee.poles'))],
            // mimes s'appuie sur le contenu réel du fichier, pas seulement sur l'extension.
            'cv' => ['required', 'file', 'mimes:pdf', "max:{$max}"],
            'letter' => ['required', 'file', 'mimes:pdf', "max:{$max}"],
            
'photo' => [

                'required',

                'file',

                function (string $attribute, mixed $value, \Closure $fail): void {

                    $path = $value instanceof \Illuminate\Http\UploadedFile ? $value->getRealPath() : null;

                    $info = $path ? @getimagesize($path) : false;

                    if ($info === false || ! in_array($info[2] ?? 0, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {

                        $fail("Cette photo n'est pas lisible. Envoyez une image JPG, PNG ou WebP (une photo HEIC d'iPhone doit d'abord \u{ea}tre convertie en JPG).");



                        return;

                    }

                    if ($value->getSize() > 8 * 1024 * 1024) {

                        $fail("La photo ne doit pas d\u{e9}passer 8 Mo.");



                        return;

                    }

                    if ($info[0] < 250 || $info[1] < 300) {

                        $fail("La photo est trop petite : 250 x 300 pixels au minimum.");

                    }

                },

            ],
            'consent' => ['accepted'],
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Une candidature avec cette adresse e-mail existe déjà. Une seule candidature est autorisée.',
            'linkedin.regex' => 'Indiquez l’adresse de votre profil LinkedIn (https://www.linkedin.com/in/...).',
            'linkedin.url' => 'Indiquez l’adresse de votre profil LinkedIn (https://www.linkedin.com/in/...).',
        ];
    }
    public function attributes(): array
    {
        return [
            'full_name' => 'nom et prénom', 'phone' => 'numéro WhatsApp', 'country' => 'pays', 'territory_id' => 'ville', 'linkedin' => 'profil LinkedIn',
            'pole' => 'pôle', 'cv' => 'CV', 'letter' => 'lettre de motivation',
        ];
    }
}
