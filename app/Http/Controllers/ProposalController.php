<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\View;

class ProposalController extends Controller
{
    /** @var array<string,array<string,mixed>> */
    private array $pages;

    public function __construct()
    {
        $brand = str_replace('#', '', (string) config('jnuaf.organisation.name'));

        View::share('proposalBrand', $brand);
        View::share('proposalEdition', '');

        $media = require resource_path('data/proposal-media.php');
        View::share('proposalTeam', $media['team']);
        View::share('proposalGallery', $media['gallery']);
        View::share('proposalSiteImages', $media['site']);

        // Logos partenaires : fichiers versionnés dans public/ (déployables), repli sur le stockage privé.
        $partnerLogos = [];
        try {
            foreach (\App\Models\SponsorLogo::active()->orderBy('position')->get() as $logo) {
                $publicFile = 'images/proposal/partners/' . $logo->path;
                $src = is_file(public_path($publicFile))
                    ? asset($publicFile)
                    : route('sponsors.logo', $logo);
                $partnerLogos[] = [
                    'name' => $logo->name,
                    'url' => $logo->url,
                    'src' => $src . '?v=' . optional($logo->updated_at)->timestamp,
                ];
            }
        } catch (\Throwable $e) {
            $partnerLogos = [];
        }
        if ($partnerLogos === []) {
            foreach (glob(public_path('images/proposal/partners/*')) as $file) {
                $partnerLogos[] = [
                    'name' => 'Logo partenaire JNUAF',
                    'url' => null,
                    'src' => asset('images/proposal/partners/' . basename($file)),
                ];
            }
        }
        View::share('proposalPartnerLogos', $partnerLogos);

        // Champs des formulaires publics : conservés tels qu’ils figurent sur le site d’origine.
        $territoryOptions = [
            "Abidjan (Côte d'Ivoire)", "Bouaké (Côte d'Ivoire)", 'Paris (France)', 'Dijon (France)', 'Angers (France)',
        ];
        $committeeCities = [
            ['value' => '1', 'label' => 'Abidjan', 'data' => ['country' => "Côte d'Ivoire"]],
            ['value' => '2', 'label' => 'Bouaké', 'data' => ['country' => "Côte d'Ivoire"]],
            ['value' => '4', 'label' => 'Paris', 'data' => ['country' => 'France']],
            ['value' => '6', 'label' => 'Dijon', 'data' => ['country' => 'France']],
            ['value' => '7', 'label' => 'Angers', 'data' => ['country' => 'France']],
        ];
        $registrationCommon = [
            ['label' => 'Nom *', 'name' => 'last_name', 'autocomplete' => 'family-name', 'required' => true],
            ['label' => 'Prénom *', 'name' => 'first_name', 'autocomplete' => 'given-name', 'required' => true],
            ['label' => 'Email *', 'name' => 'email', 'type' => 'email', 'autocomplete' => 'email', 'placeholder' => 'nom@domaine.ci', 'required' => true],
            ['label' => 'Téléphone *', 'name' => 'phone', 'type' => 'tel', 'autocomplete' => 'tel', 'placeholder' => '+225 07 …', 'required' => true],
            ['label' => 'Territoire *', 'name' => 'territory_id', 'type' => 'select', 'placeholder' => false, 'options' => $territoryOptions, 'required' => true],
            ['label' => 'Ville *', 'name' => 'city', 'autocomplete' => 'address-level2', 'required' => true],
        ];
        $registrationEnd = [
            ['label' => 'Besoins spécifiques (accessibilité, facultatif)', 'name' => 'accessibility_needs', 'full' => true, 'placeholder' => 'Ex. accès en fauteuil, interprète LSF…'],
            ['label' => 'Consentement aux données *', 'type' => 'consent', 'name' => 'consent_data', 'required' => true, 'full' => true, 'text' => 'J’accepte que mes données soient utilisées pour l’organisation de la JNUAF (<a href="'.route('proposal.legal').'">politique de confidentialité</a>). Je peux demander leur consultation ou leur suppression à tout moment.'],
            ['label' => 'Consentement à l’image', 'type' => 'consent', 'name' => 'consent_image', 'full' => true, 'text' => 'J’autorise la JNUAF à publier des photos et vidéos sur lesquelles j’apparais (site, galerie, réseaux sociaux). Facultatif.'],
        ];
        $speakerFields = static function (bool $topicRequired) use ($registrationCommon, $registrationEnd): array {
            $fields = $registrationCommon;
            $fields[] = ['label' => 'Domaine d’expertise *', 'name' => 'expertise', 'placeholder' => 'Ex. cybersécurité, data, développement web', 'required' => true];
            $fields[] = ['label' => 'Biographie courte *', 'name' => 'bio', 'type' => 'textarea', 'placeholder' => '3 à 5 lignes', 'maxlength' => 1500, 'full' => true, 'required' => true];
            $fields[] = ['label' => $topicRequired ? 'Thématique proposée *' : 'Thématique proposée', 'name' => 'topic', 'placeholder' => 'Titre de la session', 'full' => true, 'required' => $topicRequired];
            $fields[] = ['label' => 'Photo (portrait, JPG, PNG ou WebP, 8 Mo max, facultatif)', 'name' => 'photo', 'type' => 'file', 'accept' => '.jpg,.jpeg,.png,.webp', 'full' => true, 'note' => 'Utilisée uniquement par l’organisation pour préparer votre présentation et votre badge.'];
            $fields[] = ['label' => 'CV (PDF, 4 Mo max, facultatif)', 'name' => 'cv', 'type' => 'file', 'accept' => '.pdf', 'full' => true];

            return array_merge($fields, $registrationEnd);
        };
        $partnerFields = [
            ['label' => 'Type d’organisation', 'name' => 'org_type', 'type' => 'select', 'placeholder' => '—', 'placeholder_disabled' => false, 'options' => [
                'entreprise' => 'Entreprise',
                'ecole' => 'École / université',
                'institution' => 'Institution publique',
                'media' => 'Média',
                'ong' => 'ONG / fondation',
                'association' => 'Association',
                'autre' => 'Autre',
            ]],
            ['label' => 'Organisation *', 'name' => 'organization', 'autocomplete' => 'organization', 'required' => true],
            ['label' => 'Pays *', 'name' => 'country', 'autocomplete' => 'country-name', 'required' => true],
            ['label' => 'Nom du contact *', 'name' => 'contact_name', 'autocomplete' => 'name', 'required' => true],
            ['label' => 'Fonction', 'name' => 'job_title', 'autocomplete' => 'organization-title'],
            ['label' => 'Email *', 'name' => 'email', 'type' => 'email', 'autocomplete' => 'email', 'required' => true],
            ['label' => 'Téléphone', 'name' => 'phone', 'type' => 'tel', 'autocomplete' => 'tel'],
            ['label' => 'Forme(s) de partenariat envisagée(s) *', 'name' => 'types', 'type' => 'checkboxes', 'options' => array_values((array) config('jnuaf.partners.types')), 'full' => true, 'required' => true],
            ['label' => 'Votre projet *', 'name' => 'message', 'type' => 'textarea', 'placeholder' => 'Objectifs, territoires visés, calendrier…', 'maxlength' => 3000, 'full' => true, 'required' => true],
            ['label' => 'Consentement au contact *', 'type' => 'consent', 'name' => 'consent', 'required' => true, 'full' => true, 'text' => 'J’accepte que ces informations soient utilisées par '.$brand.' pour me recontacter au sujet de ce partenariat.'],
        ];

        $this->pages = [

            'hub-about' => [
                'eyebrow' => 'La JNUAF',
                'title' => ['Le mouvement', 'JNUAF'],
                'lead' => "{$brand} est une organisation internationale pour la place des femmes dans le numérique. Elle agit toute l’année, en France et en Afrique.",
                'meta' => ['Depuis 2021', 'France & Afrique', 'Une organisation'],
                'blocks' => [
                    ['type' => 'cards', 'eyebrow' => 'Explorer', 'title' => 'Tout ce qui fait la JNUAF', 'items' => [
                        ['icon' => '🎯', 'title' => 'À propos', 'text' => 'Notre mission et nos valeurs', 'href' => route('proposal.about'), 'image' => 'images/proposal/hero-official.jpeg'],
                        ['icon' => '👥', 'title' => 'Équipe', 'text' => 'Les visages du comité', 'href' => route('proposal.team'), 'image' => 'images/proposal/site/comite.jpg'],
                        ['icon' => '📚', 'title' => 'Éditions', 'text' => 'Notre histoire depuis 2021', 'href' => route('proposal.editions'), 'image' => 'images/proposal/temps-fort-official.jpeg'],
                        ['icon' => '📈', 'title' => 'Impact', 'text' => 'Bientôt disponible', 'href' => route('proposal.impact'), 'image' => 'images/proposal/site/bandeau.jpg'],
                        ['icon' => '📰', 'title' => 'Presse', 'text' => 'Bientôt disponible', 'href' => route('proposal.presse'), 'image' => 'images/proposal/edition-2027.jpeg'],
                        ['icon' => '❓', 'title' => 'FAQ', 'text' => 'Vos questions fréquentes', 'href' => route('proposal.faq'), 'image' => 'images/proposal/site/inscription.jpg'],
                    ]],
                    ['type' => 'quote', 'text' => 'Donner aux filles et aux femmes l’envie, les compétences et le réseau pour réussir dans le numérique.', 'author' => 'Notre mission'],
                ],
                'cta' => ['title' => 'Envie de vous engager ?', 'text' => 'Candidatures au comité d’organisation ouvertes · rejoignez le mouvement.', 'href' => route('proposal.committee'), 'label' => 'Rejoindre le comité'],
            ],

            'about' => [
                'eyebrow' => 'La JNUAF · À propos',
                'title' => ['Qui sommes-nous', 'une organisation'],
                'lead' => "{$brand} est une organisation internationale pour la place des femmes dans le numérique. Elle agit toute l'année, en France et en Afrique, grâce à une gouvernance structurée et à des Points focaux sur chaque territoire.",
                'meta' => ['Notre mission', 'Notre histoire', 'Notre modèle'],
                'blocks' => [
                    ['type' => 'split', 'eyebrow' => 'Notre mission', 'title' => 'De la découverte des métiers jusqu’à l’emploi', 'text' => [
                        "Notre mission : donner aux filles et aux femmes l'envie, les compétences et le réseau pour réussir dans le numérique, de la découverte des métiers jusqu'à l'emploi.",
                        'La plateforme permanente : programmes, communauté, partenariats et déploiement territorial. Le temps fort : la grande journée annuelle qui rassemble toute la communauté dans chaque territoire.',
                    ], 'image' => 'images/proposal/temps-fort-official.jpeg', 'href' => route('proposal.editions'), 'link' => 'Découvrir les éditions'],
                    ['type' => 'stats', 'eyebrow' => 'Notre modèle d’intervention', 'title' => 'De la découverte à l’emploi', 'items' => [
                        ['value' => '01', 'icon' => '👀', 'label' => 'Sensibiliser', 'note' => 'Faire découvrir les métiers du numérique aux collégiennes, lycéennes et étudiantes.'],
                        ['value' => '02', 'icon' => '💡', 'label' => 'Inspirer', 'note' => 'Donner à voir des parcours de femmes du numérique : role models et témoignages.'],
                        ['value' => '03', 'icon' => '🎓', 'label' => 'Former', 'note' => 'Proposer formations, ateliers et ressources, notamment en IA et en tech.'],
                        ['value' => '04', 'icon' => '🤝', 'label' => 'Connecter', 'note' => 'Relier participantes, mentors, entreprises et partenaires dans un réseau international.'],
                        ['value' => '05', 'icon' => '🚀', 'label' => 'Insérer', 'note' => 'Accompagner vers les stages, l’alternance et l’emploi grâce à la Boîte à CV.'],
                    ]],
                    ['type' => 'steps', 'eyebrow' => 'Notre histoire', 'title' => 'De 2021 à aujourd’hui', 'story' => 'about', 'icons' => ['🌱', '🇫🇷', '🏛️', '🚀'], 'items' => [
                        ['2021 – 2025', "Naissance en Côte d'Ivoire — à l’initiative de la Fondation NAHOMIE 9.1, de la Communauté J'aime Cocody et de la Communauté Virtuelle de Côte d'Ivoire."],
                        ['2026', 'Première grande édition en France — le modèle est éprouvé hors de Côte d’Ivoire : une communauté franco-africaine se constitue.'],
                        ['2026', "Structuration de {$brand} — statuts, règlement intérieur, gouvernance, équipes opérationnelles et Points focaux."],
                        ['Prochainement', 'Déploiement territorial et international — programmes toute l’année et grand temps fort sur plusieurs territoires d’Afrique et d’Europe.'],
                    ]],
                    ['type' => 'cards', 'eyebrow' => 'Notre organisation', 'title' => 'Gouvernance et équipes', 'items' => [
                        ['icon' => '🎯', 'title' => 'Bureau exécutif / Direction', 'text' => 'Orientations stratégiques, secrétariat général, représentation et respect des statuts.', 'image' => 'images/proposal/site/comite.jpg'],
                        ['icon' => '🧭', 'title' => 'Bureau de Pilotage', 'text' => 'Coordination du plan d’action, des équipes et des territoires.', 'image' => 'images/proposal/hero-official.jpeg'],
                        ['icon' => '📍', 'title' => 'Points focaux / délégations', 'text' => 'Coordination locale, mobilisation, partenariats, bénévoles et reporting.', 'image' => 'images/proposal/site/points-focaux.jpg'],
                        ['icon' => '🧩', 'title' => '7 équipes opérationnelles', 'text' => 'Programmes, Communication & Médias, Partenariats & Sponsoring, Mobilisation & Communauté, Tech & Outils, Logistique & Opérations, Suivi & Reporting.', 'image' => 'images/proposal/temps-fort-official.jpeg'],
                    ]],
                ],
                'cta' => ['title' => 'Envie de faire partie de l’aventure ?', 'text' => 'Candidatez au comité, comme membre d’équipe ou comme Point focal.', 'href' => route('proposal.committee'), 'label' => 'Rejoindre l’équipe'],
            ],

            'team' => [
                'eyebrow' => 'La JNUAF · Équipe',
                'title' => ['Les visages de la', 'JNUAF'],
                'lead' => 'Des bénévoles engagé(e)s en Afrique et en Europe : la direction, les responsables pays et villes, puis chaque pôle.',
                'meta' => ['18 membres', '4 pays', '7 équipes'],
                'blocks' => [
                    ['type' => 'stats', 'eyebrow' => 'Une équipe internationale', 'title' => 'Les chiffres du comité', 'items' => [
                        ['value' => '18', 'label' => 'membres', 'note' => 'Bénévoles et responsables'],
                        ['value' => '4', 'label' => 'pays', 'note' => "Côte d'Ivoire · France · Maroc · Sénégal"],
                        ['value' => '7', 'label' => 'équipes', 'note' => 'Pôles opérationnels'],
                    ]],
                    ['type' => 'team', 'eyebrow' => 'Les visages du comité', 'title' => 'Sept pôles, une même énergie'],
                ],
                'cta' => ['title' => 'Envie de faire bouger les lignes ?', 'text' => 'Rejoignez le comité d’organisation de la JNUAF dans votre ville ou votre pays.', 'href' => route('proposal.committee'), 'label' => 'Nous rejoindre'],
            ],

            'editions' => [
                'eyebrow' => 'La JNUAF · Éditions',
                'title' => ['Notre histoire,', 'édition après édition'],
                'lead' => 'Née à Abidjan à l’initiative d’une communauté d’étudiants, la JNUAF s’étend aujourd’hui de l’Afrique à l’Europe.',
                'meta' => ['Depuis 2021', '4 éditions', 'Abidjan · Paris-Vélizy'],
                'blocks' => [
                    ['type' => 'steps', 'eyebrow' => 'Les temps forts', 'title' => 'Cinq étapes, une trajectoire', 'story' => 'editions', 'icons' => ['🌱', '🎓', '💡', '🇫🇷', '🚀'], 'items' => [
                        ['2021 · 1re édition', 'Université de Cocody · Abidjan · 8 mars 2021 — « L’implication de la femme dans le numérique » : conférence, panels et partages d’expérience.'],
                        ['2022 · 2e édition', 'Hôtel Gestone · Cocody · 8 mars 2022 — « Contribution de la femme dans le numérique pour le développement ». 500+ participants.'],
                        ['2023 · 3e édition', 'Cité Rouge · Cocody · 29 avril 2023 — « Innovations technologiques et digitales : leviers d’inclusion économique et sociale des femmes ».'],
                        ['2026 · 1re en France', 'Campus ESEO · Paris-Vélizy · 23 avril 2026 — « L’IA pour le développement : les filles façonnent l’avenir numérique ». 100+ participantes · 18 intervenant(e)s.'],
                        ['À venir', 'Afrique & Europe · Tournée du Numérique — Collèges, lycées et campus, puis le grand temps fort sur nos territoires.'],
                    ]],
                    ['type' => 'gallery-folders', 'eyebrow' => 'Galerie', 'title' => 'Retour sur nos éditions'],
                ],
                'cta' => ['title' => 'La suite s’écrit avec vous', 'text' => 'Les inscriptions à la prochaine JNUAF sont ouvertes.', 'href' => route('proposal.register'), 'label' => 'Je m’inscris'],
            ],

            'impact' => [
                'eyebrow' => 'La JNUAF · Impact',
                'title' => ['Impact', 'Bientôt disponible'],
                'lead' => 'Le bilan d’impact de la JNUAF arrive bientôt : participantes, mentors, territoires et opportunités créées.',
                'meta' => ['Bientôt'],
                'blocks' => [
                    ['type' => 'soon', 'title' => 'Une page en préparation', 'text' => 'Nous préparons le rapport d’impact avec les indicateurs des éditions, de la Tournée du Numérique et des programmes.'],
                    ['type' => 'stats', 'eyebrow' => 'Déjà visible', 'title' => 'Les chiffres que nous pouvons déjà partager', 'items' => [
                        ['value' => '4', 'label' => 'éditions depuis 2021', 'note' => 'Abidjan · Paris-Vélizy'],
                        ['value' => '650+', 'label' => 'participants', 'note' => 'Abidjan'],
                        ['value' => '100+', 'label' => 'participantes', 'note' => 'Paris-Vélizy 2026'],
                        ['value' => '18', 'label' => 'intervenants', 'note' => 'Capgemini · Airbus Protect · NXP'],
                    ]],
                ],
                'cta' => ['title' => 'Construisons l’impact ensemble', 'text' => 'Devenez partenaire de la JNUAF et de nos programmes.', 'href' => route('proposal.partners'), 'label' => 'Devenir partenaire'],
            ],

            'presse' => [
                'eyebrow' => 'La JNUAF · Presse',
                'title' => ['Presse', 'Bientôt disponible'],
                'lead' => 'Communiqués, dossiers de presse et retours médiatiques seront bientôt réunis ici.',
                'meta' => ['Bientôt'],
                'blocks' => [
                    ['type' => 'soon', 'title' => 'Espace presse en préparation', 'text' => 'Vous êtes journaliste ou média ? Écrivez-nous à contact@jnuaf.org pour recevoir les informations et les visuels officiels.'],
                    ['type' => 'cards', 'eyebrow' => 'Pour aller plus loin', 'title' => 'Les sources utiles', 'items' => [
                        ['icon' => '🎯', 'title' => 'À propos', 'text' => 'Mission,-values et gouvernance', 'href' => route('proposal.about')],
                        ['icon' => '📚', 'title' => 'Éditions', 'text' => 'Notre histoire depuis 2021', 'href' => route('proposal.editions')],
                        ['icon' => '📰', 'title' => 'Actualités', 'text' => 'Les derniers articles', 'href' => route('proposal.news')],
                    ]],
                ],
                'cta' => ['title' => 'Une question presse ?', 'text' => 'L’équipe vous répond par e-mail.', 'href' => 'mailto:contact@jnuaf.org', 'label' => 'Nous écrire'],
            ],

            'faq' => [
                'eyebrow' => 'La JNUAF · FAQ',
                'title' => ['Bon', 'à savoir'],
                'lead' => 'Inscription, comité, partenaires, badge… Vous ne trouvez pas votre réponse ? Écrivez-nous à contact@jnuaf.org.',
                'meta' => ['20 questions', 'Mise à jour 2026'],
                'blocks' => [
                    ['type' => 'list', 'eyebrow' => 'À propos', 'title' => 'Comprendre la JNUAF', 'items' => [
                        ['Qu’est-ce que la JNUAF ?', 'La Journée du Numérique au Féminin est une initiative qui promeut la place des femmes dans les métiers du numérique : elle inspire les jeunes filles dès le collège, les accompagne pendant leurs études et facilite leur insertion dans la tech, en Afrique et en Europe.'],
                        ['Depuis quand existe la JNUAF ?', 'La JNUAF est née en 2021 à Abidjan. Trois éditions s’y sont tenues (2021 à l’Université de Cocody, 2022 à l’Hôtel Gestone, 2023 à la Cité Rouge de Cocody), puis une première édition en France le 23 avril 2026 au campus ESEO de Paris-Vélizy.'],
                    ]],
                    ['type' => 'list', 'eyebrow' => 'Participer', 'title' => 'Inscription & badge', 'items' => [
                        ['Dois-je créer un compte pour m’inscrire ?', 'Non. Le formulaire est public : vous le remplissez une fois et recevez votre confirmation par email, avec un lien personnel pour modifier ou annuler.'],
                        ['L’inscription est-elle payante ?', 'Aucun paiement n’est demandé lors de l’inscription. Toute évolution sera annoncée sur ce site.'],
                        ['Comment fonctionne le badge ?', 'Votre badge PDF avec un QR code personnel est joint à l’email de confirmation. Le QR code ne contient aucune donnée personnelle en clair : il sert uniquement à valider votre entrée.'],
                        ['Comment m’inscrire à la JNUAF ?', 'Remplissez le formulaire en choisissant votre profil et votre territoire. Participantes : vous recevez aussitôt un e-mail avec votre badge. Bénévoles, mentors et intervenant(e)s : votre candidature est étudiée par l’équipe.'],
                        ['Comment rejoindre le comité d’organisation ?', 'Déposez votre candidature avec un CV, une lettre de motivation et une photo, en indiquant le pôle souhaité. Le Bureau de Pilotage étudie chaque dossier.'],
                        ['Qu’est-ce qu’un Point focal ?', 'Le Point focal est le représentant officiel de la JNUAF dans sa ville : il organise la Tournée du Numérique, mobilise les participantes, noue les partenariats et anime l’équipe de bénévoles. Mandat bénévole d’un an, renouvelable.'],
                        ['Qu’est-ce que la Boîte à CV VIP ?', 'Elle permet de déposer votre CV une seule fois : le Bureau de Pilotage le présente aux entreprises partenaires qui recrutent en stage, en alternance ou en premier emploi. Votre CV n’est jamais publié sur le site.'],
                    ]],
                    ['type' => 'list', 'eyebrow' => 'Éditions & partenaires', 'title' => 'Les questions pratiques', 'items' => [
                        ['Comment s’est passée la JNUAF Paris 2026 ?', 'Le 23 avril 2026, au campus ESEO de Paris-Vélizy, plus de 100 participantes ont rencontré 18 intervenants (dont Capgemini, Airbus Protect et NXP) autour du thème « L’IA pour le développement : les filles façonnent l’avenir numérique ».'],
                        ['Qu’est-ce que la Tournée du Numérique ?', 'C’est le programme de la JNUAF : des interventions dans les collèges, lycées et campus avant le grand temps fort.'],
                        ['Comment devenir partenaire ?', 'Remplissez le formulaire « Partenaires ». La présidence de votre zone vous recontacte pour construire une proposition adaptée, puis vous ouvre l’espace partenaires.'],
                        ['Que gagne une entreprise partenaire ?', 'Un accès aux talents via la Boîte à CV VIP, une valorisation de la marque employeur et des engagements RSE, l’intervention de collaboratrices comme role models, et une visibilité en France et en Afrique.'],
                        ['Où la JNUAF est-elle présente ?', 'En Côte d’Ivoire, en France, au Sénégal et au Maroc. Les villes de l’édition en cours sont affichées sur l’accueil et dans le formulaire d’inscription.'],
                        ['Comment contacter la JNUAF ?', 'Par e-mail à contact@jnuaf.org, ou par WhatsApp : Côte d’Ivoire +225 07 77 20 08 73, France +33 7 46 38 98 23.'],
                    ]],
                    ['type' => 'list', 'eyebrow' => 'Données', 'title' => 'Vos informations', 'items' => [
                        ['Que deviennent mes données ?', 'Elles servent uniquement à l’organisation de l’événement et ne sont visibles que par les équipes concernées. Vous pouvez les consulter ou les supprimer depuis votre lien personnel.'],
                        ['Quelles données collectez-vous ?', 'Identité, coordonnées, territoire et les informations liées à votre profil. Rien de plus.'],
                        ['Qui a accès à mes données ?', 'Seule la coordination de votre territoire et le Bureau de Pilotage. Aucune revente, aucun partage commercial.'],
                        ['Quels sont mes droits ?', 'Consultation, rectification et suppression directement depuis le lien personnel reçu par email. Votre consentement à l’image peut être retiré à tout moment.'],
                    ]],
                ],
                'cta' => ['title' => 'Une autre question ?', 'text' => 'Écrivez-nous à contact@jnuaf.org, ou utilisez le formulaire de contact.', 'href' => 'mailto:contact@jnuaf.org', 'label' => 'Nous écrire'],
            ],

            'hub-actions' => [
                'eyebrow' => 'Nos actions',
                'title' => ['Agir', 'toute l’année'],
                'lead' => 'Toute l’année, pas seulement un jour : programmes, intervenant(e)s, agenda, ressources et témoignages.',
                'meta' => ['5 entrées', 'Programmes'],
                'blocks' => [
                    ['type' => 'cards', 'eyebrow' => 'Découvrir', 'title' => 'Toutes nos actions', 'items' => [
                        ['icon' => '🎓', 'title' => 'Programmes', 'text' => 'Toute l’année, pas seulement un jour', 'href' => route('proposal.programs'), 'image' => 'images/proposal/site/intervenantes.jpg'],
                        ['icon' => '🗓️', 'title' => 'Agenda', 'text' => 'Bientôt disponible', 'href' => route('proposal.agenda'), 'image' => 'images/proposal/temps-fort-official.jpeg'],
                        ['icon' => '🎤', 'title' => 'Intervenant(e)s', 'text' => 'Celles et ceux qui prennent la parole', 'href' => route('proposal.speakers'), 'image' => 'images/proposal/site/intervenantes.jpg'],
                        ['icon' => '📎', 'title' => 'Ressources', 'text' => 'Bientôt disponible', 'href' => route('proposal.resources'), 'image' => 'images/proposal/site/points-focaux.jpg'],
                        ['icon' => '💬', 'title' => 'Témoignages', 'text' => 'Bientôt disponible', 'href' => route('proposal.testimonials'), 'image' => 'images/proposal/site/bandeau.jpg'],
                    ]],
                ],
                'cta' => ['title' => 'Envie de proposer une intervention ?', 'text' => 'Expert(e) du numérique ? Proposez une intervention ou un mentorat.', 'href' => route('proposal.speakers'), 'label' => 'Proposer une intervention'],
            ],

            'programs' => [
                'eyebrow' => 'Nos actions · Programmes',
                'title' => ['Toute l’année,', 'pas seulement un jour'],
                'lead' => 'Chaque programme sert une étape du modèle d’intervention. Le grand temps fort fédère toutes ces actions.',
                'meta' => ['6 programmes', 'Toute l’année'],
                'blocks' => [
                    ['type' => 'cards', 'eyebrow' => 'Le portefeuille de programmes', 'title' => 'Six façons d’avancer', 'items' => [
                        ['icon' => '👀', 'title' => 'Sensibiliser · Tournée du Numérique', 'text' => 'Interventions dans les collèges, lycées et établissements pour susciter des vocations.', 'image' => 'images/proposal/site/points-focaux.jpg'],
                        ['icon' => '🎓', 'title' => 'Former · JNUAF Learn', 'text' => 'Parcours de formation et ressources en ligne autour du numérique et de l’IA.', 'image' => 'images/proposal/site/inscription.jpg'],
                        ['icon' => '💡', 'title' => 'Inspirer · Webinaires', 'text' => 'Rendez-vous en ligne avec des expertes et des professionnelles, ouverts à toutes.', 'image' => 'images/proposal/site/intervenantes.jpg'],
                        ['icon' => '🤝', 'title' => 'Connecter · Mentorat & Role Models', 'text' => 'Accompagnement individuel ou en groupe par des femmes du secteur.', 'image' => 'images/proposal/site/comite.jpg'],
                        ['icon' => '💼', 'title' => 'Insérer · Boîte à CV', 'text' => 'Mise en relation des candidates avec les entreprises partenaires pour stages et emplois.', 'image' => 'images/proposal/site/boite-cv.jpg'],
                        ['icon' => '🏫', 'title' => 'Rassembler · Événements territoriaux', 'text' => 'Rencontres locales animées par les Points focaux, jusqu’à notre grand temps fort.', 'image' => 'images/proposal/temps-fort-official.jpeg'],
                    ]],
                    ['type' => 'split', 'eyebrow' => 'Sur le terrain', 'title' => 'Accueillir la JNUAF dans votre établissement', 'text' => [
                        'Collège, lycée, université, centre de formation : nous venons présenter les métiers du numérique, l’IA et la cybersécurité, avec des femmes qui les exercent.',
                        'Demandez une intervention et mobilisez vos élèves autour des métiers de demain.',
                    ], 'image' => 'images/proposal/temps-fort-official.jpeg', 'href' => route('proposal.campus'), 'link' => 'Demander une intervention'],
                ],
                'cta' => ['title' => 'Vous avez un projet ?', 'text' => 'Parlons de la façon dont nous pouvons agir ensemble.', 'href' => route('proposal.partners'), 'label' => 'Devenir partenaire'],
            ],

            'agenda' => [
                'eyebrow' => 'Nos actions · Agenda',
                'title' => ['Agenda', 'Bientôt disponible'],
                'lead' => 'Le calendrier des interventions, webinaires et événements territoriaux sera publié ici.',
                'meta' => ['Bientôt'],
                'blocks' => [
                    ['type' => 'soon', 'title' => 'L’agenda arrive', 'text' => 'Tournée du Numérique, ateliers, webinaires et rendez-vous locaux : tout sera bientôt centralisé ici.'],
                    ['type' => 'cards', 'eyebrow' => 'En attendant', 'title' => 'Les dates clés', 'items' => [
                        ['icon' => '🎉', 'title' => '8 mars', 'text' => 'Journée internationale des droits des femmes · notre grand temps fort'],
                        ['icon' => '🚀', 'title' => 'Toute l’année', 'text' => 'Tournée du Numérique dans les collèges, lycées et campus'],
                    ]],
                ],
                'cta' => ['title' => 'Ne rien manquer', 'text' => 'Recevez les éditions et les annonces directement dans votre boîte mail.', 'href' => route('proposal.register'), 'label' => 'Je m’inscris'],
            ],

            'speakers' => [
                'eyebrow' => 'Nos actions · Intervenant(e)s',
                'title' => ['Il(s)/Elle(s) prendront', 'la parole'],
                'lead' => 'Les profils sont dévoilés au fil des confirmations. Vous êtes expert(e) du numérique ? Proposez une intervention ou un mentorat.',
                'meta' => ['Paris', 'Éditions'],
                'blocks' => [
                    ['type' => 'split', 'eyebrow' => 'Sur scène', 'title' => 'Des voix qui font avancer le numérique', 'text' => [
                        'Conférences, panels et ateliers : les intervenant(e)s partagent des parcours concrets, des expertises et des conseils actionnables.',
                        'La JNUAF donne la parole à celles et ceux qui construisent le numérique de demain, en Afrique comme en Europe.',
                    ], 'image' => 'images/proposal/site/intervenantes.jpg', 'href' => route('proposal.mentorship'), 'link' => 'Proposer une intervention'],
                    ['type' => 'list', 'eyebrow' => 'Déjà confirmé(e)s', 'title' => 'Les premières voix', 'items' => [
                        ['Boumedyen Boussaid', 'Panel 2 · Paris — Enseignant Chercheur en Électronique numérique & Systèmes embarqués, Responsable de cursus FISA.'],
                        ['JEROSOLIMSKI Guillaume', 'Panel 2 · Paris — Enseignant-chercheur et Référent VSS, Handicap & Moodle ESEO PARIS.'],
                    ]],
                    ['type' => 'quote', 'text' => 'Votre profil ici ? Proposez une intervention ou un mentorat et rejoignez celles et ceux qui font vivre la JNUAF.', 'author' => 'Appel à intervenant(e)s'],
                ],
                'cta' => ['title' => 'Vous avez une expertise à partager ?', 'text' => 'Proposez une intervention ou un mentorat.', 'href' => route('proposal.mentorship'), 'label' => 'Proposer une intervention'],
            ],

            'resources' => [
                'eyebrow' => 'Nos actions · Ressources',
                'title' => ['Ressources', 'Bientôt disponible'],
                'lead' => 'Supports pédagogiques, kits d’animation et ressources numériques seront bientôt mis à disposition.',
                'meta' => ['Bientôt'],
                'blocks' => [
                    ['type' => 'soon', 'title' => 'Une bibliothèque en préparation', 'text' => 'Nous préparons des ressources pour les enseignant(e)s, les mentors et les participantes.'],
                    ['type' => 'cards', 'eyebrow' => 'À consulter dès maintenant', 'title' => 'Les contenus utiles', 'items' => [
                        ['icon' => '❓', 'title' => 'FAQ', 'text' => 'Questions fréquentes sur l’inscription, le badge et les partenariats', 'href' => route('proposal.faq')],
                        ['icon' => '🎓', 'title' => 'Programmes', 'text' => 'Les dispositifs de l’année', 'href' => route('proposal.programs')],
                    ]],
                ],
                'cta' => ['title' => 'Besoin d’une ressource précise ?', 'text' => 'Écrivez-nous, nous vous orienterons.', 'href' => 'mailto:contact@jnuaf.org', 'label' => 'Nous écrire'],
            ],

            'testimonials' => [
                'eyebrow' => 'Nos actions · Témoignages',
                'title' => ['Témoignages', 'Bientôt disponible'],
                'lead' => 'Les voix des participantes, des mentors et des partenaires seront bientôt réunies ici.',
                'meta' => ['Bientôt'],
                'blocks' => [
                    ['type' => 'soon', 'title' => 'Des histoires à venir', 'text' => 'Parcours, déclics et opportunités : nous préparons la publication des premiers témoignages.'],
                    ['type' => 'quote', 'text' => 'Une journée peut changer un parcours. Une communauté peut changer une génération.', 'author' => 'L’esprit JNUAF'],
                ],
                'cta' => ['title' => 'Vous avez une histoire à raconter ?', 'text' => 'Partagez votre expérience avec l’équipe.', 'href' => 'mailto:contact@jnuaf.org', 'label' => 'Nous écrire'],
            ],

            'hub-join' => [
                'eyebrow' => 'Rejoindre',
                'title' => ['Prendre part', 'à l’aventure'],
                'lead' => 'Comité, mentorat, Boîte à CV VIP ou accueil sur votre campus : cinq façons de rejoindre la JNUAF.',
                'meta' => ['5 entrées', 'Candidatures ouvertes'],
                'blocks' => [
                    ['type' => 'cards', 'eyebrow' => 'Choisissez votre engagement', 'title' => 'Votre place est ici', 'items' => [
                        ['icon' => '🙌', 'title' => 'Comité d’organisation', 'text' => 'Organiser la JNUAF avec nous', 'href' => route('proposal.committee'), 'image' => 'images/proposal/site/comite.jpg'],
                        ['icon' => '🧭', 'title' => 'Ma route JNUAF', 'text' => 'Bientôt disponible', 'href' => route('proposal.route'), 'image' => 'images/proposal/hero-official.jpeg'],
                        ['icon' => '🌱', 'title' => 'Mentorat', 'text' => 'Bientôt disponible', 'href' => route('proposal.mentorship'), 'image' => 'images/proposal/site/intervenantes.jpg'],
                        ['icon' => '💼', 'title' => 'Boîte à CV VIP', 'text' => 'Stages, alternances, emplois', 'href' => route('proposal.cv'), 'image' => 'images/proposal/site/boite-cv.jpg'],
                        ['icon' => '🏫', 'title' => 'Organiser sur mon campus', 'text' => 'Le kit pour accueillir la JNUAF', 'href' => route('proposal.campus'), 'image' => 'images/proposal/site/points-focaux.jpg'],
                    ]],
                ],
                'cta' => ['title' => 'Candidatures ouvertes', 'text' => 'Côte d’Ivoire et France · rejoignez le comité d’organisation.', 'href' => route('proposal.committee'), 'label' => 'Je candidate'],
            ],

            'committee' => [
                'eyebrow' => 'Rejoindre · Comité',
                'title' => ['Rejoignez', 'le comité d’organisation'],
                'lead' => 'La JNUAF recrute des volontaires en Côte d’Ivoire et en France pour préparer un événement inspirant, impactant et porteur d’avenir.',
                'meta' => ['Recrutement en cours', 'Bénévolat'],
                'blocks' => [
                    ['type' => 'split', 'eyebrow' => 'Le comité en action', 'title' => 'Organiser ensemble', 'text' => [
                        'Le comité d’organisation réunit des bénévoles engagé(e)s : programmes, logistique, communication et partenariats.',
                        'Chaque pôle contribue à faire de la JNUAF un moment utile, accueillant et inspirant pour toutes les participantes.',
                    ], 'image' => 'images/proposal/site/comite.jpg', 'href' => route('proposal.team'), 'link' => 'Découvrir l’équipe'],
                    ['type' => 'form', 'eyebrow' => 'Votre candidature', 'title' => 'Déposez votre dossier', 'note' => 'Les champs marqués d’un astérisque sont obligatoires. Un CV et une lettre de motivation (PDF, 2 Mo max) ainsi qu’une photo de profil (8 Mo max) sont demandés.', 'fields' => [
                        ['label' => 'Nom et prénom *', 'name' => 'full_name', 'autocomplete' => 'name', 'placeholder' => 'Ex. Aya Kouassi', 'required' => true],
                        ['label' => 'Email *', 'name' => 'email', 'type' => 'email', 'autocomplete' => 'email', 'placeholder' => 'nom@domaine.ci', 'required' => true],
                        ['label' => 'WhatsApp *', 'name' => 'phone', 'type' => 'tel', 'placeholder' => '+225 07 …', 'required' => true],
                        ['label' => 'Profil LinkedIn *', 'name' => 'linkedin', 'type' => 'url', 'placeholder' => 'https://www.linkedin.com/in/…', 'required' => true],
                        ['label' => 'Pays *', 'name' => 'country', 'type' => 'select', 'placeholder' => false, 'options' => config('jnuaf.committee.countries'), 'required' => true],
                        ['label' => 'Ville de candidature *', 'name' => 'territory_id', 'type' => 'select', 'placeholder' => 'Choisissez d’abord le pays…', 'placeholder_disabled' => false, 'depends' => 'country', 'options' => $committeeCities, 'required' => true],
                        ['label' => 'Pôle souhaité *', 'name' => 'pole', 'type' => 'select', 'placeholder' => false, 'options' => config('jnuaf.committee.poles'), 'required' => true],
                        ['label' => 'CV (PDF, 2 Mo max) *', 'name' => 'cv', 'type' => 'file', 'accept' => '.pdf', 'required' => true],
                        ['label' => 'Lettre de motivation (PDF, 2 Mo max) *', 'name' => 'letter', 'type' => 'file', 'accept' => '.pdf', 'required' => true],
                        ['label' => 'Photo de profil (portrait, JPG, PNG ou WebP, 8 Mo max) *', 'name' => 'photo', 'type' => 'file', 'accept' => '.jpg,.jpeg,.png,.webp', 'full' => true, 'required' => true, 'note' => 'Elle servira à votre carte de membre et à votre profil si vous êtes retenu(e).'],
                        ['label' => 'Publication de ma photo', 'type' => 'consent', 'name' => 'photo_public', 'full' => true, 'text' => '(Facultatif) J’accepte que ma photo, mon nom et mon pôle soient affichés publiquement sur la page Équipe du site si ma candidature est retenue. Je peux retirer cet accord à tout moment.'],
                        ['label' => 'Conservation de ma candidature *', 'type' => 'consent', 'name' => 'consent', 'required' => true, 'full' => true, 'text' => 'J’accepte que ma candidature soit conservée par le Bureau de Pilotage pendant la durée du recrutement.'],
                    ], 'submit' => 'Envoyer ma candidature'],
                    ['type' => 'list', 'eyebrow' => 'Les pôles', 'title' => 'Où contribuer ?', 'items' => [
                        ['Programmes', 'Conception et animation des programmes et du temps fort.'],
                        ['Communication & Médias', 'Image, réseaux sociaux, relations presse, contenus.'],
                        ['Partenariats & Sponsoring', 'Relations entreprises, institutions et bailleurs.'],
                        ['Mobilisation & Communauté', 'Bénévoles, participantes, ambassadrices.'],
                        ['Tech & Outils numériques', 'Plateformes, données et support technique.'],
                        ['Logistique & Opérations', 'Lieux, matériel, accueil et déroulé des événements.'],
                        ['Suivi, Évaluation & Reporting', 'Indicateurs d’impact, bilans et rapports.'],
                    ]],
                    ['type' => 'split', 'eyebrow' => 'Tournée du Numérique', 'title' => 'Devenez Point focal dans votre ville', 'text' => [
                        'Représentant(e) officiel(le) de JNUAF.ORG dans sa ville, le Point focal coordonne les activités locales de la Tournée du Numérique, sous la supervision du Bureau de Pilotage. Mandat bénévole d’un an, renouvelable.',
                        'Villes recherchées : Dijon · Angers · Brest · Casablanca · Bouaké · Dakar. Candidatures féminines vivement encouragées.',
                    ], 'image' => 'images/proposal/site/points-focaux.jpg', 'href' => route('proposal.register'), 'link' => 'Candidater comme Point focal'],
                ],
                'cta' => ['title' => 'Candidature féminine vivement recherchée', 'text' => 'Ensemble, construisons un événement mémorable.', 'href' => route('proposal.register'), 'label' => 'Je candidate'],
            ],

            'route' => [
                'eyebrow' => 'Rejoindre · Ma route JNUAF',
                'title' => ['Ma route JNUAF', 'Bientôt disponible'],
                'lead' => 'Un parcours personnalisé pour suivre votre engagement, vos inscriptions et vos opportunités au sein de la communauté.',
                'meta' => ['Bientôt'],
                'blocks' => [
                    ['type' => 'soon', 'title' => 'Votre espace de parcours arrive', 'text' => 'Ma route JNUAF rassemblera votre profil, vos candidatures, vos badges et les opportunités qui vous correspondent.'],
                ],
                'cta' => ['title' => 'En attendant', 'text' => 'Découvrez les programmes et les façons de participer.', 'href' => route('proposal.programs'), 'label' => 'Voir les programmes'],
            ],

            'mentorship' => [
                'eyebrow' => 'Rejoindre · Mentorat',
                'title' => ['Mentorat', 'Bientôt disponible'],
                'lead' => 'Accompagnement individuel ou en groupe par des femmes du secteur : le dispositif de mentorat sera bientôt détaillé ici.',
                'meta' => ['Bientôt'],
                'blocks' => [
                    ['type' => 'soon', 'title' => 'Le mentorat se prépare', 'text' => 'Vous êtes expert(e) du numérique ? Proposez dès maintenant une intervention ou un accompagnement.'],
                    ['type' => 'cards', 'eyebrow' => 'En lien', 'title' => 'Les programmes voisins', 'items' => [
                        ['icon' => '🌱', 'title' => 'Mentorat & Role Models', 'text' => 'Accompagnement par des femmes du secteur', 'href' => route('proposal.programs')],
                        ['icon' => '💼', 'title' => 'Boîte à CV VIP', 'text' => 'Stages, alternances, emplois', 'href' => route('proposal.cv')],
                    ]],
                ],
                'cta' => ['title' => 'Proposer un accompagnement', 'text' => 'Écrivez-nous pour participer au dispositif.', 'href' => 'mailto:contact@jnuaf.org', 'label' => 'Nous écrire'],
            ],

            'cv' => [
                'eyebrow' => 'Rejoindre · Boîte à CV VIP',
                'title' => ['Votre CV,', 'directement chez nos partenaires'],
                'lead' => 'Vous avez participé à un événement JNUAF ? Déposez votre CV dans la Boîte VIP : il est proposé aux entreprises partenaires qui recrutent en stage, en alternance ou en premier emploi.',
                'meta' => ['Boîte VIP', 'Dépôt libre'],
                'blocks' => [
                    ['type' => 'cards', 'eyebrow' => 'Deux portes d’entrée', 'title' => 'Comment déposer votre CV', 'items' => [
                        ['icon' => '💼', 'title' => 'Boîte VIP', 'text' => 'Réservée aux participant·es d’un événement JNUAF, avec l’identifiant de votre badge.'],
                        ['icon' => '✨', 'title' => 'Dépôt libre', 'text' => 'Ouvert à toutes et tous ; l’équipe JNUAF le consulte et le transmet si une opportunité correspond.'],
                    ]],
                    ['type' => 'split', 'eyebrow' => 'Boîte à CV VIP', 'title' => 'Votre profil entre de bonnes mains', 'text' => [
                        'Le dossier est transmis aux entreprises partenaires qui recherchent des talents en stage, en alternance ou en premier emploi.',
                        'Votre CV reste privé : il n’est jamais publié sur le site et peut être retiré à tout moment.',
                    ], 'image' => 'images/proposal/site/boite-cv.jpg', 'href' => route('proposal.partners'), 'link' => 'Voir nos partenaires'],
                    ['type' => 'text', 'eyebrow' => 'Confidentialité', 'title' => 'Votre CV reste privé', 'text' => [
                        'Votre CV n’est jamais publié sur le site. Vous pouvez demander sa suppression à tout moment (team@jnuaf.org).',
                        'Identifiant de badge, nom, email, téléphone, pays, ville, niveau, domaine, recherche, profil LinkedIn et CV (PDF, 2 Mo max).',
                    ]],
                    ['type' => 'form', 'eyebrow' => 'Dépôt', 'title' => 'Déposez votre profil', 'note' => 'CV PDF, 2 Mo max. Stages · alternances · premiers emplois · mentorat.', 'fields' => ['Identifiant de votre badge', 'Nom et prénom', 'Email', 'Téléphone / WhatsApp', 'Pays', 'Ville', 'Niveau', 'Domaine', 'Je recherche', 'Profil LinkedIn', 'CV (PDF)'], 'submit' => 'Déposer mon CV'],
                ],
                'cta' => ['title' => 'Vous n’avez pas encore participé ?', 'text' => 'Réservez votre place à la prochaine JNUAF.', 'href' => route('proposal.register'), 'label' => 'Je m’inscris'],
            ],

            'campus' => [
                'eyebrow' => 'Rejoindre · Organiser sur mon campus',
                'title' => ['Accueillir la JNUAF', 'dans votre établissement'],
                'lead' => 'Collège, lycée, université, centre de formation : nous venons présenter les métiers du numérique, l’IA et la cybersécurité, avec des femmes qui les exercent.',
                'meta' => ['Tournée du Numérique', 'Sur le terrain'],
                'blocks' => [
                    ['type' => 'form', 'eyebrow' => 'Demande d’intervention', 'title' => 'Invitez la JNUAF', 'note' => 'Établissement, type d’établissement, ville, pays, votre nom, fonction, e-mail, téléphone, nombre d’élèves concernés, période souhaitée et projet.', 'fields' => ['Établissement', 'Type', 'Ville', 'Pays', 'Votre nom', 'Votre fonction', 'E-mail', 'Téléphone', 'Nombre d’élèves concernés', 'Période souhaitée', 'Votre projet'], 'submit' => 'Envoyer la demande'],
                    ['type' => 'cards', 'eyebrow' => 'Ce que nous proposons', 'title' => 'Des interventions adaptées', 'items' => [
                        ['icon' => '👀', 'title' => 'Découverte des métiers', 'text' => 'Numérique, IA, cybersécurité, avec des femmes qui les exercent.'],
                        ['icon' => '🎓', 'title' => 'Ateliers & initiation', 'text' => 'Premiers pas en code et déconstruction des stéréotypes.'],
                        ['icon' => '💡', 'title' => 'Role models', 'text' => 'Des parcours concrets pour inspirer les élèves.'],
                    ]],
                ],
                'cta' => ['title' => 'Vous êtes un Point focal ?', 'text' => 'Organisez la Tournée du Numérique dans votre ville.', 'href' => route('proposal.committee'), 'label' => 'Candidater comme Point focal'],
            ],

            'partners' => [
                'eyebrow' => 'Partenaires',
                'title' => ['Faisons grandir', 'ensemble'],
                'lead' => 'La JNUAF agit en Afrique et en Europe : événements, formations, mentorat et mise en relation avec les entreprises. Votre soutien a un impact direct et visible.',
                'meta' => ['4 pays', 'Afrique & Europe'],
                'blocks' => [
                    ['type' => 'stats', 'eyebrow' => 'L’impact en chiffres', 'title' => 'Une portée concrète', 'items' => [
                        ['value' => '4', 'label' => 'éditions depuis 2021', 'note' => 'Abidjan · Paris-Vélizy'],
                        ['value' => '650+', 'label' => 'participants', 'note' => 'Abidjan'],
                        ['value' => '100+', 'label' => 'participantes', 'note' => 'Paris-Vélizy 2026'],
                        ['value' => '18', 'label' => 'intervenants', 'note' => 'Capgemini · Airbus Protect · NXP'],
                    ]],
                    ['type' => 'split', 'eyebrow' => 'Une communauté mobilisée', 'title' => 'Des rencontres qui créent des liens', 'text' => [
                        'Conférences, ateliers et temps d’échange : nos partenaires rencontrent des étudiantes, des professionnelles et des porte-parole qui font vivre le numérique au féminin.',
                        'Cette proximité est au cœur du modèle JNUAF : inspirer, former et ouvrir des opportunités concrètes.',
                    ], 'image' => 'images/proposal/site/bandeau.jpg', 'href' => route('proposal.editions'), 'link' => 'Retour sur nos éditions'],
                    ['type' => 'steps', 'eyebrow' => 'Le partenariat', 'title' => 'De la prise de contact à l’action', 'icons' => ['✉️', '🤝', '📁', '🚀'], 'items' => [
                        ['Vous nous écrivez', 'Le formulaire : votre organisation et la forme de soutien envisagée.'],
                        ['Échange avec votre zone', 'La présidence Afrique ou Europe vous recontacte pour construire une proposition adaptée.'],
                        ['Espace partenaires', 'Dossier de partenariat, documents et suivi, partagés dans un espace sécurisé.'],
                        ['Nous agissons ensemble', 'Convention, visibilité de votre organisation et bilan partagé à l’issue de l’édition.'],
                    ]],
                    ['type' => 'cards', 'eyebrow' => 'Devenir partenaire', 'title' => 'Ce que votre organisation gagne', 'items' => [
                        ['icon' => '🔎', 'title' => 'Sourcing de talents', 'text' => 'Accès à la Boîte à CV VIP : stages, alternances, premiers emplois.'],
                        ['icon' => '🌍', 'title' => 'Marque employeur & RSE', 'text' => 'Leader de l’inclusion (ODD 5 et 10), vos collaboratrices en role models.'],
                        ['icon' => '📣', 'title' => 'Visibilité Afrique–Europe', 'text' => 'Supports, Tournée du Numérique et événements dans 4 pays.'],
                        ['icon' => '📈', 'title' => 'Impact mesurable', 'text' => 'Mentorat, interventions et bilan d’impact partagé.'],
                    ]],
                    ['type' => 'split', 'eyebrow' => 'Nos partenaires', 'title' => 'Ils nous soutiennent déjà', 'text' => [
                        'Institutions, entreprises et communautés accompagnent la JNUAF depuis sa création en Côte d’Ivoire et accompagnent aujourd’hui son déploiement en Europe.',
                        'Chaque soutien contribue à la Tournée du Numérique, aux bourses de participation et à la visibilité des talents féminins.',
                    ], 'image' => 'images/proposal/site/partenaires.jpg', 'href' => route('proposal.editions'), 'link' => 'Découvrir les éditions'],
                    ['type' => 'logos', 'eyebrow' => 'Ils nous soutiennent', 'title' => 'Nos partenaires'],
                    ['type' => 'form', 'eyebrow' => 'Proposer un partenariat', 'title' => 'Agissons ensemble', 'note' => 'Entreprises, écoles, collectivités, institutions et bailleurs : il existe plusieurs façons de soutenir '.$brand.'. Besoins prioritaires : équipements et logistique pour la Tournée du Numérique, communication, offres de stages et d’emplois.', 'fields' => $partnerFields, 'submit' => 'Proposer un partenariat'],
                ],
                'cta' => ['title' => 'Un projet sur mesure ?', 'text' => 'Écrivez-nous : Afrique +225 07 77 20 08 73 · Europe +33 7 46 38 98 23.', 'href' => 'mailto:contact@jnuaf.org', 'label' => 'Nous contacter'],
            ],

            'news' => [
                'eyebrow' => 'Actualités',
                'title' => ['Nos', 'articles'],
                'lead' => 'Retours d’activité, coulisses des éditions et actualités de la JNUAF.',
                'meta' => ['5 articles', '2021-2026'],
                'blocks' => [
                    ['type' => 'list', 'eyebrow' => 'À la une', 'title' => 'Les derniers articles', 'items' => [
                        ['Le grand retour de la JNUAF : une nouvelle aventure se prépare !', '26 novembre 2026 · 2 min de lecture · Retour d’activité — À l’approche de la fin de l’année 2026, la Journée du Numérique au Féminin s’apprête à ouvrir un nouveau chapitre de son histoire.'],
                        ['Retour sur la JNUAF Paris 2026 : quand l’IA se conjugue au féminin', '22 novembre 2026 · 3 min de lecture · Retour d’activité — Le 23 avril 2026, la JNUAF a posé ses valises pour la première fois en France, au campus ESEO de Paris-Vélizy.'],
                        ['JNUAF 2023 : l’innovation au service de l’inclusion des femmes', '29 avril 2023 · 1 min de lecture · Retour d’activité — La 3e édition a placé l’innovation technologique et digitale au cœur de l’inclusion économique et sociale des femmes.'],
                        ['JNUAF 2022 : plus de 500 participants à l’Hôtel Gestone de Cocody', '8 mars 2022 · 1 min de lecture · Retour d’activité — Pour sa 2e édition, la JNUAF a mobilisé plus de 500 participants, dont 90 % de jeunes femmes.'],
                        ['JNUAF 2021 : la première Journée du Numérique au Féminin à Abidjan', '8 mars 2021 · 1 min de lecture · Retour d’activité — La toute première JNUAF a réuni étudiantes et professionnelles autour de l’implication des femmes dans le numérique.'],
                    ]],
                ],
                'cta' => ['title' => 'Vous souhaitez être mis en avant ?', 'text' => 'Parlez-nous de votre projet ou de votre initiative.', 'href' => 'mailto:contact@jnuaf.org', 'label' => 'Nous écrire'],
            ],

            'account' => [
                'eyebrow' => 'Mon espace',
                'title' => ['Mon espace', 'JNUAF'],
                'lead' => 'Membre du comité, participant·e ou partenaire : saisissez votre adresse e-mail. Si elle est connue, vous recevrez le lien vers votre espace.',
                'meta' => ['Lien personnel', 'Usage unique'],
                'blocks' => [
                    ['type' => 'form', 'eyebrow' => 'Connexion', 'title' => 'Recevoir mon lien de connexion', 'note' => 'Ce lien est personnel et ne fonctionne qu’une seule fois.', 'fields' => ['Votre adresse e-mail'], 'submit' => 'Recevoir mon lien de connexion'],
                    ['type' => 'cards', 'eyebrow' => 'Votre espace vous permet de', 'title' => 'Gérer votre participation', 'items' => [
                        ['icon' => '🎟️', 'title' => 'Consulter votre inscription', 'text' => 'Votre profil, votre territoire et votre badge.'],
                        ['icon' => '✏️', 'title' => 'Modifier vos informations', 'text' => 'Coordonnées et préférences.'],
                        ['icon' => '📋', 'title' => 'Suivre vos candidatures', 'text' => 'Comité, mentorat et partenariat.'],
                    ]],
                ],
                'cta' => ['title' => 'Pas encore inscrit(e) ?', 'text' => 'Réservez votre place pour la prochaine JNUAF.', 'href' => route('proposal.register'), 'label' => 'S’inscrire'],
            ],

            'register' => [
                'eyebrow' => 'Inscription',
                'title' => ['Réservez', 'votre place'],
                'lead' => 'Le formulaire change selon le profil choisi. Les champs marqués d’un astérisque sont obligatoires. Un email de confirmation avec votre badge vous est envoyé dès l’envoi.',
                'meta' => ['J-102', 'Inscription gratuite', '2 minutes'],
                'blocks' => [
                    ['type' => 'cards', 'eyebrow' => 'Profil', 'title' => 'Je m’inscris en tant que', 'items' => [
                        ['icon' => '🙋', 'title' => 'Participant(e)', 'text' => 'Je viens apprendre et rencontrer.'],
                        ['icon' => '🤝', 'title' => 'Bénévole', 'text' => 'J’aide à l’organisation.'],
                        ['icon' => '🧭', 'title' => 'Mentor', 'text' => 'J’accompagne des participantes.'],
                        ['icon' => '🎤', 'title' => 'Intervenant(e)', 'text' => 'Je prends la parole.'],
                    ]],
                    ['type' => 'split', 'eyebrow' => 'Inscription', 'title' => 'Un parcours simple, un badge personnel', 'text' => [
                        'Le formulaire s’adapte à votre profil et à votre territoire. Quelques informations suffisent pour recevoir votre confirmation.',
                        'Votre badge PDF et son QR code personnel vous sont envoyés par e-mail, avec un rappel avant l’événement.',
                    ], 'image' => 'images/proposal/site/inscription.jpg', 'href' => route('proposal.faq'), 'link' => 'Consulter la FAQ'],
                    ['type' => 'form', 'eyebrow' => 'Coordonnées', 'title' => 'Vos informations', 'note' => 'Le formulaire s’adapte à votre profil, comme sur le site d’origine. Les champs marqués d’un astérisque sont obligatoires. Un email de confirmation avec votre badge vous est envoyé dès l’envoi.', 'fields' => $registrationCommon, 'submit' => 'Envoyer mon inscription', 'profiles' => [
                        'Participante' => [
                            'icon' => '🎟️',
                            'note' => 'Inscription gratuite : coordonnées, territoire, université ou structure, motivation et attentes, besoins spécifiques et consentements.',
                            'fields' => array_merge($registrationCommon, [
                                ['label' => 'Université / structure', 'name' => 'organization', 'full' => true],
                                ['label' => 'Motivation et attentes', 'name' => 'motivation', 'type' => 'textarea', 'maxlength' => 1500, 'full' => true],
                            ], $registrationEnd),
                            'submit' => 'Envoyer mon inscription',
                        ],
                        'Bénévole' => [
                            'icon' => '🙌',
                            'note' => 'Pour aider à l’organisation : coordonnées, territoire, compétences, disponibilités, expérience et consentements.',
                            'fields' => array_merge($registrationCommon, [
                                ['label' => 'Compétences', 'name' => 'skills', 'placeholder' => 'Accueil, logistique, communication…', 'full' => true],
                                ['label' => 'Disponibilités', 'name' => 'availability', 'placeholder' => 'Jours et créneaux', 'full' => true],
                                ['label' => 'Expérience', 'name' => 'experience', 'type' => 'textarea', 'placeholder' => 'Événements auxquels vous avez déjà contribué', 'maxlength' => 1500, 'full' => true],
                            ], $registrationEnd),
                            'submit' => 'Envoyer mon inscription',
                        ],
                        'Mentor' => [
                            'icon' => '🧭',
                            'note' => 'Pour accompagner les participantes : coordonnées, expertise, biographie, thématique éventuelle, photo et CV.',
                            'fields' => $speakerFields(false),
                            'submit' => 'Envoyer mon inscription',
                        ],
                        'Intervenante' => [
                            'icon' => '🎤',
                            'note' => 'Pour prendre la parole : coordonnées, expertise, biographie, thématique proposée, photo et CV.',
                            'fields' => $speakerFields(true),
                            'submit' => 'Envoyer mon inscription',
                        ],
                        'Partenaire' => [
                            'icon' => '🤝',
                            'note' => 'Pour soutenir l’édition : organisation, pays, contact, formes de partenariat envisagées, projet et consentement.',
                            'fields' => $partnerFields,
                            'submit' => 'Proposer un partenariat',
                        ],
                    ]],
                    ['type' => 'steps', 'eyebrow' => 'Validation', 'title' => 'De l’inscription à l’entrée', 'icons' => ['📝', '✉️', '🎟️', '📱'], 'items' => [
                        ['Inscription', 'Un formulaire unique qui s’adapte à votre profil et à votre territoire.'],
                        ['Confirmation', 'Un email de confirmation arrive dès l’envoi du formulaire, avec votre lien personnel.'],
                        ['Badge', 'Votre badge PDF et son QR code personnel sont joints à l’email.'],
                        ['Jour J', 'Présentez votre QR code à l’entrée : un scan suffit.'],
                    ]],
                ],
                'cta' => ['title' => 'Inscription gratuite', 'text' => 'Conférences, ateliers, mentorat et réseau : réservez votre place, c’est gratuit et rapide.', 'href' => route('proposal.register'), 'label' => 'Je m’inscris'],
            ],

            'legal' => [
                'eyebrow' => 'Informations légales',
                'title' => ['Mentions légales', '& confidentialité'],
                'lead' => "Association JNUAF · Journée du Numérique au Féminin.",
                'meta' => ['Association JNUAF', 'Contact : team@jnuaf.org'],
                'blocks' => [
                    ['type' => 'text', 'eyebrow' => 'Données personnelles', 'title' => 'Vos droits', 'text' => [
                        'Consultation, rectification et suppression directement depuis le lien personnel reçu par email. Votre consentement à l’image peut être retiré à tout moment.',
                        'Pour toute question : team@jnuaf.org.',
                    ]],
                ],
                'cta' => ['title' => 'Une question ?', 'text' => 'L’équipe vous répond.', 'href' => 'mailto:team@jnuaf.org', 'label' => 'Nous écrire'],
            ],

            'cookies' => [
                'eyebrow' => 'Cookies',
                'title' => ['Cookies', '& mesures d’audience'],
                'lead' => 'Cette proposition de refonte n’active aucun traceur publicitaire. Les seuls cookies utilisés servent au fonctionnement du site.',
                'meta' => ['Aucun traceur publicitaire'],
                'blocks' => [
                    ['type' => 'text', 'eyebrow' => 'Préférences', 'title' => 'Votre choix est respecté', 'text' => [
                        'Vous pouvez accepter ou refuser les cookies facultatifs à tout moment depuis le bandeau prévu à cet effet.',
                    ]],
                ],
                'cta' => ['title' => 'Découvrir la proposition', 'text' => 'Parcourez la maquette et ses pages.', 'href' => route('proposal'), 'label' => 'Voir la maquette'],
            ],
        ];
    }

    public function home()
    {
        return view('proposal.home');
    }

    public function partnerLogo(string $file)
    {
        $file = basename($file);
        abort_unless(preg_match('/^[A-Za-z0-9_-]+\.(?:png|jpe?g|webp)$/', $file) === 1, 404);

        $path = storage_path('app/private/sponsors/' . $file);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => mime_content_type($path) ?: 'application/octet-stream',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function page(string $slug)
    {
        abort_unless(isset($this->pages[$slug]), 404);

        return view('proposal.page', [
            'page' => $this->pages[$slug],
            'slug' => $slug,
        ]);
    }
}
