<?php

namespace App\Console\Commands;

use App\Services\PhotoArchiveService;
use Illuminate\Console\Command;

/**
 * Supprime les photos archivées (profil, candidature, carte) plus anciennes que la durée
 * de conservation des données personnelles réglée dans les Paramètres.
 */
class PurgePhotoArchives extends Command
{
    protected $signature = 'photos:purge-archives {--dry-run : Compter sans supprimer}';

    protected $description = 'Supprime les photos archivées au-delà de la durée de conservation';

    public function handle(PhotoArchiveService $archives): int
    {
        $months = max(1, (int) config('jnuaf.privacy.retention_months', 12));
        $before = now()->subMonths($months);
        $dry = (bool) $this->option('dry-run');

        $count = $archives->purgeOlderThan($before, $dry);

        $this->info(($dry ? '[simulation] ' : '').$count.' photo(s) archivée(s) de plus de '.$months.' mois '.($dry ? 'seraient supprimées.' : 'supprimée(s).'));

        return self::SUCCESS;
    }
}
