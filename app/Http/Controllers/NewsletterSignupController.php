<?php

namespace App\Http\Controllers;

use App\Services\NewsletterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Inscription à la newsletter depuis le pied de page (consentement explicite, piège à robots). */
class NewsletterSignupController extends Controller
{
    public function store(Request $request, NewsletterService $newsletter): RedirectResponse
    {
        // Champ invisible : rempli uniquement par un robot.
        if (filled($request->input('website'))) {
            return back()->with('newsletter_status', 'Merci, votre inscription est enregistrée.');
        }

        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
            'consent' => ['accepted'],
        ], [
            'email.required' => 'Indiquez votre adresse e-mail.',
            'email.email' => 'Adresse e-mail invalide.',
            'consent.accepted' => 'Cochez la case pour accepter de recevoir la newsletter.',
        ]);

        $newsletter->saveContact($data['email'], null, 'site', true, 'Formulaire du pied de page du site, le '.now()->format('d/m/Y H:i').' (IP masquée)');

        return back()->with('newsletter_status', 'Merci ! Vous recevrez les actualités de la JNUAF. Désinscription en un clic dans chaque e-mail.');
    }
}
