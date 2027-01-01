<?php

namespace App\Console\Commands;

use App\Enums\ApplicationStatus;
use App\Models\CommitteeApplication;
use App\Models\User;
use App\Services\CommitteeAccountService;
use Illuminate\Console\Command;

/**
 * Crée le compte des candidatures retenues qui n'en ont pas encore (mêmes nom, e-mail, ville, grade)
 * et envoie à chacune l'invitation pour définir son mot de passe. Toujours lancer d'abord --dry-run.
 */
class CreateMissingCommitteeAccounts extends Command
{
    protected $signature = 'committee:create-missing-accounts {--dry-run : Lister sans rien créer ni envoyer}';

    protected $description = 'Crée les comptes manquants des candidatures retenues et envoie les invitations';

    public function handle(): int
    {
        $actor = User::where('email', mb_strtolower((string) config('jnuaf.notify_email')))->first();

        if (! $actor || ! $actor->isSuperAdmin()) {
            $this->error('Super admin introuvable (adresse centrale des Paramètres) : rien n’a été fait.');

            return self::FAILURE;
        }

        $dry = (bool) $this->option('dry-run');
        $rows = [];
        $created = 0;

        $applications = CommitteeApplication::where('status', ApplicationStatus::Accepted->value)->orderBy('id')->get();

        foreach ($applications as $application) {
            if (User::where('committee_application_id', $application->id)->exists()) {
                continue; // compte déjà lié
            }

            $email = mb_strtolower(trim((string) $application->email));
            $label = [$application->id, $application->full_name, $email];

            $existing = User::whereRaw('LOWER(email) = ?', [$email])->exists();

            if (! $existing && ! $application->territory_id) {
                $rows[] = [...$label, 'IGNORÉE : pas de ville choisie (Grades du comité)'];
                continue;
            }

            if ($dry) {
                $rows[] = [...$label, $existing ? 'à fusionner avec le compte existant (même e-mail)' : 'à créer ('.($application->grade ?: 'member').')'];
                continue;
            }

            try {
                $service = app(CommitteeAccountService::class);
                [, $how] = $service->createOrLink($application, $actor);
                $created++;
                $rows[] = [...$label, $how === 'fusionné' ? 'fusionnée avec le compte existant' : ($service->mailSent ? 'créé, invitation envoyée' : 'créé, ÉCHEC de l’envoi de l’invitation')];
            } catch (\Throwable $e) {
                $rows[] = [...$label, 'ÉCHEC : '.$e->getMessage()];
            }
        }

        if ($rows) {
            $this->table(['Candidature', 'Nom', 'E-mail', 'Résultat'], $rows);
        }

        $this->info(($dry ? '[simulation] ' : '').count($rows).' candidature(s) retenue(s) sans compte. '.($dry ? 'Rien n’a été créé.' : $created.' compte(s) créé(s) ou fusionné(s).'));

        return self::SUCCESS;
    }
}
