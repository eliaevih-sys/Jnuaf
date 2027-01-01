<?php

namespace App\Support;

use App\Models\Territory;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Textes de départ des courriers, rédigés dans le style des courriers JNUAF déjà envoyés
 * (demandes de partenariat, d'aide, de parrainage ; invitations d'écoles, de panélistes, de personnalités).
 * Adaptés au pays du membre (ville, signataire, coordonnées) ; tout reste modifiable avant l'aperçu.
 */
class LetterTemplates
{
    public static function zone(string $country): string
    {
        return $country === 'France' ? 'Europe' : 'Afrique';
    }

    public static function cities(string $country): string
    {
        $cities = Territory::where('is_active', true)->where('country', $country)->orderBy('position')->pluck('city')->all();

        return $cities ? implode(', ', $cities) : $country;
    }

    public static function signatory(string $country): array
    {
        $s = (array) config('jnuaf.letters.signatories.'.$country, []);
        // « Le Président JNUAF <Pays> » ou « La Présidente JNUAF <Pays> » selon le genre choisi dans les Paramètres.
        if (in_array($s['gender'] ?? null, ['m', 'f'], true)) {
            $s['title'] = ($s['gender'] === 'f' ? 'La Présidente' : 'Le Président').' JNUAF '.$country;
        }

        return $s + ['city' => explode(',', self::cities($country))[0], 'title' => 'La Présidence JNUAF '.$country, 'name' => '#JNUAF.ORG', 'phones' => ''];
    }

    /** @return array{subject: string, mail_body: string, letter_body: string, salutation: string, attachments_note: string} */
    public static function draft(array $in, string $country, User $author): array
    {
        $edition = (string) config('jnuaf.edition');
        $date = Carbon::parse(config('jnuaf.event_date'))->translatedFormat('j F Y');
        $city = self::signatory($country)['city'];
        $org = trim((string) ($in['recipient_org'] ?? ''));
        $topic = trim((string) ($in['topic'] ?? ''));
        $amount = trim((string) ($in['amount'] ?? ''));
        $type = $in['request_type'] ?? null;
        $civ = $in['civility'] ?? null;
        $salutation = $civ ?: 'Madame, Monsieur';

        $who = "La Journée du Numérique au Féminin (#JNUAF.ORG) est une initiative née en 2021 à Abidjan, qui se consacre à l’autonomisation des femmes dans le numérique : sensibilisation dès le collège, formation, mentorat et mise en relation avec les entreprises. Après trois éditions en Côte d’Ivoire et une première édition française en 2026 au campus ESEO de Paris-Vélizy, nous préparons la Tournée du Numérique 2026-2027 et la JNUAF {$edition}, dont le temps fort aura lieu le {$date} à {$city}.";

        if ($in['kind'] === 'invitation') {
            [$subject, $body, $mail] = match ($in['audience']) {
                'ecole' => [
                    "Invitation officielle de vos étudiant·es et membres – JNUAF {$edition}",
                    $who."\n\nNous sommes particulièrement heureux de convier ".($org ?: 'votre établissement').", ainsi que ses étudiant·es et membres, à cette édition. Parce que le secteur technologique ne peut plus se passer de la moitié de ses talents, cette journée a une mission claire : démystifier les métiers du numérique, orienter et inspirer la prochaine génération grâce à des role models, et connecter les jeunes talents avec les acteurs de l’industrie.\n\nAu programme : des conférences et panels avec des femmes leaders de la tech, des ateliers pratiques (code, IA, cybersécurité, personal branding), un espace de rencontres avec nos entreprises partenaires et l’accès à notre Boîte à CV pour faciliter la recherche de stages, d’alternances ou d’emplois.\n\nNous serions honorés que votre établissement s’associe à notre démarche en diffusant cette invitation auprès de vos classes et de vos réseaux. L’accès est libre, sur inscription sur notre site jnuaf.org, afin de nous aider à anticiper l’accueil. Bien que l’événement mette les femmes à l’honneur, il est ouvert à toutes et à tous.\n\nNous restons à votre entière disposition pour vous fournir plus de détails ou organiser la venue groupée d’une de vos classes.",
                    "Nous avons le plaisir de vous adresser en pièce jointe notre invitation officielle à la JNUAF {$edition}, le {$date} à {$city}, à l’attention de vos étudiant·es et membres.\n\nNous vous serions reconnaissants de bien vouloir la diffuser au sein de vos classes et de vos réseaux.",
                ],
                'intervenant' => [
                    'Invitation à intervenir'.($topic ? ' : « '.$topic.' »' : ' en tant qu’intervenant(e)')." – JNUAF {$edition}",
                    $who."\n\nCet événement a pour vocation de démystifier les métiers du numérique, d’inspirer les participantes et de promouvoir la mixité dans les technologies. Pour y parvenir, nous avons à cœur de mettre en lumière des figures inspirantes, capables de transmettre leur passion et leur expertise aux futures générations.\n\nC’est pourquoi nous serions extrêmement honorés de vous compter parmi nos intervenant(e)s. Au regard de votre expertise, nous souhaiterions vous confier une intervention, sous forme de conférence ou de panel".($topic ? ", sur la thématique suivante : « {$topic} »" : '').". Votre retour d’expérience constituerait un atout majeur pour nos participantes.\n\nVous trouverez ci-joint la fiche de présentation du projet. Nous nous tenons à votre entière disposition pour échanger de vive voix sur les détails de cette intervention et l’adapter à vos disponibilités.",
                    "Nous serions honorés de vous compter parmi nos intervenant(e)s lors de la JNUAF {$edition}, le {$date} à {$city}. Vous trouverez notre invitation en pièce jointe.\n\nNous restons à votre disposition pour en échanger.",
                ],
                'personnalite' => [
                    "Invitation d’honneur à la JNUAF {$edition}",
                    $who."\n\nVotre engagement et votre parcours inspirent de nombreuses jeunes femmes. C’est pourquoi nous serions profondément honorés de votre présence en qualité d’invité·e d’honneur et, si votre agenda le permet, d’une courte prise de parole lors de la cérémonie d’ouverture.\n\nVotre présence donnerait une portée particulière à notre engagement en faveur de l’inclusion numérique des femmes et serait un formidable encouragement pour nos participantes.",
                    "Nous avons l’honneur de vous adresser en pièce jointe une invitation à la JNUAF {$edition}, qui se tiendra le {$date} à {$city}.\n\nVotre présence nous honorerait.",
                ],
                default => [
                    "Invitation à la JNUAF {$edition}",
                    $who."\n\nNous avons le plaisir de ".($org ? 'convier '.$org : 'vous inviter')." à cette édition, qui rassemblera étudiantes, professionnelles, mentors et partenaires autour de conférences, de panels, d’ateliers pratiques et de temps de réseautage, dans une atmosphère de convivialité.\n\nNous serions ravis de vous compter parmi nous. Les informations pratiques et l’inscription sont disponibles sur notre site jnuaf.org.",
                    "Nous avons le plaisir de vous inviter à la JNUAF {$edition}, le {$date} à {$city}. Vous trouverez notre invitation en pièce jointe.",
                ],
            };
        } else {
            $label = mb_strtolower(\App\Models\Letter::REQUEST_TYPES[$type] ?? 'partenariat');
            $target = $org ?: 'votre organisation';
            [$subject, $ask] = match ($type) {
                'financement' => ['Demande d’aide financière', "Pour réaliser ce projet, nous avons besoin de votre soutien. Nous sollicitons votre bienveillance pour une aide financière".($amount ? " d’un montant de {$amount}" : '')." ou matérielle, qui nous permettra de couvrir la logistique des événements, l’équipement technique de nos interventions en milieu scolaire et la communication de la Tournée du Numérique.\n\nEn échange de votre soutien, nous offrons une visibilité à {$target} auprès de notre public de femmes du numérique, sur nos supports et lors de nos événements."],
                'sponsoring' => ['Demande de sponsoring', "Nous souhaiterions associer {$target} à cette édition en tant que sponsor".($amount ? " (contribution envisagée : {$amount})" : '').". En retour, nous vous proposons une visibilité sur l’ensemble de nos supports de communication en Afrique et en Europe, une présence lors de nos événements, l’intervention de vos collaboratrices comme role models et l’accès à notre Boîte à CV VIP pour vos recrutements."],
                'mecenat' => ['Demande de mécénat de compétences', "Nous souhaiterions bénéficier de l’expertise de {$target} dans le cadre d’un mécénat de compétences : animation d’ateliers, accompagnement de projets ou mentorat de nos participantes. Ce soutien valoriserait l’engagement RSE de {$target} en faveur de l’égalité et de l’inclusion (ODD 5 et 10)."],
                'parrainage' => ['Demande de parrainage', "Cet événement réunira plusieurs centaines de participantes au vu de l’engouement que suscite le numérique. Votre engagement pour la jeunesse et pour l’inclusion nous a naturellement conduits à nous tourner vers vous : nous serions profondément honorés que vous acceptiez de parrainer la JNUAF {$edition}. Votre parrainage serait un signal fort en faveur de la promotion des talents féminins dans le numérique."],
                'intervention' => ['Demande d’intervention', "Nous serions heureux de vous accueillir comme intervenant(e) lors de cette édition".($topic ? ", sur la thématique « {$topic} »" : '').", à l’occasion d’une conférence, d’un panel ou d’un atelier, pour partager votre expérience avec nos participantes."],
                default => ['Demande de partenariat', "Nous avons l’honneur de vous soumettre notre demande de partenariat pour cette édition. Les participantes et participants à nos événements, passionnés du numérique ou simples curieux, représentent une cible de choix pour {$target}. En cas d’accord, nous vous proposons notamment : une visibilité sur nos supports et lors de nos événements en Afrique et en Europe, l’accès à notre Boîte à CV VIP pour vos recrutements et la valorisation de votre engagement RSE."],
            };
            $subject .= " – JNUAF {$edition}";
            $body = $who."\n\n".$ask."\n\nNous croyons que vous partagez nos valeurs et notre engagement en faveur de l’autonomisation des femmes dans le monde du digital. Nous serions honorés de vous présenter ce projet plus en détail lors d’un prochain échange.\n\nEn vous remerciant par avance de l’attention que vous voudrez bien porter à notre demande.";
            $mail = "Veuillez trouver en pièce jointe notre courrier de {$label} dans le cadre de la JNUAF {$edition}, qui se tiendra le {$date} à {$city}.\n\nNous restons à votre entière disposition pour en échanger et vous remercions par avance de l’attention portée à notre démarche.";
        }

        return [
            'subject' => $subject,
            'mail_body' => $mail,
            'letter_body' => $body,
            'salutation' => $salutation,
            'attachments_note' => (string) config('jnuaf.letters.default_attachments'),
        ];
    }

    /** Signature et coordonnées du courrier selon le pays. */
    public static function signature(User $author, string $country): array
    {
        $s = self::signatory($country);

        return [
            'name' => $s['name'],
            'title' => $s['title'],
            'city' => $s['city'],
            'author' => $author->name,
            'role' => 'Pôle Partenariats & Sponsoring – '.$country,
            'presidency' => 'Pour la Présidence JNUAF '.self::zone($country),
            'phone' => $s['phones'],
            'email' => (string) config('jnuaf.team_email'),
        ];
    }
}
