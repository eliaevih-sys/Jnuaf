<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Boîte à CV VIP : CV déposés pour être proposés aux partenaires (stages, alternances, emplois). */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('cv_submissions')) {
            Schema::create('cv_submissions', function (Blueprint $table) {
                $table->id();
                $table->string('full_name', 150);
                $table->string('email', 190)->unique();
                $table->string('phone', 40)->nullable();
                $table->string('country', 60);
                $table->string('city', 80)->nullable();
                $table->string('level', 60);
                $table->string('field', 120);
                $table->string('seeking', 30);
                $table->string('linkedin', 255)->nullable();
                $table->string('cv_path', 255);
                $table->string('status', 20)->default('new');
                $table->text('notes')->nullable();
                $table->timestamp('consent_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cv_submissions');
    }
};
