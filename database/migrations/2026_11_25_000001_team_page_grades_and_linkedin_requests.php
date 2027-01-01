<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 30 : page Équipe pilotée depuis « Grades du comité ».
 * - Comptes sans candidature : grade affiché (team_grade) et pôle de rattachement (team_pole_group),
 *   comme pour les membres issus d'une candidature (grade + pôle).
 * - Demande du lien LinkedIn aux personnes inscrites avant que le champ n'existe : date d'envoi.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'team_grade')) {
                $table->string('team_grade', 20)->nullable()->after('team_pole');
            }
            if (! Schema::hasColumn('users', 'team_pole_group')) {
                $table->string('team_pole_group', 120)->nullable()->after('team_grade');
            }
            if (! Schema::hasColumn('users', 'linkedin_requested_at')) {
                $table->timestamp('linkedin_requested_at')->nullable();
            }
        });
        Schema::table('committee_applications', function (Blueprint $table) {
            if (! Schema::hasColumn('committee_applications', 'linkedin_requested_at')) {
                $table->timestamp('linkedin_requested_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('committee_applications', function (Blueprint $table) {
            if (Schema::hasColumn('committee_applications', 'linkedin_requested_at')) {
                $table->dropColumn('linkedin_requested_at');
            }
        });
        Schema::table('users', function (Blueprint $table) {
            foreach (['team_grade', 'team_pole_group', 'linkedin_requested_at'] as $c) {
                if (Schema::hasColumn('users', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
