<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lot 32 : civilité facultative (Madame / Monsieur) pour accorder l'attestation ; vide = formulation neutre. */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('registrations', 'civility')) {
            Schema::table('registrations', function (Blueprint $table) {
                $table->string('civility', 1)->nullable()->after('profile');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('registrations', 'civility')) {
            Schema::table('registrations', function (Blueprint $table) {
                $table->dropColumn('civility');
            });
        }
    }
};
