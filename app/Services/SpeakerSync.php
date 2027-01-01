<?php

namespace App\Services;

use App\Mail\AdminAlert;
use App\Models\Registration;
use App\Models\Speaker;

/** Candidature d'intervenant·e validée → fiche publiée sur la page Intervenantes (et retirée si la validation est annulée). */
class SpeakerSync
{
    public function publish(Registration $registration): Speaker
    {
        $speaker = Speaker::where('registration_id', $registration->id)->first() ?? new Speaker;
        $speaker->forceFill([
            'registration_id' => $registration->id,
            'name' => $registration->fullName(),
            'session' => $registration->topic ?: ($registration->expertise ?: 'Intervenant(e)'),
            'bio' => $registration->bio ?: $registration->expertise,
            'territory_id' => $registration->territory_id,
            'is_published' => true,
            'position' => $speaker->position ?? ((int) Speaker::max('position') + 1),
        ])->save();

        if (! $speaker->photo_path) {
            try {
                app(AdminNotifier::class)->send(new AdminAlert(
                    title: 'photo d’intervenant(e) à ajouter',
                    intro: $speaker->name.' est désormais publié(e) sur la page Intervenant(e)s. Ajoutez sa photo dans admin → Intervenant(e)s pour compléter la fiche.',
                    details: ['E-mail' => $registration->email],
                    url: route('admin.speakers.index'),
                    action: 'Ajouter la photo',
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $speaker;
    }

    public function unpublish(Registration $registration): void
    {
        Speaker::where('registration_id', $registration->id)->update(['is_published' => false]);
    }
}
