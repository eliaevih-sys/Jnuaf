<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Distingue les périmètres posés automatiquement par le comité (grade country_lead)
 * de ceux ajoutés à la main par le super admin (continent, global...).
 * Non destructive : ajout d'une colonne et marquage des lignes existantes.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('user_scopes', 'source')) {
            Schema::table('user_scopes', function (Blueprint $table) {
                $table->string('source', 20)->default('manual')->after('role');
            });
        }

        // Jusqu'ici, seul le comité créait des périmètres « pays » pour ses comptes.
        DB::table('user_scopes')
            ->where('scope_type', 'country')
            ->whereIn('user_id', DB::table('users')->where('access_source', 'committee')->select('id'))
            ->update(['source' => 'committee']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('user_scopes', 'source')) {
            Schema::table('user_scopes', function (Blueprint $table) {
                $table->dropColumn('source');
            });
        }
    }
};
