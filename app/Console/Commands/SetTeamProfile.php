<?php

namespace App\Console\Commands;

use App\Models\Territory;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SetTeamProfile extends Command
{
    protected $signature = 'team:set-profile {email : E-mail du compte} {--city= : Ville a afficher} {--pole= : Pole a afficher sur la page Equipe} {--clear : Efface le pole} {--dry-run : Simule sans rien modifier}';

    protected $description = 'Renseigne la ville et le pole affiches sur /equipe pour un compte sans candidature.';

    public function handle(): int
    {
        if (! Schema::hasColumn('users', 'team_pole')) {
            $this->error('La colonne team_pole est absente : lancez la migration.');
            return self::FAILURE;
        }

        $email = mb_strtolower(trim((string) $this->argument('email')));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->whereNull('anonymized_at')->first();

        if (! $user) {
            $this->error('Aucun compte actif avec cet e-mail.');
            return self::FAILURE;
        }

        if ($user->committee_application_id && ! $user->isAdmin()) {
            $this->error('Ce compte est lie a une candidature : sa ville et son pole viennent de la candidature.');
            return self::FAILURE;
        }

        $changes = [];
        $city = trim((string) $this->option('city'));
        $pole = trim((string) $this->option('pole'));

        if ($city !== '') {
            if (! $user->isAdmin()) {
                $this->error('La ville ne peut etre fixee que pour un compte du Bureau de Pilotage (pour une coordination, elle fait partie de ses droits).');
                return self::FAILURE;
            }
            $found = Territory::whereRaw('LOWER(city) = ?', [mb_strtolower($city)])->get();
            if ($found->count() !== 1) {
                $this->error('Ville inconnue ou ambigue. Villes possibles : ' . Territory::orderBy('city')->pluck('city')->implode(', '));
                return self::FAILURE;
            }
            $changes['territory_id'] = $found->first()->id;
        }

        if ($pole !== '') {
            if (mb_strlen($pole) > 120) {
                $this->error('Pole trop long (120 caracteres maximum).');
                return self::FAILURE;
            }
            $changes['team_pole'] = $pole;
        } elseif ($this->option('clear')) {
            $changes['team_pole'] = null;
        }

        if (! $changes) {
            $this->error('Rien a modifier : indiquez --city, --pole ou --clear.');
            return self::FAILURE;
        }

        $this->line('Compte : ' . $user->name . ' (#' . $user->id . ')');
        foreach ($changes as $key => $value) {
            $this->line(' - ' . $key . ' : ' . var_export($value, true));
        }

        if ($this->option('dry-run')) {
            $this->info('[simulation] Rien n a ete modifie.');
        } else {
            DB::table('users')->where('id', $user->id)->update($changes + ['updated_at' => now()]);
            $this->info('Enregistre.');
        }

        $manque = [];
        if (! $user->avatar_path) { $manque[] = 'photo de profil'; }
        if (! $user->team_public_consent_at) { $manque[] = 'accord de publication'; }
        if ($user->suspended_at) { $manque[] = 'compte suspendu'; }
        $this->line($manque ? 'Pour apparaitre sur /equipe, il manque : ' . implode(', ', $manque) . '.' : 'Ce compte remplit toutes les conditions pour apparaitre sur /equipe.');

        return self::SUCCESS;
    }
}
