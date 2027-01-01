@extends('proposal.layout')

@section('title', 'Programmes · JNUAF')

@section('content')
@php
  $icons = [
    'Sensibiliser' => '🔎', 'Inspirer' => '💫', 'Former' => '📚',
    'Connecter' => '🤝', 'Insérer' => '🚀', 'Rassembler' => '📍',
  ];
  $cleanText = function ($value) {
    $sanitized = str_replace(
      ['#JNUAF.ORG', '#', '2026 – 2027', '2026-2027', '2027'],
      ['JNUAF', '', '2026', '2026', ''],
      (string) $value
    );
    return trim(preg_replace('/\s+/', ' ', $sanitized));
  };
  $page = [
    'eyebrow' => 'Nos programmes',
    'title' => ['Toute l’année,', 'pas seulement un jour'],
    'lead' => 'Chaque programme sert une étape du modèle d’intervention. La JNUAF en est le grand temps fort.',
    'meta' => ['6 programmes', '5 verbes d’action', 'Afrique · Europe'],
    'blocks' => [
      [
        'type' => 'split',
        'eyebrow' => 'Une approche continue',
        'title' => 'Découvrir, <em>apprendre, avancer</em>',
        'text' => [
          'La JNUAF ne se limite pas à une journée : ses programmes accompagnent les filles et les femmes du premier regard sur les métiers du numérique jusqu’à l’accès à l’emploi.',
          'Ils sont animés par les équipes et les Points focaux sur les territoires, avec le soutien de partenaires engagés pour l’égalité dans la tech.',
        ],
        'image' => 'images/site/accueil-hero.jpeg',
        'alt' => 'Atelier et échanges entre participantes de la JNUAF',
        'href' => route('v2.programmes'),
        'link' => 'Découvrir nos programmes',
      ],
      [
        'type' => 'cards',
        'eyebrow' => 'Les programmes',
        'title' => 'Six entrées <em>pour agir</em>',
        'items' => collect(config('jnuaf.programs', []))->map(fn ($p) => [
          'icon' => $icons[$p['tag']] ?? '✦',
          'title' => $cleanText($p['name']),
          'text' => $p['tag'] . ' · ' . $cleanText($p['text']),
        ])->all(),
      ],
      [
        'type' => 'stats',
        'eyebrow' => 'Le modèle d’intervention',
        'title' => 'Cinq étapes, <em>un parcours complet</em>',
        'items' => [
          ['icon' => '🎯', 'value' => count(config('jnuaf.programs', [])), 'label' => 'Programmes', 'note' => 'Tout au long de l’année'],
          ['icon' => '✦', 'value' => count(config('jnuaf.model', [])), 'label' => 'Verbes d’action', 'note' => 'Du premier contact à l’emploi'],
          ['icon' => '📍', 'value' => count(config('jnuaf.committee.countries', [])), 'label' => 'Territoires', 'note' => implode(' · ', config('jnuaf.committee.countries', []))],
          ['icon' => '🗓️', 'value' => 'JNUAF', 'label' => 'Grand temps fort', 'note' => 'Toute l’année'],
        ],
      ],
      [
        'type' => 'steps',
        'eyebrow' => 'Notre modèle',
        'title' => 'Sensibiliser, inspirer, <em>former, connecter, insérer</em>',
        'items' => collect(config('jnuaf.model', []))->map(fn ($m) => [
          $m['verb'], $m['text'],
        ])->all(),
        'icons' => ['🔎', '💫', '📚', '🤝', '🚀'],
      ],
    ],
    'cta' => [
      'title' => 'Prêt(e) à rejoindre un programme ?',
      'text' => 'Inscription gratuite, ateliers, mentorat et rencontres avec les entreprises partenaires.',
      'label' => 'S’inscrire',
      'href' => route('v2.register'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'programs'])
@endsection
