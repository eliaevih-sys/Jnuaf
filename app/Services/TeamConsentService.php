<?php

namespace App\Services;

use App\Http\Controllers\TeamConsentController;
use App\Mail\PhotoRequestMail;
use App\Mail\TeamConsentRequestMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Envois groupés depuis « Grades du comité » : demande d'accord page Équipe, demande de photo. */
class TeamConsentService
{
    /**
     * @param  array<int, array{0: string, 1: int, 2: string, 3: string}>  $targets  [type, id, e-mail, nom]
     * @param  array<int, string>  $failed  complété avec les échecs
     */
    public function send(array $targets, array &$failed): int
    {
        $photos = app(PhotoCollectionService::class);
        $sent = 0;

        foreach ($targets as [$kind, $id, $email, $name]) {
            try {
                Mail::to($email)->send(new TeamConsentRequestMail(
                    $photos->givenName($name),
                    TeamConsentController::link($kind, $id),
                    TeamConsentController::DAYS
                ));
                $sent++;
            } catch (\Throwable $e) {
                report($e);
                $failed[] = $name.' (échec de l’envoi)';
            }
        }

        return $sent;
    }

    /**
     * Même lien personnel que la commande photos:request (dépôt de photo sans connexion).
     *
     * @param  array<string, string>  $targets  e-mail => nom
     */
    public function sendPhotoRequests(array $targets, array &$failed): int
    {
        $photos = app(PhotoCollectionService::class);
        $sent = 0;

        foreach ($targets as $email => $name) {
            $raw = $photos->createRequest($email, $name);
            try {
                Mail::to($email)->send(new PhotoRequestMail($photos->givenName($name), url('/photo/'.$raw), PhotoCollectionService::DAYS));
                DB::table('photo_requests')->where('token_hash', hash('sha256', $raw))->update(['sent_at' => now()]);
                $sent++;
            } catch (\Throwable $e) {
                report($e);
                DB::table('photo_requests')->where('token_hash', hash('sha256', $raw))->delete();
                $failed[] = $name.' (échec de l’envoi)';
            }
        }

        return $sent;
    }
}
