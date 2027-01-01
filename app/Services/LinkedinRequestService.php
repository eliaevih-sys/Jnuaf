<?php

namespace App\Services;

use App\Http\Controllers\TeamLinkedinController;
use App\Mail\LinkedinRequestMail;
use App\Models\CommitteeApplication;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * Demande du lien LinkedIn aux membres inscrits avant que le champ n'existe :
 * un e-mail avec un lien personnel (sans connexion) vers un formulaire d'une seule case.
 */
class LinkedinRequestService
{
    /** Candidatures retenues sans LinkedIn, jamais relancées : la cible de l'envoi automatique. */
    public function pendingApplications()
    {
        return CommitteeApplication::query()
            ->where('status', 'accepted')
            ->where(fn ($q) => $q->whereNull('linkedin')->orWhere('linkedin', ''))
            ->whereNull('linkedin_requested_at')
            ->orderBy('id')
            ->get()
            ->reject(fn ($a) => filled(User::where('committee_application_id', $a->id)->value('linkedin')));
    }

    /** @param  array<int, string>  $skipped */
    public function sendToApplication(CommitteeApplication $a, array &$skipped, bool $force = false): bool
    {
        $linked = User::where('committee_application_id', $a->id)->first();
        if ($a->status->value !== 'accepted') {
            $skipped[] = $a->full_name.' (candidature non retenue)';
            return false;
        }
        if (filled($a->linkedin) || filled($linked?->linkedin)) {
            $skipped[] = $a->full_name.' (LinkedIn déjà renseigné)';
            return false;
        }
        if (! $force && $a->linkedin_requested_at) {
            return false;
        }

        return $this->deliver('application', $a->id, (string) $a->email, (string) $a->full_name, $skipped)
            && (bool) $a->forceFill(['linkedin_requested_at' => now()])->save();
    }

    /** @param  array<int, string>  $skipped */
    public function sendToAccount(User $u, array &$skipped, bool $force = false): bool
    {
        if ($u->committee_application_id) {
            $a = CommitteeApplication::find($u->committee_application_id);
            if ($a) {
                return $this->sendToApplication($a, $skipped, $force);
            }
        }
        if ($u->suspended_at || $u->anonymized_at) {
            $skipped[] = $u->name.' (compte suspendu)';
            return false;
        }
        if (filled($u->linkedin)) {
            $skipped[] = $u->name.' (LinkedIn déjà renseigné)';
            return false;
        }
        if (! $force && $u->linkedin_requested_at) {
            return false;
        }

        return $this->deliver('account', $u->id, (string) $u->email, (string) $u->name, $skipped)
            && (bool) $u->forceFill(['linkedin_requested_at' => now()])->save();
    }

    /** @param  array<int, string>  $skipped */
    private function deliver(string $kind, int $id, string $email, string $name, array &$skipped): bool
    {
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $skipped[] = $name.' (adresse e-mail invalide)';
            return false;
        }
        try {
            Mail::to($email)->send(new LinkedinRequestMail(
                app(PhotoCollectionService::class)->givenName($name),
                TeamLinkedinController::link($kind, $id),
                TeamLinkedinController::DAYS
            ));

            return true;
        } catch (\Throwable $e) {
            report($e);
            $skipped[] = $name.' (échec de l’envoi)';

            return false;
        }
    }
}
