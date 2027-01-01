<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 29 : réponses en fil (on sait à quel message exact on répond) et jeton d'auteur
 * (cookie signé : seul le navigateur qui a écrit le commentaire peut le modifier),
 * libellé « Intervenant(e)s » de la page publique.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('post_comments', function (Blueprint $table) {
            if (! Schema::hasColumn('post_comments', 'reply_to_id')) {
                $table->unsignedBigInteger('reply_to_id')->nullable()->after('parent_id')->index();
            }
            if (! Schema::hasColumn('post_comments', 'author_token')) {
                $table->string('author_token', 64)->nullable()->after('ip_hash');
            }
        });

        // Réponses existantes : elles répondaient au commentaire principal.
        DB::table('post_comments')->whereNotNull('parent_id')->whereNull('reply_to_id')->update(['reply_to_id' => DB::raw('parent_id')]);

        if (Schema::hasTable('public_pages')) {
            DB::table('public_pages')->where('page_key', 'speakers')->where('label', 'Intervenantes')->update(['label' => 'Intervenant(e)s']);
        }

        // Réponse de la FAQ du chatbot qui citait les profils d'inscription.
        if (Schema::hasTable('chatbot_faqs')) {
            DB::table('chatbot_faqs')->where('answer', 'like', '%mentor ou intervenante)%')
                ->update(['answer' => DB::raw("REPLACE(answer, 'mentor ou intervenante)', 'mentor ou intervenant(e))')")]);
        }
    }

    public function down(): void
    {
        Schema::table('post_comments', function (Blueprint $table) {
            if (Schema::hasColumn('post_comments', 'reply_to_id')) {
                $table->dropIndex(['reply_to_id']);
                $table->dropColumn('reply_to_id');
            }
            if (Schema::hasColumn('post_comments', 'author_token')) {
                $table->dropColumn('author_token');
            }
        });
        if (Schema::hasTable('public_pages')) {
            DB::table('public_pages')->where('page_key', 'speakers')->where('label', 'Intervenant(e)s')->update(['label' => 'Intervenantes']);
        }
    }
};
