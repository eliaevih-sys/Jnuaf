<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Lot 42 : archive pour la documentation de passation : le code (sans .env, sans vendor, sans fichiers déposés)
 * + la STRUCTURE de la base (aucune donnée personnelle) + le nombre de lignes par table + la liste des routes.
 */
class ExportForDocs extends Command
{
    protected $signature = 'jnuaf:export-docs';

    protected $description = 'Crée l’archive (code + structure de la base, sans données personnelles) pour la documentation';

    public function handle(): int
    {
        if (! class_exists(\ZipArchive::class)) {
            $this->error('L’extension ZIP de PHP est absente sur ce serveur.');

            return self::FAILURE;
        }
        $dir = '/home/jnuaf_backups';
        if (! is_dir($dir)) {
            $dir = storage_path('app');
        }
        $file = $dir.'/jnuaf-docs-'.now()->format('Ymd-His').'.zip';
        $zip = new \ZipArchive();
        $zip->open($file, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $base = base_path();
        $include = ['app', 'bootstrap/app.php', 'bootstrap/providers.php', 'config', 'database/migrations', 'database/seeders', 'resources/views', 'resources/lang', 'lang', 'routes',
            'public/css', 'public/js', 'public/.htaccess', 'public/robots.txt', 'composer.json', 'composer.lock', 'artisan', 'phpunit.xml', '.env.example', 'tests'];
        $n = 0;
        foreach ($include as $rel) {
            $path = $base.'/'.$rel;
            if (is_file($path)) {
                $zip->addFile($path, 'code/'.$rel);
                $n++;
            } elseif (is_dir($path)) {
                $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
                foreach ($it as $f) {
                    $p = $f->getPathname();
                    if (preg_match('#(\.bak|backup|avant-|\.env$|/\.env\.)#i', $p)) {
                        continue;
                    }
                    $zip->addFile($p, 'code/'.ltrim(substr($p, strlen($base)), '/'));
                    $n++;
                }
            }
        }
        // Structure de la base (CREATE TABLE) et volumes, sans aucune donnée.
        $schema = "-- Structure de la base JNUAF (sans données), ".now()->format('d/m/Y H:i')."\n\n";
        $counts = "table;lignes\n";
        foreach (DB::select('SHOW TABLES') as $row) {
            $t = (string) array_values((array) $row)[0];
            $c = DB::selectOne('SHOW CREATE TABLE `'.$t.'`');
            $schema .= ((array) $c)['Create Table'].";\n\n";
            $counts .= $t.';'.DB::table($t)->count()."\n";
        }
        $zip->addFromString('base/structure.sql', $schema);
        $zip->addFromString('base/volumes.csv', $counts);
        $zip->addFromString('base/migrations.txt', implode("\n", DB::table('migrations')->orderBy('id')->pluck('migration')->all()));
        // Routes et tâches planifiées.
        \Illuminate\Support\Facades\Artisan::call('route:list', ['--json' => true]);
        $zip->addFromString('routes.json', \Illuminate\Support\Facades\Artisan::output());
        \Illuminate\Support\Facades\Artisan::call('schedule:list');
        $zip->addFromString('taches-planifiees.txt', \Illuminate\Support\Facades\Artisan::output());
        $zip->addFromString('LISEZMOI.txt', "Archive de passation JNUAF : code (sans .env ni secrets), structure de la base (sans données personnelles), routes, tâches planifiées.\nGénérée le ".now()->format('d/m/Y H:i')." par php artisan jnuaf:export-docs.\n");
        $zip->close();
        @chmod($file, 0600);
        $this->info($n.' fichiers de code + structure de la base → '.$file.' ('.round(filesize($file) / 1048576, 1).' Mo)');

        return self::SUCCESS;
    }
}
