<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        $tables = ['newsletters', 'newsletter_campaigns', 'newsletter_attachments', 'newsletter_deliveries'];
        $present = array_filter($tables, fn ($table) => Schema::hasTable($table));
        if (count($present) === count($tables)) {
            // Tables installées par le SQL alternatif : ne pas les recréer.
            foreach ([
                'newsletters' => ['email', 'status', 'sources', 'consent_note', 'consented_at', 'unsubscribed_at'],
                'newsletter_campaigns' => ['title', 'subject', 'body', 'sources', 'status', 'web_expires_at'],
                'newsletter_attachments' => ['newsletter_campaign_id', 'stored_name', 'download_name', 'mime', 'bytes'],
                'newsletter_deliveries' => ['newsletter_campaign_id', 'newsletter_id', 'email', 'token_hash', 'token_ciphertext', 'status', 'attempts'],
            ] as $table => $columns) {
                if (! Schema::hasColumns($table, $columns)) { throw new RuntimeException('Structure newsletter incompatible : '.$table); }
            }
            return;
        }
        if (count($present) > 0) { throw new RuntimeException('Installation newsletter partielle : inspecter les tables avant de poursuivre.'); }
        // Base de test SQLite : même structure, écrite avec le constructeur de schéma.
        // MySQL / MariaDB (production) : SQL d'origine inchangé ci-dessous.
        if (DB::getDriverName() === 'sqlite') {
            $this->createPortable();
            return;
        }
        $sql = <<<'SQL'
CREATE TABLE `newsletters` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `name` VARCHAR(255) NULL,
 `email` VARCHAR(254) NOT NULL,
 `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
 `sources` JSON NOT NULL,
 `consent_note` TEXT NULL,
 `consented_at` TIMESTAMP NULL,
 `unsubscribed_at` TIMESTAMP NULL,
 `created_at` TIMESTAMP NULL,
 `updated_at` TIMESTAMP NULL,
 PRIMARY KEY (`id`), UNIQUE KEY `newsletters_email_unique` (`email`),
 KEY `newsletters_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `newsletter_campaigns` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `title` VARCHAR(150) NOT NULL,
 `subject` VARCHAR(150) NOT NULL,
 `body` LONGTEXT NOT NULL,
 `sources` JSON NOT NULL,
 `status` VARCHAR(20) NOT NULL DEFAULT 'draft',
 `queued_at` TIMESTAMP NULL,
 `finished_at` TIMESTAMP NULL,
 `web_expires_at` TIMESTAMP NULL,
 `created_at` TIMESTAMP NULL,
 `updated_at` TIMESTAMP NULL,
 PRIMARY KEY (`id`), KEY `newsletter_campaigns_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `newsletter_attachments` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `newsletter_campaign_id` BIGINT UNSIGNED NOT NULL,
 `stored_name` VARCHAR(100) NOT NULL,
 `download_name` VARCHAR(180) NOT NULL,
 `mime` VARCHAR(150) NOT NULL,
 `bytes` BIGINT UNSIGNED NOT NULL,
 `created_at` TIMESTAMP NULL,
 `updated_at` TIMESTAMP NULL,
 PRIMARY KEY (`id`),
 UNIQUE KEY `newsletter_attachments_stored_unique` (`stored_name`),
 CONSTRAINT `newsletter_attachments_campaign_fk` FOREIGN KEY (`newsletter_campaign_id`) REFERENCES `newsletter_campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `newsletter_deliveries` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `newsletter_campaign_id` BIGINT UNSIGNED NOT NULL,
 `newsletter_id` BIGINT UNSIGNED NOT NULL,
 `email` VARCHAR(254) NOT NULL,
 `token_hash` CHAR(64) NOT NULL,
 `token_ciphertext` TEXT NOT NULL,
 `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
 `attempts` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 `processing_at` TIMESTAMP NULL,
 `sent_at` TIMESTAMP NULL,
 `error` TEXT NULL,
 `created_at` TIMESTAMP NULL,
 `updated_at` TIMESTAMP NULL,
 PRIMARY KEY (`id`),
 UNIQUE KEY `newsletter_delivery_recipient_unique` (`newsletter_campaign_id`,`email`),
 UNIQUE KEY `newsletter_delivery_token_unique` (`token_hash`),
 KEY `newsletter_deliveries_status_index` (`status`),
 CONSTRAINT `newsletter_deliveries_campaign_fk` FOREIGN KEY (`newsletter_campaign_id`) REFERENCES `newsletter_campaigns` (`id`) ON DELETE CASCADE,
 CONSTRAINT `newsletter_deliveries_subscriber_fk` FOREIGN KEY (`newsletter_id`) REFERENCES `newsletters` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;
        foreach (explode(';', $sql) as $statement) {
            if (trim($statement) !== '') { DB::unprepared($statement); }
        }
    }
    private function createPortable(): void
    {
        Schema::create('newsletters', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('email', 254)->unique();
            $t->string('status', 20)->default('pending')->index();
            $t->json('sources');
            $t->text('consent_note')->nullable();
            $t->timestamp('consented_at')->nullable();
            $t->timestamp('unsubscribed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('newsletter_campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('title', 150);
            $t->string('subject', 150);
            $t->longText('body');
            $t->json('sources');
            $t->string('status', 20)->default('draft')->index();
            $t->timestamp('queued_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamp('web_expires_at')->nullable();
            $t->timestamps();
        });
        Schema::create('newsletter_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('newsletter_campaign_id')->constrained('newsletter_campaigns')->cascadeOnDelete();
            $t->string('stored_name', 100)->unique();
            $t->string('download_name', 180);
            $t->string('mime', 150);
            $t->unsignedBigInteger('bytes');
            $t->timestamps();
        });
        Schema::create('newsletter_deliveries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('newsletter_campaign_id')->constrained('newsletter_campaigns')->cascadeOnDelete();
            $t->foreignId('newsletter_id')->constrained('newsletters');
            $t->string('email', 254);
            $t->char('token_hash', 64)->unique();
            $t->text('token_ciphertext');
            $t->string('status', 20)->default('pending')->index();
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->timestamp('processing_at')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->text('error')->nullable();
            $t->timestamps();
            $t->unique(['newsletter_campaign_id', 'email'], 'newsletter_delivery_recipient_unique');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Retour arrière destructif désactivé : sauvegarder et traiter les données newsletter explicitement.');
    }
};
