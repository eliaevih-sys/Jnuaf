<?php

namespace App\Console\Commands;

use App\Enums\Profile;
use App\Enums\RegistrationStatus;
use App\Models\Registration;
use Illuminate\Console\Command;

/**
 * Remet « en étude » les bénévoles, mentors et intervenant·es confirmés automatiquement avant le correctif
 * (aucun e-mail n'est envoyé ; les personnes déjà scannées à l'entrée ne sont pas touchées).
 * Le Bureau de Pilotage les valide ensuite dans Inscriptions : la personne reçoit alors son badge.
 */
class ReviewCandidacies extends Command
{
    protected $signature = 'registrations:review-candidacies {--dry-run}';

    protected $description = 'Remet en étude les candidatures bénévole / mentor / intervenant·e confirmées automatiquement';

    public function handle(): int
    {
        $list = Registration::whereIn('profile', [Profile::Benevole->value, Profile::Mentor->value, Profile::Intervenante->value])
            ->where('status', RegistrationStatus::Confirmed->value)
            ->whereNull('checked_in_at')->whereNull('anonymized_at')
            ->where('edition', config('jnuaf.edition'))->orderBy('id')->get();

        foreach ($list as $r) {
            $this->line(sprintf(' - %-30s %-14s %s', $r->fullName(), $r->profile->label(), $r->email));
            if (! $this->option('dry-run')) {
                $r->forceFill(['status' => RegistrationStatus::Pending])->save();
            }
        }
        $this->info(($this->option('dry-run') ? '[simulation] ' : '').$list->count().' candidature(s) '.($this->option('dry-run') ? 'à remettre' : 'remise(s)').' en étude.'.($list->count() && ! $this->option('dry-run') ? ' Validez-les dans admin → Inscriptions (filtre « Candidature en étude »).' : ''));

        return self::SUCCESS;
    }
}
