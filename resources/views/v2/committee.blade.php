@extends('proposal.layout')

@section('title', 'Comité d’organisation · JNUAF')

@section('content')
@php
  $page = [
    'eyebrow' => 'Recrutement permanent',
    'title' => ['Rejoignez', 'le comité'],
    'lead' => 'La JNUAF recrute des volontaires en Côte d’Ivoire et en France pour préparer une édition inspirante, impactante et porteuse d’avenir.',
    'meta' => ['Côte d’Ivoire · France', 'Mandat bénévole', 'Plan d’action en cours'],
    'blocks' => [
      [
        'type' => 'split',
        'eyebrow' => 'Un engagement concret',
        'title' => 'Construisons <em>ensemble</em> la JNUAF',
        'text' => [
          'Le Bureau de Pilotage coordonne le comité d’organisation ; les Points focaux portent le projet sur chaque territoire. Ensemble, nous préparons les conférences, les ateliers, le mentorat et l’accueil des participantes.',
          'Conditions : un CV et une lettre de motivation. Votre candidature arrive directement au Bureau de Pilotage.',
        ],
        'image' => 'images/site/comite-formulaire.jpeg',
        'alt' => 'Équipe et participantes de la JNUAF Paris 2026',
      ],
      [
        'type' => 'steps',
        'eyebrow' => 'Le parcours',
        'title' => 'De la candidature <em>à l’action</em>',
        'icons' => ['📝', '💬', '✅', '🤝'],
        'items' => [
          ['Candidature', 'Choisissez votre pôle et déposez votre CV, votre lettre et votre photo.'],
          ['Échange', 'Le Bureau de Pilotage revient vers vous pour préciser vos motivations.'],
          ['Sélection', 'Les profils sont étudiés selon les besoins de chaque territoire.'],
          ['Intégration', 'Vous rejoignez l’équipe et participez aux réunions de préparation.'],
        ],
      ],
      [
        'type' => 'form-include',
        'eyebrow' => 'Candidatures ouvertes',
        'title' => 'Déposez <em>votre candidature</em>',
        'note' => 'Les champs marqués d’un astérisque sont obligatoires.',
        'view' => 'home.committee',
      ],
    ],
    'cta' => [
      'title' => 'Pas encore prête à candidater ?',
      'text' => 'Découvrez les programmes et les autres façons de participer à la JNUAF.',
      'label' => 'Voir les programmes',
      'href' => route('v2.programmes'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'committee'])
@endsection
