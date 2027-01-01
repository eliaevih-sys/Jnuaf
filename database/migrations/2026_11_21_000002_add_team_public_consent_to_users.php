<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Accord d'affichage sur la page Équipe pour les comptes sans candidature (Bureau, comptes invités).
 * Non destructive : une colonne vide ajoutée (personne n'est affiché sans accord).
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'team_public_consent_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('team_public_consent_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'team_public_consent_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('team_public_consent_at');
            });
        }
    }
};
