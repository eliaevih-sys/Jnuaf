<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Commentaires des articles : publiés automatiquement si le texte est sain, sinon mis en attente de modération. */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('post_comments')) {
            Schema::create('post_comments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
                $table->string('first_name', 80);
                $table->string('last_name', 80);
                $table->string('email', 190);
                $table->text('body');
                $table->string('status', 20)->default('pending');
                $table->string('flag_reason', 190)->nullable();
                $table->string('ip_hash', 64)->nullable();
                $table->timestamps();
                $table->index(['post_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('post_comments');
    }
};
