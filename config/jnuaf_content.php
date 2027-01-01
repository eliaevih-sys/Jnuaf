<?php

// Reconstruction contrôlée (valeurs locales) : types utilisés par PlatformController::listing()
// et par Admin\ContentItemController. Les clés attendues sont : label, one, icon, page, route,
// categories, fields. Seul l’affichage est concerné ; aucune donnée n’est modifiée.
return [
    'resource' => [
        'label' => 'Ressources',
        'one' => 'ressource',
        'icon' => '📚',
        'page' => 'resources',
        'route' => 'v2.resources',
        'categories' => ['Outil', 'Guide', 'Modèle', 'Formation'],
        'fields' => ['auteur' => 'Auteur·rice', 'source' => 'Source', 'niveau' => 'Niveau', 'format' => 'Format'],
    ],
    'story' => [
        'label' => 'Témoignages',
        'one' => 'témoignage',
        'icon' => '💬',
        'page' => 'stories',
        'route' => 'v2.stories',
        'categories' => ['Participante', 'Mentor', 'Bénévole', 'Partenaire'],
        'fields' => [
            'role' => 'Rôle / statut',
            'before' => 'Avant la JNUAF',
            'meeting' => 'La rencontre',
            'click' => 'Le déclic',
            'today' => 'Aujourd’hui',
        ],
    ],
    'press' => [
        'label' => 'Presse',
        'one' => 'article de presse',
        'icon' => '📰',
        'page' => 'press',
        'route' => 'v2.press',
        'categories' => ['Article', 'Interview', 'Communiqué', 'Reportage'],
        'fields' => ['media' => 'Média', 'date' => 'Date', 'auteur' => 'Auteur·rice'],
    ],
    'mentor' => [
        'label' => 'Mentorat',
        'one' => 'mentor',
        'icon' => '🤝',
        'page' => 'mentors',
        'route' => 'v2.mentors',
        'categories' => ['Numérique', 'Intelligence artificielle', 'Design', 'Produit', 'Cybersécurité', 'Données'],
        'fields' => [
            'job' => 'Poste',
            'company' => 'Entreprise / organisation',
            'languages' => 'Langues',
            'linkedin' => 'Profil LinkedIn',
            'consent' => 'Accord écrit (date et canal)',
        ],
    ],
    'campus' => [
        'label' => 'Kit campus',
        'one' => 'ressource campus',
        'icon' => '🎓',
        'page' => 'campus',
        'route' => 'v2.campus',
        'categories' => ['Formation', 'Atelier', 'Support', 'Événement'],
        'fields' => ['école' => 'Établissement', 'ville' => 'Ville', 'niveau' => 'Niveau'],
    ],
];
