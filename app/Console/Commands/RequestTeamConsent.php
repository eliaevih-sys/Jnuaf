<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\TeamConsentService;
use Illuminate\Console\Command;

class RequestTeamConsent extends Command
{
    protected $signature = 'team:request-consent {emails* : Adresses e-mail des comptes} {--with-photo : Envoie aussi la demande de photo si la photo de profil manque} {--dry-run : Simule sans envoyer}';

    protected $description = 'Envoie la demande d accord de publication (page Equipe) a des comptes sans candidature, comme le bouton de Grades du comite.';

    public function handle(TeamConsentService $service): int
    {
        $consent = [];
        $photos = [];
        $skipped = [];

        foreach (array_unique(array_map(fn ($e) => mb_strtolower(trim((string) $e)), (array) $this->argument('emails'))) as $email) {
            $user = User::whereRaw('LOWER(email) = ?', [$email])->whereNull('anonymized_at')->first();

            if (! $user) {
                $skipped[] = $email . ' (compte introuvable)';
                continue;
            }
            if ($user->committee_application_id) {
                $skipped[] = $email . ' (lie a une candidature : utiliser Grades du comite)';
                continue;
            }
            if ($user->suspended_at) {
                $skipped[] = $email . ' (compte suspendu)';
                continue;
            }

            if ($user->team_public_consent_at) {
                $skipped[] = $user->name . ' (accord deja donne)';
            } else {
                $consent[] = ['account', $user->id, (string) $user->email, (string) $user->name];
            }

            if ($this->option('with-photo') && ! $user->avatar_path) {
                $photos[(string) $user->email] = (string) $user->name;
            }
        }

        foreach ($consent as $t) {
            $this->line('Demande d accord : ' . $t[3] . ' <' . $t[2] . '> (#' . $t[1] . ')');
        }
        foreach ($photos as $mail => $name) {
            $this->line('Demande de photo : ' . $name . ' <' . $mail . '>');
        }

        if (! $consent && ! $photos) {
            $this->warn('Rien a envoyer.');
            foreach ($skipped as $s) {
                $this->line(' - ignore : ' . $s);
            }
            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info('[simulation] Aucun e-mail envoye.');
            foreach ($skipped as $s) {
                $this->line(' - ignore : ' . $s);
            }
            return self::SUCCESS;
        }

        $failed = [];
        $sentConsent = $consent ? $service->send($consent, $failed) : 0;
        $sentPhoto = $photos ? $service->sendPhotoRequests($photos, $failed) : 0;

        $this->info($sentConsent . ' demande(s) d accord et ' . $sentPhoto . ' demande(s) de photo envoyee(s).');
        foreach ($skipped as $s) {
            $this->line(' - ignore : ' . $s);
        }
        foreach ($failed as $f) {
            $this->error(' - echec : ' . $f);
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
