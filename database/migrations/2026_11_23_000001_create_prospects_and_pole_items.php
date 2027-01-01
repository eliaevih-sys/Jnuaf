<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Outils des pôles :
 *  - prospects : entreprises à démarcher (pôle Partenariats), par pays ;
 *  - pole_items : tableau de travail de chaque pôle et de chaque pays (publications, besoins, demandes,
 *    établissements de la Tournée, sessions…), avec responsable, échéance et statut.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('prospects')) {
            Schema::create('prospects', function (Blueprint $table) {
                $table->id();
                $table->string('country', 60);
                $table->string('company', 150);
                $table->string('sector', 100)->nullable();
                $table->string('budget', 80)->nullable();
                $table->string('event_types', 200)->nullable();
                $table->string('channel', 150)->nullable();
                $table->string('website', 255)->nullable();
                $table->string('contact_name', 150)->nullable();
                $table->string('contact_email', 190)->nullable();
                $table->string('contact_phone', 40)->nullable();
                $table->boolean('priority')->default(false);
                $table->string('status', 20)->default('a_contacter');
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('last_contact_at')->nullable();
                $table->date('next_action_on')->nullable();
                $table->text('notes')->nullable();
                $table->string('source', 30)->default('manuel');
                $table->timestamps();
                $table->unique(['country', 'company']);
                $table->index(['country', 'status']);
            });
        }
        Schema::table('letters', function (Blueprint $table) {
            if (! Schema::hasColumn('letters', 'prospect_id')) {
                $table->foreignId('prospect_id')->nullable()->after('user_id')->constrained('prospects')->nullOnDelete();
            }
        });
        if (! Schema::hasTable('pole_items')) {
            Schema::create('pole_items', function (Blueprint $table) {
                $table->id();
                $table->string('pole', 40);          // clé du pôle (communication, programmes, logistique…)
                $table->string('country', 60);
                $table->string('type', 30);
                $table->string('title', 200);
                $table->text('details')->nullable();
                $table->string('channel', 60)->nullable();   // réseau, lieu, établissement…
                $table->string('quantity', 60)->nullable();  // coût, nombre d'élèves, durée…
                $table->date('due_on')->nullable();
                $table->string('status', 20)->default('a_faire');
                $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_pole', 40)->nullable(); // demande venant d'un autre pôle
                $table->timestamps();
                $table->index(['pole', 'country', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pole_items');
        Schema::table('letters', function (Blueprint $table) {
            if (Schema::hasColumn('letters', 'prospect_id')) {
                $table->dropConstrainedForeignId('prospect_id');
            }
        });
        Schema::dropIfExists('prospects');
    }
};
