<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Blog : réponses aux commentaires, réactions, modification ou suppression par l'auteur pendant 2 minutes
 * (historique conservé pour l'admin), et galerie photo en bas des articles.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('post_comments', function (Blueprint $table) {
            if (! Schema::hasColumn('post_comments', 'parent_id')) {
                $table->foreignId('parent_id')->nullable()->after('post_id')->constrained('post_comments')->cascadeOnDelete();
                $table->timestamp('edited_at')->nullable()->after('ip_hash');
            }
        });
        if (! Schema::hasTable('post_comment_reactions')) {
            Schema::create('post_comment_reactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('post_comment_id')->constrained('post_comments')->cascadeOnDelete();
                $table->string('kind', 12);
                $table->string('visitor', 64);
                $table->timestamps();
                $table->unique(['post_comment_id', 'visitor']);
            });
        }
        if (! Schema::hasTable('post_comment_revisions')) {
            Schema::create('post_comment_revisions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('post_comment_id')->constrained('post_comments')->cascadeOnDelete();
                $table->string('action', 12); // modification | suppression
                $table->text('old_body');
                $table->text('new_body')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
        Schema::table('posts', function (Blueprint $table) {
            if (! Schema::hasColumn('posts', 'gallery')) {
                $table->string('gallery', 60)->nullable()->after('cover_path'); // dossier de la Galerie montré en bas de l'article
            }
        });
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $t) => Schema::hasColumn('posts', 'gallery') ? $t->dropColumn('gallery') : null);
        Schema::dropIfExists('post_comment_revisions');
        Schema::dropIfExists('post_comment_reactions');
        Schema::table('post_comments', function (Blueprint $table) {
            if (Schema::hasColumn('post_comments', 'parent_id')) {
                $table->dropConstrainedForeignId('parent_id');
                $table->dropColumn('edited_at');
            }
        });
    }
};
