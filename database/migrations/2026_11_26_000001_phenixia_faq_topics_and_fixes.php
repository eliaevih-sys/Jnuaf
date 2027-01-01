<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lots 31-32 : questions-réponses de PHENIXIA (seule source de ses réponses et de la page FAQ).
 * - Colonne « sous-sujet ».
 * - Rangement : les 5 questions de l'ancien thème « FAQ » rejoignent leur vrai sujet ; le doublon « comité » est masqué.
 * - Textes : plus de candidature par WhatsApp ; inscription bénévoles/mentors/intervenant(e)s en candidature ; contact@.
 * Rien n'est supprimé.
 */
return new class extends Migration {
    private function set(string $question, array $values): void
    {
        DB::table('chatbot_faqs')->where('question', $question)->update($values + ['updated_at' => now()]);
    }

    public function up(): void
    {
        if (! Schema::hasTable('chatbot_faqs')) {
            return;
        }
        if (! Schema::hasColumn('chatbot_faqs', 'subcategory')) {
            Schema::table('chatbot_faqs', function (Blueprint $table) {
                $table->string('subcategory', 60)->nullable()->after('category');
            });
        }

        $this->set("Comment rejoindre le comité d'organisation ?", ['active' => 0]); // doublon de la question du thème « Participer »
        $this->set("Dois-je créer un compte pour m'inscrire ?", ['category' => 'Participer', 'subcategory' => 'S’inscrire']);
        $this->set("L'inscription est-elle payante ?", ['category' => 'Participer', 'subcategory' => 'S’inscrire']);
        $this->set('Comment fonctionne le badge ?', ['category' => 'Participer', 'subcategory' => 'S’inscrire']);
        $this->set('Que deviennent mes données ?', ['category' => 'Données']);
        $this->set('Comment m’inscrire à la JNUAF ?', [
            'subcategory' => 'S’inscrire',
            'answer' => 'Remplissez le formulaire de la page « Inscription » en choisissant votre profil et votre territoire. Participantes : vous recevez aussitôt un e-mail de confirmation avec votre badge et son QR code, à présenter à l’entrée. Bénévoles, mentors et intervenant(e)s : votre candidature est étudiée par l’équipe, et le badge arrive dès sa validation.',
        ]);
        $this->set('Comment rejoindre le comité d’organisation ?', ['subcategory' => 'S’engager']);
        $this->set('Qu’est-ce qu’un Point focal ?', ['subcategory' => 'S’engager']);
        $this->set('Qu’est-ce que la Boîte à CV VIP ?', ['subcategory' => 'Stage et emploi']);
        $this->set('Comment contacter la JNUAF ?', [
            'answer' => 'Par e-mail à contact@jnuaf.org, ou par WhatsApp : Côte d’Ivoire +225 07 77 20 08 73, France +33 7 46 38 98 23. Vous pouvez aussi demander ici à parler à un membre de l’équipe.',
        ]);
        // Toute candidature passe par le site : retrait de la mention WhatsApp, où qu'elle soit.
        DB::table('chatbot_faqs')->where('answer', 'like', '%, ou envoyez-les par WhatsApp%')
            ->update(['answer' => DB::raw("REPLACE(answer, ', ou envoyez-les par WhatsApp', '')")]);
    }

    public function down(): void
    {
        if (Schema::hasTable('chatbot_faqs') && Schema::hasColumn('chatbot_faqs', 'subcategory')) {
            Schema::table('chatbot_faqs', function (Blueprint $table) {
                $table->dropColumn('subcategory');
            });
        }
        // Les rangements et textes corrigés sont conservés (contenu éditorial, modifiable dans l'admin).
    }
};
