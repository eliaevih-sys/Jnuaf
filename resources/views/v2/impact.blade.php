@extends('proposal.layout')

@section('title', 'Impact · JNUAF')

@section('content')
@php
  $figures = $figures ?? \App\Models\ImpactFigure::published();
  $blocks = [
    [
      'type' => 'split',
      'eyebrow' => 'Notre impact',
      'title' => 'Mesurer pour <em>avancer</em>',
      'text' => [
        'Nous publions uniquement des chiffres vérifiés, avec leur période, leur source et la date de leur dernière vérification. Aucun résultat n’est avancé sans cette traçabilité.',
        'Ces indicateurs couvrent les programmes de l’année et les grands temps forts de la JNUAF, en Afrique comme en Europe.',
      ],
      'image' => 'images/site/accueil-hero.jpeg',
      'alt' => 'Participantes de la JNUAF lors d’un atelier',
      'href' => route('v2.programmes'),
      'link' => 'Voir les programmes',
    ],
  ];

  if ($figures->isNotEmpty()) {
    $blocks[] = [
      'type' => 'stats',
      'eyebrow' => 'Chiffres vérifiés',
      'title' => 'Des résultats <em>documentés</em>',
      'items' => $figures->map(function ($f) {
        $details = [];
        if ($f->icon) { $details[] = $f->icon; }
        if ($f->period) { $details[] = $f->period; }
        $details[] = 'Source : ' . ($f->source ?: 'non précisée');
        $details[] = 'vérifié le ' . (optional($f->verified_at)->format('d/m/Y') ?: 'date non précisée');
        return [
          'icon' => null,
          'value' => $f->value,
          'label' => $f->label,
          'note' => implode(' · ', $details),
        ];
      })->all(),
    ];
  } else {
    $blocks[] = [
      'type' => 'soon',
      'title' => 'Les chiffres d’impact vérifiés seront publiés ici prochainement',
      'text' => 'La page reste transparente : tant qu’un indicateur n’a pas de source et une date de vérification, il n’est pas affiché.',
    ];
    $blocks[] = [
      'type' => 'text',
      'eyebrow' => 'Notre méthode',
      'title' => 'Ce que nous <em>mesurons</em>',
      'text' => [
        'Participation aux programmes et aux événements territoriaux, diversité des publics atteints, accompagnement vers le mentorat, les stages et l’emploi.',
        'Chaque chiffre est associé à une période, une source documentaire et une date de vérification avant publication sur cette page.',
      ],
    ];
  }

  $page = [
    'eyebrow' => 'Notre impact',
    'title' => ['Des chiffres', 'vérifiés'],
    'lead' => 'Ce que la JNUAF produit, avec des sources et des dates de vérification : rien de plus, rien d’approximatif.',
    'meta' => ['Chiffres sourcés', 'Afrique · Europe', 'Mis à jour par l’équipe'],
    'blocks' => $blocks,
    'cta' => [
      'title' => 'Construisons la suite ensemble',
      'text' => 'Partenaire, mentor ou participante : chaque engagement contribue à ces résultats.',
      'label' => 'Devenir partenaire',
      'href' => route('v2.partners'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'impact'])
@endsection
