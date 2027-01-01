<?php

namespace App\Console\Commands;

use App\Models\CommitteeApplication;
use App\Models\User;
use App\Services\AvatarService;
use App\Services\PhotoCollectionService;
use Illuminate\Console\Command;

/**
 * Comptes du comité créés avant la reprise de la photo : la photo de candidature devient la photo de profil
 * lorsque le compte n'en a pas. Ne remplace jamais une photo de profil existante.
 */
class SyncCommitteePhotos extends Command
{
    protected $signature = 'accounts:sync-photos {--dry-run : Lister sans rien modifier}';

    protected $description = 'Reprend la photo de candidature comme photo de profil des comptes qui n’en ont pas';

    public function handle(PhotoCollectionService $photos, AvatarService $avatars): int
    {
        $dry = (bool) $this->option('dry-run');
        $done = 0;
        $rows = [];

        $users = User::whereNull('avatar_path')->whereNotNull('committee_application_id')->whereNull('anonymized_at')->get();

        foreach ($users as $user) {
            $application = CommitteeApplication::find($user->committee_application_id);
            $path = $application?->photo_path ? $photos->committeeRoot().'/'.basename((string) $application->photo_path) : null;

            if (! $path || ! is_file($path)) {
                $rows[] = [$user->id, $user->name, 'pas de photo de candidature'];
                continue;
            }

            if (! $dry) {
                $user->forceFill(['avatar_path' => $avatars->save($user, $photos->fresh($path))])->save();
            }

            $done++;
            $rows[] = [$user->id, $user->name, $dry ? 'à reprendre' : 'reprise'];
        }

        if ($rows) {
            $this->table(['Compte', 'Nom', 'Résultat'], $rows);
        }

        $this->info(($dry ? '[simulation] ' : '').$done.' photo(s) '.($dry ? 'à reprendre.' : 'reprise(s).'));

        return self::SUCCESS;
    }
}
