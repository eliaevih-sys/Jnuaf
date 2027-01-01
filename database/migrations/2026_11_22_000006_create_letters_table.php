<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Courriers du pôle Partenariats & Sponsoring : invitations et demandes, avec lettre PDF générée. */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('letters')) {
            Schema::create('letters', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('country', 60);
                $table->string('kind', 20);            // invitation | demande
                $table->string('audience', 20);        // personne | entreprise | personnalite | institution
                $table->string('request_type', 30)->nullable(); // financement | partenariat | sponsoring | mecenat | parrainage | intervention
                $table->string('civility', 20)->nullable();
                $table->string('recipient_name', 150);
                $table->string('recipient_title', 150)->nullable();
                $table->string('recipient_org', 150)->nullable();
                $table->string('recipient_email', 190);
                $table->string('subject', 200);
                $table->text('mail_body');
                $table->text('letter_body');
                $table->string('status', 20)->default('draft'); // draft | pending | sent | failed | rejected
                $table->string('review_note', 500)->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('sent_at')->nullable();
                $table->string('error', 500)->nullable();
                $table->timestamps();
                $table->index(['country', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('letters');
    }
};
