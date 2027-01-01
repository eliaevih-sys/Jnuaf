<?php



namespace App\Http\Controllers\Admin;



use App\Http\Controllers\Controller;

use App\Models\CommitteeApplication;

use App\Services\CommitteeAccountService;

use Illuminate\Http\RedirectResponse;

use Illuminate\Http\Request;



class CommitteeAccountController extends Controller

{

    public function store(Request $request, CommitteeApplication $application, CommitteeAccountService $service): RedirectResponse

    {

        abort_unless($request->user()?->isAdmin(), 403);



        try {

            [$user, $how] = $service->createOrLink($application, $request->user(), $request);

            if ($how === 'fusionné') {
                return back()->with('status', 'Candidature rattachée au compte existant de '.$user->email.' : aucun doublon créé.');
            }

        } catch (\DomainException $e) {

            return back()->with('status', $e->getMessage());

        }



        $message = $service->mailSent

            ? 'Compte créé. Une invitation valable '.intdiv((int) config('auth.passwords.invitations.expire'), 60).' heures a été envoyée à '.$user->email.'.'

            : "Compte créé, mais l'envoi de l'invitation a échoué. Utilisez « Réinitialiser le mot de passe » sur la page Comptes.";

        return back()->with('status', trim($message.' '.$service->notice));

    }

}

