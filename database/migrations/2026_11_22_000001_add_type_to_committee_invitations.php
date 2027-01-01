<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Type d'invitation (membres / focal) : la relance renvoie le bon texte à chacun.
 * Non destructive : colonne vide ajoutée.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('committee_invitations', 'type')) {
            Schema::table('committee_invitations', function (Blueprint $table) {
                $table->string('type', 20)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('committee_invitations', 'type')) {
            Schema::table('committee_invitations', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }
};
