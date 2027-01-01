<?php



namespace App\Http\Controllers\Admin;



use App\Enums\ApplicationStatus;

use App\Http\Controllers\Controller;

use App\Models\CommitteeApplication;

use App\Support\CsvExport;

use App\Mail\CommitteeApplicationDecision;

use App\Services\CommitteeAccountService;

use Illuminate\Support\Facades\Mail;

use Illuminate\Http\RedirectResponse;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\Storage;

use Illuminate\Support\Str;

use Illuminate\Validation\Rule;

use Illuminate\View\View;

use Symfony\Component\HttpFoundation\StreamedResponse;



class CommitteeApplicationController extends Controller

{

    public function index(Request $request): View

    {

        $applications = CommitteeApplication::query()

            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))

            ->when($request->filled('country'), fn ($q) => $q->where('country', $request->string('country')))

            ->when($request->filled('pole'), fn ($q) => $q->where('pole', $request->string('pole')))

            ->latest()->paginate(25)->withQueryString();



        return view('admin.committee.index', [

            'applications' => $applications,

            'statuses' => ApplicationStatus::options(),

            'filters' => $request->only(['status', 'country', 'pole']),

        ]);

    }



    public function export(Request $request): StreamedResponse

    {

        $query = CommitteeApplication::query()

            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))

            ->when($request->filled('country'), fn ($q) => $q->where('country', $request->string('country')))

            ->when($request->filled('pole'), fn ($q) => $q->where('pole', $request->string('pole')));



        return CsvExport::download(

            $request,

            'candidatures-comite',

            $query,

            ['Nom', 'Email', 'WhatsApp', 'Pays', 'Pôle', 'Statut', 'Notes', 'Reçue le', 'Décision le'],

            fn (CommitteeApplication $a) => [

                $a->full_name,

                $a->email,

                $a->phone,

                $a->country,

                $a->pole,

                $a->status->label(),

                $a->notes,

                $a->created_at->format('d/m/Y H:i'),

                $a->reviewed_at?->format('d/m/Y H:i'),

            ],

            $request->only(['status', 'country', 'pole'])

        );

    }



    public function show(CommitteeApplication $application): View

    {

        return view('admin.committee.show', [

            'application' => $application->load('reviewer'),

            'statuses' => ApplicationStatus::options(),

        ]);

    }



    public function update(

        Request $request,

        CommitteeApplication $application

    ): RedirectResponse {

        $data = $request->validate([

            'status' => ['required', Rule::enum(ApplicationStatus::class)],

            'notes' => ['nullable', 'string', 'max:3000'],

        ]);



        $oldStatus = $application->status instanceof ApplicationStatus

            ? $application->status

            : ApplicationStatus::from((string) $application->status);



        $application->forceFill($data + [

            'reviewed_by' => $request->user()->id,

            'reviewed_at' => now(),

        ])->save();



        $statusChanged = $application->wasChanged('status');



        $decision = $application->status instanceof ApplicationStatus

            ? $application->status

            : ApplicationStatus::from((string) $application->status);



        $accountMessage = null;



        if ($statusChanged && $decision === ApplicationStatus::Accepted) {

            try {

                $accountService = app(CommitteeAccountService::class);



                [$user, $how] = $accountService->createOrLink(

                    $application,

                    $request->user(),

                    $request

                );



                $accountMessage = $how === 'fusionné'

                    ? ' Candidature rattachée au compte existant (même adresse e-mail) : aucun doublon créé.'

                    : ($accountService->mailSent

                    ? ' Compte comité créé et invitation envoyée à '.$user->email.'.'

                    : ' Compte comité créé, mais l\'invitation n\'a pas pu être envoyée.');

                if ($accountService->notice) {
                    $accountMessage .= ' '.$accountService->notice;
                }



            } catch (\DomainException $e) {

                report($e);



                $accountMessage = ' ATTENTION : compte comité non créé : '.$e->getMessage();
                $this->alertAccountFailure($application, $e->getMessage());

            } catch (\Throwable $e) {

                report($e);



                $accountMessage = ' ATTENTION : erreur lors de la création du compte comité. Consultez le journal Laravel.';
                $this->alertAccountFailure($application, 'erreur technique');

            }

        }



        if (

            $statusChanged

            && in_array($decision, [

                ApplicationStatus::Accepted,

                ApplicationStatus::Rejected,

            ], true)

        ) {

            try {

                Mail::to($application->email)->send(

                    new CommitteeApplicationDecision($application, $decision)

                );

            } catch (\Throwable $exception) {

                report($exception);



                return back()->with(

                    'status',

                    'La décision a été enregistrée, mais l’envoi de l’email a échoué. Consultez le journal Laravel.'

                    . ($accountMessage ? $accountMessage : '')

                );

            }



            return back()->with(

                'status',

                'Candidature mise à jour. L’email de décision a été transmis au serveur de messagerie.'

                . ($accountMessage ? $accountMessage : '')

            );

        }



        if ($oldStatus !== $decision && $decision === ApplicationStatus::Accepted) {

            return back()->with(

                'status',

                'Candidature mise à jour.'

                . ($accountMessage ? $accountMessage : '')

            );

        }



        return back()->with('status', 'Candidature mise à jour.');

    }public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:20'],
            'ids.*' => ['integer'],
        ]);

        $deleted = 0;
        $kept = [];

        foreach (CommitteeApplication::whereIn('id', array_unique($data['ids']))->get() as $application) {
            // Une candidature liée à un compte actif n'est pas supprimée : le compte serait suspendu.
            $linked = \App\Models\User::where('committee_application_id', $application->id)->whereNull('suspended_at')->exists();

            if ($linked) {
                $kept[] = $application->full_name;
                continue;
            }

            $application->delete(); // part dans la corbeille (restaurable)
            $deleted++;
        }

        return back()->with('status', $deleted.' candidature(s) supprimée(s) (corbeille).'
            .($kept ? ' Ignorée(s), liée(s) à un compte actif : '.implode(', ', $kept).'.' : ''));
    }

    public function bulk(Request $request): RedirectResponse

    {

        $data = $request->validate([

            'status' => ['required', 'in:reviewing,accepted,rejected'],

            'ids' => ['required', 'array', 'min:1', 'max:20'],

            'ids.*' => ['integer'],

        ]);



        $target = ApplicationStatus::from($data['status']);



        $done = 0;

        $same = 0;

        $mailFail = 0;

        $accountCreated = 0;

        $accountMailFail = 0;

        $accountFail = 0;



        foreach (

            CommitteeApplication::whereIn('id', array_unique($data['ids']))->get()

            as $application

        ) {

            $current = $application->status instanceof ApplicationStatus

                ? $application->status

                : ApplicationStatus::from((string) $application->status);



            if ($current === $target) {

                $same++;

                continue;

            }



            $application->forceFill([

                'status' => $target,

                'reviewed_by' => $request->user()->id,

                'reviewed_at' => now(),

            ])->save();



            $done++;



            if ($target === ApplicationStatus::Accepted) {

                try {

                    $accountService = app(CommitteeAccountService::class);



                    $accountService->mailSent = false;



                    $accountService->createOrLink(

                        $application,

                        $request->user(),

                        $request

                    );



                    $accountCreated++;



                    if (! $accountService->mailSent) {

                        $accountMailFail++;

                    }

                } catch (\DomainException $e) {

                    report($e);

                    $accountFail++;

                } catch (\Throwable $e) {

                    report($e);

                    $accountFail++;

                }

            }



            if (in_array($target, [

                ApplicationStatus::Accepted,

                ApplicationStatus::Rejected,

            ], true)) {

                try {

                    Mail::to($application->email)->send(

                        new CommitteeApplicationDecision($application, $target)

                    );

                } catch (\Throwable $e) {

                    report($e);

                    $mailFail++;

                }



                usleep(250000);

            }

        }



        \Illuminate\Support\Facades\Log::info(

            'Candidatures comité : action en masse',

            [

                'statut' => $data['status'],

                'ids' => array_values(array_unique($data['ids'])),

                'modifiees' => $done,

                'inchangees' => $same,

                'comptes_crees' => $accountCreated,

                'comptes_echec' => $accountFail,

                'invitations_echec' => $accountMailFail,

                'mails_decision_echec' => $mailFail,

                'acteur_id' => $request->user()->id,

            ]

        );



        $msg = $done.' candidature(s) modifiée(s)';



        if ($same) {

            $msg .= ', '.$same.' déjà dans ce statut';

        }



        if ($accountCreated) {

            $msg .= ', '.$accountCreated.' compte(s) comité créé(s)';

        }



        if ($accountFail) {

            $msg .= ', '.$accountFail.' compte(s) non créé(s) : vérifier les candidatures';

        }



        if ($accountMailFail) {

            $msg .= ', '.$accountMailFail.' invitation(s) en échec';

        }



        if ($mailFail) {

            $msg .= ', '.$mailFail.' mail(s) de décision en échec (voir le journal)';

        }



        return back()->with('status', $msg.'.');

    }



    public function download(

        CommitteeApplication $application,

        string $document

    ): StreamedResponse {

        $path = match ($document) {

            'cv' => $application->cv_path,

            'lettre' => $application->letter_path,

            default => abort(404),

        };



        abort_unless(Storage::disk('local')->exists($path), 404);



        $name = Str::slug($application->full_name).'-'.$document.'.pdf';



        return Storage::disk('local')->response(

            $path,

            $name,

            ['Content-Type' => 'application/pdf']

        );

    }



    public function destroy(CommitteeApplication $application): RedirectResponse

    {

        $application->delete();



        return redirect()

            ->route('admin.committee.index')

            ->with('status', 'Candidature et pièces jointes supprimées.');

    }


    /** Compte non créé automatiquement : le Gmail central est prévenu pour que la suite ne reste pas bloquée. */
    private function alertAccountFailure(CommitteeApplication $application, string $reason): void
    {
        try {
            app(\App\Services\AdminNotifier::class)->send(new \App\Mail\AdminAlert(
                title: 'compte comité à créer',
                intro: 'La candidature de '.$application->full_name.' a été acceptée, mais le compte n’a pas pu être créé automatiquement : '.$reason.'. Corrigez puis utilisez « Créer le compte » dans Grades du comité.',
                details: ['E-mail' => (string) $application->email, 'Pays' => (string) $application->country],
                url: route('admin.grades.index'),
                action: 'Ouvrir Grades du comité',
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
