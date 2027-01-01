<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - speakers.registration_id : intervenante créée automatiquement à la validation de sa candidature ;
 * - linkedin (candidatures au comité et comptes) : nom cliquable sur la page Équipe ;
 * - users.team_country : responsabilité au niveau d'un PAYS (et non d'une seule ville).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('speakers', function (Blueprint $table) {
            if (! Schema::hasColumn('speakers', 'registration_id')) {
                $table->unsignedBigInteger('registration_id')->nullable()->unique();
            }
        });
        Schema::table('post_comments', function (Blueprint $table) {
            if (! Schema::hasColumn('post_comments', 'is_team')) {
                $table->boolean('is_team')->default(false); // réponse du Bureau de Pilotage depuis l'admin
                $table->timestamp('reply_notified_at')->nullable();
            }
        });
        Schema::table('committee_applications', function (Blueprint $table) {
            if (! Schema::hasColumn('committee_applications', 'linkedin')) {
                $table->string('linkedin', 255)->nullable();
            }
        });
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'linkedin')) {
                $table->string('linkedin', 255)->nullable();
            }
            if (! Schema::hasColumn('users', 'team_country')) {
                $table->string('team_country', 60)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(array_values(array_filter(['linkedin', 'team_country'], fn ($c) => Schema::hasColumn('users', $c)))));
        Schema::table('committee_applications', fn (Blueprint $t) => Schema::hasColumn('committee_applications', 'linkedin') ? $t->dropColumn('linkedin') : null);
        Schema::table('speakers', fn (Blueprint $t) => Schema::hasColumn('speakers', 'registration_id') ? $t->dropColumn('registration_id') : null);
    }
};
