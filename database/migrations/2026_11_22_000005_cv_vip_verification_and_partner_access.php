<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Boîte à CV : deux boîtes. « vip » = participant·e vérifié·e (badge généré et scanné à l'entrée),
 * visible des partenaires autorisés ; « libre » = dépôt ouvert, géré uniquement par le Bureau de Pilotage.
 * Accès des partenaires à la Boîte VIP, par partage d'espace partenaire et par pays.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('cv_submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('cv_submissions', 'box')) {
                $table->string('box', 10)->default('libre')->after('id');
                $table->foreignId('registration_id')->nullable()->after('box')->constrained('registrations')->nullOnDelete();
                $table->timestamp('verified_at')->nullable()->after('consent_at');
                $table->index(['box', 'country']);
            }
        });
        DB::table('cv_submissions')->whereNull('verified_at')->update(['box' => 'libre']);

        if (! Schema::hasTable('partner_cv_access')) {
            Schema::create('partner_cv_access', function (Blueprint $table) {
                $table->id();
                $table->foreignId('partner_share_id')->unique()->constrained('partner_shares')->cascadeOnDelete();
                $table->text('countries')->nullable(); // JSON ; vide = tous les pays
                $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_cv_access');
        Schema::table('cv_submissions', function (Blueprint $table) {
            if (Schema::hasColumn('cv_submissions', 'box')) {
                $table->dropConstrainedForeignId('registration_id');
                $table->dropIndex(['box', 'country']);
                $table->dropColumn(['box', 'verified_at']);
            }
        });
    }
};
