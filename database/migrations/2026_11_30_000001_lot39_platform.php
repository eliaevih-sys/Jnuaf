<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 39 (regroupe les lots prévus 39, 40, 41) : contenus (ressources, témoignages, presse, mentors, kit campus),
 * demandes d'intervention, demandes de mentorat, questionnaire de satisfaction, autorisation parentale (moins de 15 ans),
 * suivi des envois automatiques, tunnel partenaire (type d'organisation, offres). Rien n'est supprimé.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('content_items')) {
            Schema::create('content_items', function (Blueprint $t) {
                $t->id();
                $t->string('type', 20)->index();
                $t->string('title', 200);
                $t->string('slug', 210);
                $t->string('summary', 500)->nullable();
                $t->text('body')->nullable();
                $t->string('category', 80)->nullable();
                $t->string('country', 60)->nullable();
                $t->string('city', 80)->nullable();
                $t->string('url', 255)->nullable();
                $t->string('file_path', 255)->nullable();
                $t->string('image_path', 255)->nullable();
                $t->text('meta')->nullable();
                $t->boolean('is_published')->default(false);
                $t->unsignedSmallInteger('position')->default(0);
                $t->timestamp('published_at')->nullable();
                $t->timestamps();
                $t->unique(['type', 'slug']);
            });
        }
        if (! Schema::hasTable('intervention_requests')) {
            Schema::create('intervention_requests', function (Blueprint $t) {
                $t->id();
                $t->string('school', 160);
                $t->string('school_type', 30);
                $t->string('city', 80);
                $t->string('country', 60);
                $t->string('contact_name', 120);
                $t->string('contact_role', 120)->nullable();
                $t->string('email', 150);
                $t->string('phone', 30)->nullable();
                $t->unsignedInteger('audience_size')->nullable();
                $t->string('wished_period', 120)->nullable();
                $t->text('message');
                $t->string('status', 20)->default('new');
                $t->text('notes')->nullable();
                $t->timestamp('consented_at')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('mentor_requests')) {
            Schema::create('mentor_requests', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('content_item_id')->index();
                $t->string('name', 120);
                $t->string('email', 150);
                $t->string('profile', 40);
                $t->text('message');
                $t->string('status', 20)->default('new');
                $t->timestamp('consented_at')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('survey_responses')) {
            Schema::create('survey_responses', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('registration_id')->unique();
                $t->unsignedTinyInteger('score');
                $t->boolean('would_return')->nullable();
                $t->text('liked')->nullable();
                $t->text('improve')->nullable();
                $t->timestamps();
            });
        }
        Schema::table('registrations', function (Blueprint $t) {
            if (! Schema::hasColumn('registrations', 'under15')) {
                $t->boolean('under15')->default(false);
                $t->string('parent_name', 120)->nullable();
                $t->string('parent_email', 150)->nullable();
                $t->string('parent_token_hash', 64)->nullable();
                $t->timestamp('parent_consent_at')->nullable();
            }
            if (! Schema::hasColumn('registrations', 'day_before_sent_at')) {
                $t->timestamp('day_before_sent_at')->nullable();
                $t->timestamp('survey_sent_at')->nullable();
            }
        });
        Schema::table('partner_inquiries', function (Blueprint $t) {
            if (! Schema::hasColumn('partner_inquiries', 'org_type')) {
                $t->string('org_type', 40)->nullable();
                $t->text('offers')->nullable();
            }
        });
        // Page « English » préparée (masquée).
        if (! DB::table('public_pages')->where('page_key', 'en')->exists()) {
            DB::table('public_pages')->insert(['page_key' => 'en', 'label' => 'English', 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
        }
        \Illuminate\Support\Facades\Cache::forget('public_pages_map');
    }

    public function down(): void
    {
        Schema::dropIfExists('content_items');
        Schema::dropIfExists('intervention_requests');
        Schema::dropIfExists('mentor_requests');
        Schema::dropIfExists('survey_responses');
        Schema::table('registrations', function (Blueprint $t) {
            foreach (['under15', 'parent_name', 'parent_email', 'parent_token_hash', 'parent_consent_at', 'day_before_sent_at', 'survey_sent_at'] as $c) {
                if (Schema::hasColumn('registrations', $c)) {
                    $t->dropColumn($c);
                }
            }
        });
        Schema::table('partner_inquiries', function (Blueprint $t) {
            foreach (['org_type', 'offers'] as $c) {
                if (Schema::hasColumn('partner_inquiries', $c)) {
                    $t->dropColumn($c);
                }
            }
        });
        DB::table('public_pages')->where('page_key', 'en')->delete();
    }
};
