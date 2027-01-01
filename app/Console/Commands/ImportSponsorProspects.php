<?php

namespace App\Console\Commands;

use App\Models\Prospect;
use Illuminate\Console\Command;

/** Importe la base de 150 sponsors (entreprises françaises) dans la prospection du pays choisi. N'écrase rien. */
class ImportSponsorProspects extends Command
{
    protected $signature = 'prospects:import-sponsors {--country=France} {--dry-run}';

    protected $description = 'Importe la base sponsors (150 entreprises, 96 prioritaires) dans la prospection';

    public function handle(): int
    {
        $rows = json_decode((string) file_get_contents(database_path('data/sponsors_france.json')), true) ?: [];
        $country = (string) $this->option('country');
        $added = 0;
        foreach ($rows as $r) {
            if (Prospect::where('country', $country)->where('company', $r['company'])->exists()) {
                continue;
            }
            $added++;
            if ($this->option('dry-run')) {
                continue;
            }
            Prospect::create([
                'country' => $country, 'company' => $r['company'], 'sector' => $r['sector'] ?: null, 'budget' => $r['budget'] ?: null,
                'event_types' => mb_substr((string) $r['event_types'], 0, 200) ?: null, 'channel' => $r['channel'] ?: null,
                'website' => $r['website'] ?: null, 'notes' => $r['notes'] ?: null, 'priority' => (bool) $r['priority'],
                'status' => 'a_contacter', 'source' => 'base-sponsors',
            ]);
        }
        $this->info(($this->option('dry-run') ? '[simulation] ' : '').$added.' entreprise(s) ajoutée(s) pour '.$country.' ('.count($rows).' dans la base).');

        return self::SUCCESS;
    }
}
