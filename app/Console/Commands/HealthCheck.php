<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Bilan en lecture seule des chantiers d'exploitation : e-mails (expéditeurs, SPF/DKIM/DMARC),
 * sauvegardes, sécurité des comptes admin, mentions légales. Ne modifie rien, n'envoie rien.
 */
class HealthCheck extends Command
{
    protected $signature = 'jnuaf:health {--domain=jnuaf.org : Domaine des adresses d envoi}';

    protected $description = 'Bilan en lecture seule : e-mails, DNS, sauvegardes, comptes admin, mentions legales';

    private int $warnings = 0;

    public function handle(): int
    {
        $domain = (string) $this->option('domain');

        $this->section('Comptes d’envoi (l’expéditeur doit être le compte connecté, sinon refus 553)');
        foreach (['smtp' => 'no-reply (par défaut)', 'team' => 'team', 'newsletter' => 'newsletter'] as $name => $label) {
            $cfg = (array) config('mail.mailers.'.$name, []);
            if (! $cfg) {
                $this->bad("$label : mailer « $name » absent de la configuration");
                continue;
            }
            $user = mb_strtolower((string) ($cfg['username'] ?? ''));
            $expected = match ($name) {
                'smtp' => mb_strtolower((string) config('mail.from.address')),
                'team' => mb_strtolower((string) config('jnuaf.team_email')),
                default => '',
            };
            $line = "$label : hôte ".($cfg['host'] ?? '?').', compte '.($user ?: '?');
            ($expected !== '' && $user !== '' && $user !== $expected)
                ? $this->bad($line." ≠ expéditeur attendu $expected")
                : $this->ok($line.($expected ? " = expéditeur $expected" : ''));
        }

        $this->section("DNS de $domain (délivrabilité des e-mails)");
        $spf = $this->txt($domain, 'v=spf1');
        $spf ? $this->ok("SPF : $spf") : $this->bad('SPF : aucun enregistrement TXT « v=spf1 » (à créer dans le panneau LWS)');
        $dmarc = $this->txt('_dmarc.'.$domain, 'v=DMARC1');
        $dmarc ? $this->ok("DMARC : $dmarc") : $this->bad('DMARC : aucun enregistrement « _dmarc » (à créer, par exemple p=none pour commencer)');
        $dkim = null;
        foreach (['default', 'lws', 'mail', 'dkim', 'selector1', 'k1'] as $sel) {
            if ($found = $this->txt($sel.'._domainkey.'.$domain, 'v=DKIM1')) {
                $dkim = "sélecteur « $sel »";
                break;
            }
        }
        $dkim ? $this->ok("DKIM : trouvé ($dkim)") : $this->bad('DKIM : non trouvé sur les sélecteurs courants (à activer dans le panneau LWS, rubrique e-mail)');

        $this->section('Sauvegardes (/home/jnuaf-sauvegardes)');
        $dir = '/home/jnuaf-sauvegardes';
        $files = is_dir($dir) ? array_values(array_filter(glob($dir.'/*') ?: [], 'is_file')) : [];
        if (! $files) {
            $this->bad('aucune sauvegarde trouvée');
        } else {
            usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
            $age = (time() - filemtime($files[0])) / 3600;
            $msg = count($files).' fichier(s), la plus récente : '.basename($files[0]).' ('.round(filesize($files[0]) / 1048576, 2).' Mo, il y a '.round($age).' h)';
            $age > 48 ? $this->bad($msg.' — plus de 48 h') : $this->ok($msg);
            $this->line('    Test de restauration : non vérifiable automatiquement (procédure à faire sur une base de test).');
        }

        $this->section('Comptes administrateurs');
        foreach (User::where('role', 'admin')->whereNull('anonymized_at')->orderBy('name')->get() as $u) {
            $codes = is_array($u->two_factor_recovery) ? count($u->two_factor_recovery) : 0;
            $line = $u->name.' : appli 2FA '.($u->hasTotp() ? 'oui' : 'NON').', codes de secours '.$codes.($u->suspended_at ? ' (suspendu)' : '');
            (! $u->suspended_at && (! $u->hasTotp() || $codes === 0)) ? $this->bad($line) : $this->ok($line);
        }

        $this->section('Visites du site public');
        try {
            $days = \Illuminate\Support\Facades\DB::table('site_visits')->where('day', '>=', now()->subDays(6)->toDateString())->orderBy('day')->pluck('views', 'day');
            $this->ok('Total : '.number_format(\App\Support\SiteStats::visits(), 0, ',', ' ').' pages vues'.($days->isNotEmpty() ? ' · 7 derniers jours : '.$days->map(fn ($v, $d) => substr((string) $d, 5).' '.$v)->implode(', ') : ''));
        } catch (\Throwable) {
            $this->bad('compteur indisponible (migration site_visits non passée ?)');
        }

        $this->section('Mentions légales (modifiables dans Paramètres)');
        foreach (['publisher' => 'Éditeur', 'director' => 'Directeur·rice de la publication', 'host' => 'Hébergeur', 'controller' => 'Responsable du traitement', 'privacy_email' => 'Contact données'] as $k => $label) {
            $v = (string) config('jnuaf.legal.'.$k);
            ($v === '' || str_contains($v, 'compléter') || str_contains($v, 'completer'))
                ? $this->bad("$label : incomplet — $v")
                : $this->ok("$label : $v");
        }

        $this->newLine();
        $this->warnings
            ? $this->warn($this->warnings.' point(s) à traiter (lignes « ✗ »).')
            : $this->info('Tout est en ordre.');

        return self::SUCCESS;
    }

    private function txt(string $host, string $prefix): ?string
    {
        $records = @dns_get_record($host, DNS_TXT) ?: [];
        foreach ($records as $r) {
            $value = (string) ($r['txt'] ?? implode('', (array) ($r['entries'] ?? [])));
            if (stripos($value, $prefix) === 0) {
                return mb_strimwidth($value, 0, 120, '…');
            }
        }

        return null;
    }

    private function section(string $title): void
    {
        $this->newLine();
        $this->line('<comment>'.$title.'</comment>');
    }

    private function ok(string $m): void
    {
        $this->line('  ✓ '.$m);
    }

    private function bad(string $m): void
    {
        $this->warnings++;
        $this->line('  ✗ '.$m);
    }
}
