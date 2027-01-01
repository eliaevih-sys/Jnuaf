<?php

// Reconstruction contrôlée (valeurs locales) : structure attendue par resources/views/partials/nav.blade.php.
// Chaque entrée attend « label » et « items », chaque item attend « route », « icon », « label », « sub »,
// avec « page » facultatif (clé de public_pages) et « anchor » facultatif.
return [
    [
        'label' => 'Découvrir',
        'items' => [
            ['route' => 'v2.about', 'icon' => '✦', 'label' => 'À propos', 'sub' => 'Mission, histoire et gouvernance', 'page' => 'about'],
            ['route' => 'v2.editions', 'icon' => '◈', 'label' => 'Éditions', 'sub' => 'Les temps forts de la JNUAF', 'page' => 'editions'],
            ['route' => 'v2.team', 'icon' => '◎', 'label' => 'L’équipe', 'sub' => 'Bureau, pôles et points focaux', 'page' => 'team'],
            ['route' => 'v2.faq', 'icon' => '◇', 'label' => 'FAQ', 'sub' => 'Questions fréquentes', 'page' => 'faq'],
        ],
    ],
    [
        'label' => 'Programmes',
        'items' => [
            ['route' => 'v2.programs', 'icon' => '◆', 'label' => 'Programmes', 'sub' => 'Sensibiliser, former, connecter', 'page' => 'programmes'],
            ['route' => 'v2.agenda', 'icon' => '▣', 'label' => 'Agenda', 'sub' => 'Prochains rendez-vous', 'page' => 'agenda'],
            ['route' => 'v2.route', 'icon' => '✧', 'label' => 'Ma route', 'sub' => 'Trouver son parcours dans le numérique', 'page' => 'route'],
            ['route' => 'v2.impact', 'icon' => '◉', 'label' => 'Impact', 'sub' => 'Chiffres et résultats publics', 'page' => 'impact'],
        ],
    ],
    [
        'label' => 'Ressources',
        'items' => [
            ['route' => 'v2.resources', 'icon' => '▤', 'label' => 'Ressources', 'sub' => 'Outils, guides et formations', 'page' => 'resources'],
            ['route' => 'v2.stories', 'icon' => '❝', 'label' => 'Témoignages', 'sub' => 'Parcours et déclics', 'page' => 'stories'],
            ['route' => 'v2.press', 'icon' => '▦', 'label' => 'Presse', 'sub' => 'Articles et communiqués', 'page' => 'press'],
            ['route' => 'v2.mentors', 'icon' => '◇', 'label' => 'Mentorat', 'sub' => 'Role models et accompagnement', 'page' => 'mentors'],
            ['route' => 'v2.campus', 'icon' => '❖', 'label' => 'Kit campus', 'sub' => 'Organiser une intervention', 'page' => 'campus'],
            ['route' => 'v2.cvbox', 'icon' => '▧', 'label' => 'Boîte à CV', 'sub' => 'Stages, alternances et emplois'],
        ],
    ],
    [
        'label' => 'S’engager',
        'items' => [
            ['route' => 'v2.register', 'icon' => '✎', 'label' => 'S’inscrire', 'sub' => 'Rejoindre la prochaine édition', 'page' => 'register'],
            ['route' => 'v2.committee', 'icon' => '✥', 'label' => 'Comité', 'sub' => 'Rejoindre les équipes', 'page' => 'committee'],
            ['route' => 'v2.partners', 'icon' => '⟡', 'label' => 'Partenaires', 'sub' => 'Soutenir et collaborer', 'page' => 'partners'],
            ['route' => 'v2.speakers', 'icon' => '☼', 'label' => 'Intervenantes', 'sub' => 'Profiles des intervenantes', 'page' => 'speakers'],
            ['route' => 'v2.legal', 'icon' => '§', 'label' => 'Mentions légales', 'sub' => 'Informations légales et confidentialité', 'page' => 'legal'],
        ],
    ],
];
