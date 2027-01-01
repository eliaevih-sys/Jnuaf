<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - partner_logo_submissions : logo déposé par un partenaire dans son espace, publié en un clic par le Bureau ;
 * - drive_files : drive du comité (personnel, pays, commun à toute la JNUAF), fichiers stockés hors du site.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('partner_logo_submissions')) {
            Schema::create('partner_logo_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('partner_share_id')->constrained('partner_shares')->cascadeOnDelete();
                $table->string('name', 150);
                $table->string('url', 255)->nullable();
                $table->string('stored', 80);
                $table->string('mime', 40);
                $table->string('status', 20)->default('pending'); // pending | published | rejected
                $table->foreignId('sponsor_logo_id')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('drive_files')) {
            Schema::create('drive_files', function (Blueprint $table) {
                $table->id();
                $table->string('space', 10);           // perso | pays | jnuaf
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete(); // auteur (et propriétaire pour « perso »)
                $table->string('country', 60)->nullable(); // pour l'espace « pays »
                $table->string('folder', 80)->default('');
                $table->string('name', 190);
                $table->string('stored', 80)->unique();
                $table->unsignedBigInteger('bytes');
                $table->string('mime', 100)->nullable();
                $table->timestamps();
                $table->index(['space', 'country']);
                $table->index(['space', 'owner_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('drive_files');
        Schema::dropIfExists('partner_logo_submissions');
    }
};
