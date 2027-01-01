<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Ajoute au chatbot des questions-réponses rédigées à partir des documents de la JNUAF
 * (dossiers 2023, plan d'action 2026-2027, plan de communication 2026, TDR Point Focal).
 * N'écrase jamais une question déjà présente.
 */
class ImportJnuafFaq extends Command
{
    protected $signature = 'chatbot:import-faq-jnuaf {--dry-run : Lister sans rien ajouter}';

    protected $description = 'Ajoute au chatbot les FAQ issues des documents officiels de la JNUAF';

    public static function faqs(): array
    {
        return [
            ['À propos', 'Qu’est-ce que la JNUAF ?', 'La Journée du Numérique au Féminin (#JNUAF.ORG) est une initiative qui promeut la place des femmes dans les métiers du numérique : elle inspire les jeunes filles dès le collège, les accompagne pendant leurs études et facilite leur insertion dans la tech, en Afrique et en Europe.', 'jnuaf présentation association mission numérique féminin', 'c est quoi la jnuaf|que fait la jnuaf|présentation jnuaf'],
            ['À propos', 'Depuis quand existe la JNUAF ?', 'La JNUAF est née en 2021 à Abidjan. Trois éditions s’y sont tenues (2021 à l’Université de Cocody, 2022 à l’Hôtel Gestone, 2023 à la Cité Rouge de Cocody), puis une première édition en France le 23 avril 2026 au campus ESEO de Paris-Vélizy.', 'histoire création 2021 abidjan éditions', 'historique jnuaf|anciennes éditions|quand a commencé la jnuaf'],
            ['Éditions', 'Comment s’est passée la JNUAF Paris 2026 ?', 'Le 23 avril 2026, au campus ESEO de Paris-Vélizy, plus de 100 participantes ont rencontré 18 intervenants (dont Capgemini, Airbus Protect et NXP) autour du thème « L’IA pour le développement : les filles façonnent l’avenir numérique » : conférences, panels, ateliers, Boîte à CV VIP et Mur des mentors.', 'paris 2026 eseo vélizy bilan', 'édition paris|jnuaf france|eseo 2026'],
            ['Éditions', 'Qu’est-ce que la Tournée du Numérique ?', 'C’est le programme 2026-2027 de la JNUAF : des interventions dans les collèges, lycées et campus (ateliers, initiation au code, déconstruction des stéréotypes) avant le grand temps fort de la JNUAF 2027 sur nos territoires d’Afrique et d’Europe.', 'tournée numérique 2026 2027 collèges lycées', 'tournée du numérique|caravane du numérique'],
            ['Participer', 'Comment m’inscrire à la JNUAF ?', 'Remplissez le formulaire de la page « Inscription » en choisissant votre profil (participante, bénévole, mentor ou intervenant(e)) et votre territoire. Vous recevez aussitôt un e-mail de confirmation avec votre badge et son QR code, à présenter à l’entrée.', 'inscription inscrire badge qr participer', 'comment participer|je veux m inscrire|réserver ma place'],
            ['Participer', 'Comment rejoindre le comité d’organisation ?', 'Déposez votre candidature sur la page « Comité » avec un CV, une lettre de motivation et une photo, en indiquant le pôle souhaité. Le Bureau de Pilotage étudie chaque dossier et vous recontacte.', 'comité organisation bénévole candidature pôle', 'devenir bénévole|rejoindre l équipe|candidater au comité'],
            ['Participer', 'Qu’est-ce qu’un Point focal ?', 'Le Point focal est le représentant officiel de la JNUAF dans sa ville : il organise les activités de la Tournée du Numérique, mobilise les participantes, noue les partenariats locaux et anime l’équipe de bénévoles. Mandat bénévole d’un an, renouvelable. Villes recherchées : Dijon, Angers, Brest, Casablanca, Bouaké et Dakar. Candidature sur la page « Comité », pôle « Point focal ».', 'point focal représentant ville tdr', 'devenir point focal|représenter la jnuaf'],
            ['Participer', 'Qu’est-ce que la Boîte à CV VIP ?', 'La Boîte à CV VIP permet de déposer votre CV (PDF) une seule fois : le Bureau de Pilotage le présente aux entreprises partenaires qui recrutent en stage, en alternance ou en premier emploi. Votre CV n’est jamais publié sur le site. Rendez-vous sur la page « Boîte à CV VIP ».', 'cv boîte stage alternance emploi recrutement', 'déposer mon cv|trouver un stage|offres emploi'],
            ['Partenaires', 'Comment devenir partenaire de la JNUAF ?', 'Remplissez le formulaire de la page « Partenaires ». La présidence de votre zone (Afrique ou Europe) vous recontacte pour construire une proposition adaptée, puis vous ouvre l’espace partenaires (dossier de partenariat, documents et suivi).', 'partenaire sponsor mécénat soutenir', 'sponsoriser|financer la jnuaf|devenir sponsor'],
            ['Partenaires', 'Que gagne une entreprise partenaire ?', 'Un accès à des talents féminins via la Boîte à CV VIP, une valorisation de votre marque employeur et de vos engagements RSE (ODD 5 et 10), l’intervention de vos collaboratrices comme role models, et une visibilité sur nos supports et événements en France et en Afrique.', 'avantages partenaire rse marque employeur visibilité', 'pourquoi devenir partenaire|bénéfices partenariat'],
            ['Pratique', 'Où la JNUAF est-elle présente ?', 'La JNUAF agit en Côte d’Ivoire, en France, au Sénégal et au Maroc. Les villes de l’édition en cours sont affichées sur la page d’accueil et dans le formulaire d’inscription.', 'pays villes territoires présence', 'dans quels pays|quelles villes'],
            ['Pratique', 'Comment contacter la JNUAF ?', 'Par WhatsApp : Côte d’Ivoire +225 07 77 20 08 73, France +33 7 46 38 98 23, ou via les formulaires du site (inscription, comité, partenaires). Les réseaux sociaux sont accessibles en bas de chaque page.', 'contact téléphone whatsapp joindre', 'numéro de téléphone|comment vous joindre'],
        ];
    }

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $added = 0;

        foreach (self::faqs() as [$category, $question, $answer, $keywords, $variants]) {
            $exists = DB::table('chatbot_faqs')->whereRaw('LOWER(question) = ?', [mb_strtolower($question)])->exists();
            $this->line(($exists ? ' - déjà présente : ' : ($dry ? ' + à ajouter : ' : ' + ajoutée : ')).$question);
            if ($exists || $dry) {
                continue;
            }
            DB::table('chatbot_faqs')->insert([
                'category' => $category, 'question' => $question, 'answer' => $answer,
                'keywords' => $keywords, 'variants' => str_replace('|', "\n", $variants),
                'active' => 1, 'source' => 'documents', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $added++;
        }

        $this->info(($dry ? '[simulation] ' : '').$added.' question(s) ajoutée(s).');

        return self::SUCCESS;
    }
}
