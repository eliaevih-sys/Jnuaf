<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Compteur de visites du site public : un total par jour (aucune donnée personnelle). */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('site_visits')) {
            Schema::create('site_visits', function (Blueprint $table) {
                $table->date('day')->primary();
                $table->unsignedBigInteger('views')->default(0);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_visits');
    }
};
