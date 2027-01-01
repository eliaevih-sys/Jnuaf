<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lot 34 : lien LinkedIn des intervenant(e)s (nom cliquable sur la page publique). */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('speakers', 'linkedin')) {
            Schema::table('speakers', function (Blueprint $table) {
                $table->string('linkedin', 255)->nullable()->after('session');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('speakers', 'linkedin')) {
            Schema::table('speakers', function (Blueprint $table) {
                $table->dropColumn('linkedin');
            });
        }
    }
};
