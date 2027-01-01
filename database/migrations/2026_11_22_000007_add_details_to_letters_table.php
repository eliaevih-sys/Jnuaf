<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Courriers : formule d'appel, thème d'intervention, montant demandé, mention des pièces jointes et fichiers joints. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            if (! Schema::hasColumn('letters', 'salutation')) {
                $table->string('salutation', 150)->nullable()->after('recipient_email');
                $table->string('topic', 200)->nullable()->after('salutation');
                $table->string('amount', 80)->nullable()->after('topic');
                $table->string('attachments_note', 255)->nullable()->after('amount');
                $table->text('files')->nullable()->after('attachments_note'); // JSON : PDF joints (stockés hors du site)
            }
        });
    }

    public function down(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            if (Schema::hasColumn('letters', 'salutation')) {
                $table->dropColumn(['salutation', 'topic', 'amount', 'attachments_note', 'files']);
            }
        });
    }
};
