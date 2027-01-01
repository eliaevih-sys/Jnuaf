<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Lot 42 : passe en administrateur complet les comptes listés dans JNUAF_SUPER_ADMINS (.env).
 * Ne crée aucun compte (un compte absent doit d'abord être invité depuis Admin → Comptes) ; journalise chaque élévation.
 */
class PromoteTeamAdmins extends Command
{
    protected $signature = 'jnuaf:promote-admins {--dry : affiche sans rien modifier}';

    protected $description = 'Élève en administrateurs complets les comptes de JNUAF_SUPER_ADMINS';

    public function handle(): int
    {
        $emails = (array) config('jnuaf.super_admins', []);
        if ($emails === []) {
            $this->error('JNUAF_SUPER_ADMINS est vide dans le .env : rien à faire.');

            return self::FAILURE;
        }
        foreach ($emails as $email) {
            $u = User::whereRaw('LOWER(email) = ?', [$email])->first();
            if (! $u) {
                $this->warn("absent      {$email} : invitez d'abord ce compte (Admin → Comptes), puis relancez la commande.");
                continue;
            }
            $before = $u->role instanceof Role ? $u->role->value : (string) $u->role;
            if ($before === Role::Admin->value) {
                $this->line("déjà admin  {$email}".($u->isSuperAdmin() ? ' · niveau Bureau de Pilotage' : ''));
                continue;
            }
            if (! $this->option('dry')) {
                $u->forceFill(['role' => Role::Admin])->save();
                try {
                    SecurityEvent::create(['user_id' => $u->id, 'action' => 'Compte élevé administrateur complet', 'details' => ['Avant' => $before, 'Après' => 'admin (Bureau de Pilotage)', 'Source' => 'JNUAF_SUPER_ADMINS'], 'ip' => 'systeme', 'user_agent' => 'artisan jnuaf:promote-admins']);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
            $this->info(($this->option('dry') ? 'à élever   ' : 'élevé       ')." {$email} ({$before} → admin, niveau Bureau de Pilotage)");
        }

        return self::SUCCESS;
    }
}
