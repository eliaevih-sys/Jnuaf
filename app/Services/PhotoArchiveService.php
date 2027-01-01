<?php

namespace App\Services;

use RuntimeException;

/**
 * Archives des photos remplacées (profil, candidature, carte de membre).
 *
 * Stockage privé, hors du web : {PARTNER_PRIVATE_ROOT}/archives/photos/{type}/{id}/
 * Une archive qui échoue ne supprime jamais l'original (aucune perte de photo).
 * À l'anonymisation d'un compte, ses archives sont supprimées (RGPD).
 */
class PhotoArchiveService
{
    public const KINDS = ['avatar', 'application', 'card'];

    public function root(): string
    {
        $root = rtrim((string) config('partner_portal.private_root'), '/\\');

        if ($root === '') {
            throw new RuntimeException('PARTNER_PRIVATE_ROOT non configuré.');
        }

        return $root.'/archives/photos';
    }

    /** Déplace la photo dans les archives. Renvoie false (original intact) en cas d'échec. */
    public function archive(?string $absolutePath, string $kind, int $ownerId): bool
    {
        if (! $absolutePath || ! is_file($absolutePath) || ! in_array($kind, self::KINDS, true)) {
            return false;
        }

        try {
            $dir = $this->dir($kind, $ownerId);

            if (! is_dir($dir) && ! @mkdir($dir, 0700, true) && ! is_dir($dir)) {
                throw new RuntimeException('Dossier d’archives inaccessible.');
            }

            $target = $dir.'/'.date('Ymd-His').'-'.bin2hex(random_bytes(4)).'-'.basename($absolutePath);

            if (! @rename($absolutePath, $target)) {
                if (! @copy($absolutePath, $target) || filesize($target) !== filesize($absolutePath)) {
                    @unlink($target);
                    throw new RuntimeException('Copie d’archive impossible.');
                }

                @unlink($absolutePath);
            }

            @chmod($target, 0600);

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Supprime toutes les archives d'un propriétaire (anonymisation). */
    public function purge(string $kind, int $ownerId): int
    {
        if (! in_array($kind, self::KINDS, true)) {
            return 0;
        }

        try {
            $dir = $this->dir($kind, $ownerId);
        } catch (\Throwable) {
            return 0;
        }

        if (! is_dir($dir)) {
            return 0;
        }

        $count = 0;

        foreach (glob($dir.'/*') ?: [] as $file) {
            if (is_file($file) && @unlink($file)) {
                $count++;
            }
        }

        @rmdir($dir);

        return $count;
    }

    /**
     * Supprime les photos archivées avant cette date (durée de conservation des Paramètres).
     *
     * @return int nombre de photos concernées
     */
    public function purgeOlderThan(\DateTimeInterface $before, bool $dryRun = false): int
    {
        try {
            $root = $this->root();
        } catch (\Throwable) {
            return 0;
        }

        if (! is_dir($root)) {
            return 0;
        }

        $limit = $before->getTimestamp();
        $count = 0;
        $dirs = [];

        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($it as $entry) {
            if ($entry->isDir()) {
                $dirs[] = $entry->getPathname();
                continue;
            }

            if ($entry->getMTime() < $limit) {
                $count++;
                if (! $dryRun) {
                    @unlink($entry->getPathname());
                }
            }
        }

        if (! $dryRun) {
            foreach ($dirs as $dir) {
                @rmdir($dir); // ne supprime que les dossiers devenus vides
            }
        }

        return $count;
    }

    /** @return array<int, string> */
    public function files(string $kind, int $ownerId): array
    {
        $dir = $this->dir($kind, $ownerId);

        return is_dir($dir) ? array_values(array_filter(glob($dir.'/*') ?: [], 'is_file')) : [];
    }

    private function dir(string $kind, int $ownerId): string
    {
        return $this->root().'/'.$kind.'/'.max(0, $ownerId);
    }
}
