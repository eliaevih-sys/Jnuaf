<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 38 : photos du carrousel choisies dans l'éditeur d'article ; chiffres d'impact publics (valeur + période + source + date).
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('posts', 'gallery_images')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->text('gallery_images')->nullable()->after('gallery');
            });
        }
        if (! Schema::hasTable('impact_figures')) {
            Schema::create('impact_figures', function (Blueprint $table) {
                $table->id();
                $table->string('label', 120);
                $table->string('value', 40);
                $table->string('period', 80)->nullable();
                $table->string('source', 200);
                $table->date('verified_at');
                $table->string('icon', 16)->nullable();
                $table->unsignedSmallInteger('position')->default(0);
                $table->boolean('is_published')->default(false);
                $table->timestamps();
            });
        }
        // Pages préparées (masquées) : visibles dans Admin → Pages, « Bientôt » dans le menu.
        $pages = ['impact' => 'Impact', 'agenda' => 'Agenda', 'resources' => 'Ressources', 'stories' => 'Témoignages',
            'route' => 'Ma route JNUAF', 'mentors' => 'Mentorat', 'campus' => 'Organiser sur mon campus', 'press' => 'Presse'];
        foreach ($pages as $key => $label) {
            if (! \Illuminate\Support\Facades\DB::table('public_pages')->where('page_key', $key)->exists()) {
                \Illuminate\Support\Facades\DB::table('public_pages')->insert(['page_key' => $key, 'label' => $label, 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        \Illuminate\Support\Facades\Cache::forget('public_pages_map');
    }

    public function down(): void
    {
        \Illuminate\Support\Facades\DB::table('public_pages')->whereIn('page_key', ['impact', 'agenda', 'resources', 'stories', 'route', 'mentors', 'campus', 'press'])->delete();
        Schema::dropIfExists('impact_figures');
        if (Schema::hasColumn('posts', 'gallery_images')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->dropColumn('gallery_images');
            });
        }
    }
};
