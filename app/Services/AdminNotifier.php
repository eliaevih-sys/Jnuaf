<?php

namespace App\Services;

use App\Enums\Role;
use App\Mail\AdminAlert;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AdminNotifier
{
    /**
     * Destinataires des alertes : uniquement l'adresse centrale des Paramètres quand elle est définie
     * (choix validé le 21/11/2026) ; à défaut, tous les comptes administrateurs.
     */
    public function recipients(): array
    {
        $central = mb_strtolower(trim((string) config('jnuaf.notify_email')));
        // Lot 42 : l'équipe déclarée (JNUAF_SUPER_ADMINS) reçoit aussi toutes les alertes, en temps réel.
        $team = (array) config('jnuaf.super_admins', []);
        if ($central !== '') { return array_values(array_unique(array_merge([$central], $team))); } return User::where('role', Role::Admin)->pluck('email')
            ->push(config('jnuaf.notify_email'))
            ->filter()->map(fn ($e) => mb_strtolower($e))->unique()->values()->all();
    }

    public function send(AdminAlert $alert): void
    {
        $recipients = $this->recipients();

        if ($recipients === []) {
            return;
        }

        // Lot 42 : l'adresse centrale reçoit son propre exemplaire (elle n'apparaît jamais dans les destinataires de l'équipe).
        $central = mb_strtolower(trim((string) config('jnuaf.notify_email')));
        $groups = $central !== '' && in_array($central, $recipients, true)
            ? array_filter([[$central], array_values(array_diff($recipients, [$central]))])
            : [$recipients];
        foreach ($groups as $to) {
            // Une alerte en échec ne doit jamais faire échouer l'envoi du formulaire public.
            try {
                Mail::to($to)->send(clone $alert);
            } catch (\Throwable $e) {
                Log::error('Alerte admin non envoyée : '.$e->getMessage());
            }
        }
    }

    /**
     * Lot 35 : responsables locaux d'une ville / d'un pays (grades « Responsable pays » et « Responsable ville »
     * de « Grades & page Équipe », plus les coordinateurs de la ville), hors adresse centrale.
     *
     * @return array<int, string>
     */
    public function localLeads(?int $territoryId, ?string $country): array
    {
        if (! config('jnuaf.notify_local_leads', true)) {
            return [];
        }
        $country = trim((string) $country);
        if ($territoryId && $country === '') {
            $country = (string) \App\Models\Territory::whereKey($territoryId)->value('country');
        }
        $apps = \App\Models\CommitteeApplication::where('status', 'accepted')
            ->where(function ($q) use ($territoryId, $country) {
                $q->where(fn ($w) => $w->where('grade', 'country_lead')->where('country', $country));
                if ($territoryId) {
                    $q->orWhere(fn ($w) => $w->where('grade', 'city_colead')->where('territory_id', $territoryId));
                }
            })->get(['id', 'email']);
        $emails = $apps->map(fn ($a) => User::where('committee_application_id', $a->id)->value('email') ?: $a->email);
        if ($territoryId) {
            $emails = $emails->merge(User::where('role', Role::Coordinator)->where('territory_id', $territoryId)->whereNull('suspended_at')->pluck('email'));
        }
        $central = mb_strtolower(trim((string) config('jnuaf.notify_email')));

        return $emails->filter()->map(fn ($e) => mb_strtolower(trim($e)))->reject(fn ($e) => $e === $central)->unique()->values()->all();
    }

    /** Alerte au niveau central ET aux responsables locaux concernés (chacun reçoit son propre e-mail). */
    public function sendWithLocal(AdminAlert $alert, ?int $territoryId, ?string $country): void
    {
        $this->send($alert);
        foreach ($this->localLeads($territoryId, $country) as $email) {
            try {
                Mail::to($email)->send(clone $alert);
            } catch (\Throwable $e) {
                Log::error('Alerte locale non envoyée : '.$e->getMessage());
            }
        }
    }
}
