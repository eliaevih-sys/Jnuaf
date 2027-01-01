<?php

namespace App\Console\Commands;

use App\Services\LinkedinRequestService;
use Illuminate\Console\Command;

/** Demande, une seule fois, le lien LinkedIn aux membres retenus qui ne l'ont pas (inscrits avant l'ajout du champ). */
class RequestLinkedin extends Command
{
    protected $signature = 'committee:request-linkedin {--dry-run : Affiche la liste sans rien envoyer}';

    protected $description = 'Envoie un lien personnel pour renseigner son profil LinkedIn (une fois par personne)';

    public function handle(LinkedinRequestService $service): int
    {
        $targets = $service->pendingApplications();
        if ($targets->isEmpty()) {
            $this->info('Personne à relancer : tous les membres retenus ont un lien LinkedIn ou ont déjà reçu la demande.');

            return self::SUCCESS;
        }
        $sent = 0;
        $skipped = [];
        foreach ($targets as $a) {
            if ($this->option('dry-run')) {
                $this->line(' · '.$a->full_name.' <'.$a->email.'>');
                continue;
            }
            if ($service->sendToApplication($a, $skipped)) {
                $sent++;
                $this->line(' ✓ '.$a->full_name);
                usleep(300000);
            }
        }
        foreach ($skipped as $s) {
            $this->line(' ✗ '.$s);
        }
        $this->info($this->option('dry-run')
            ? '[simulation] '.$targets->count().' personne(s) recevraient la demande.'
            : $sent.' demande(s) envoyée(s).');

        return self::SUCCESS;
    }
}
