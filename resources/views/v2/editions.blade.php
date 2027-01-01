@extends('proposal.layout')

@section('title', 'Éditions · JNUAF')

@section('content')
@php
  try {
    $lots = app(\App\Services\GalleryFolderService::class)->lots();
    $photos = \App\Models\GalleryPhoto::where('is_published', true)
      ->orderByDesc('edition')->orderBy('position')->get();
    $galleryFolders = $photos->filter(fn ($p) => $p->url())->groupBy(function ($p) {
      if ($p->path && str_starts_with($p->path, 'images/galerie/')) {
        return explode('/', $p->path)[2] ?? 'divers';
      }
      return 'televerse-' . $p->edition;
    })->map(function ($items, $folder) use ($lots) {
      $lot = $lots[$folder] ?? [];
      $first = $items->first();
      return [
        'key' => $folder,
        'name' => $lot['title'] ?? ($first->title ?: $folder),
        'edition' => (string) ($lot['edition'] ?? $first->edition),
        'cover' => $first->url(),
        'count' => $items->count(),
        'photos' => $items->map(fn ($p) => [
          'full' => $p->url(), 'thumb' => $p->url(), 'title' => $p->title ?: 'Photo JNUAF',
        ])->all(),
      ];
    })->sortByDesc('edition')->take(6)->values()->all();
  } catch (\Throwable $e) {
    $galleryFolders = [];
  }

  $cleanHistory = function ($value) {
    $sanitized = str_replace(
      ['#JNUAF.ORG', '#', '2026 – 2027', '2026-2027', '2027'],
      ['JNUAF', '', '2026', '2026', ''],
      (string) $value
    );
    return trim(preg_replace('/\s+/', ' ', $sanitized));
  };

  $page = [
    'eyebrow' => 'Nos éditions',
    'title' => ['Notre histoire,', 'édition après édition'],
    'lead' => 'Née à Abidjan à l’initiative d’une communauté d’étudiants, la JNUAF grandit d’édition en édition, de l’Afrique à l’Europe.',
    'meta' => ['Depuis 2021', 'Abidjan · Paris · territoires', 'JNUAF'],
    'blocks' => [
      [
        'type' => 'split',
        'eyebrow' => 'Le point de départ',
        'title' => 'Une journée, <em>un mouvement</em>',
        'text' => [
          'La première JNUAF se tient le 8 mars 2021 à l’Université de Cocody, à Abidjan. Conférences, panels et partages d’expérience donnent le ton : les femmes du numérique prennent la parole et ouvrent la voie aux suivantes.',
          'Chaque édition est l’aboutissement d’un travail collectif : équipes bénévoles, partenaires, intervenantes et participantes. Le modèle essaime ensuite vers d’autres villes et d’autres territoires.',
        ],
        'image' => 'images/site/accueil-hero.jpeg',
        'alt' => 'Participantes de la JNUAF réunies autour d’un moment de partage',
        'href' => route('v2.editions'),
        'link' => 'Toutes les éditions',
      ],
      [
        'type' => 'steps',
        'eyebrow' => 'Les grandes étapes',
        'title' => 'Quatre temps qui ont <em>fait la JNUAF</em>',
        'story' => 'about',
        'icons' => ['🌱', '🚀', '🏛️', '🌍'],
        'items' => collect(config('jnuaf.history', []))->map(fn ($h) => [
          $cleanHistory($h['title']) . ' · ' . $cleanHistory($h['period']), $cleanHistory($h['text']),
        ])->all(),
      ],
      [
        'type' => 'stats',
        'eyebrow' => 'En bref',
        'title' => 'D’Abidjan à <em>plusieurs territoires</em>',
        'items' => [
          ['icon' => '🎓', 'value' => '2021', 'label' => 'Première édition', 'note' => 'Université de Cocody · Abidjan'],
          ['icon' => '🤖', 'value' => '2026', 'label' => 'Première édition en France', 'note' => 'Campus ESEO · Paris-Vélizy'],
          ['icon' => '📍', 'value' => count(config('jnuaf.committee.countries', [])), 'label' => 'Territoires mobilisés', 'note' => implode(' · ', config('jnuaf.committee.countries', []))],
          ['icon' => '✨', 'value' => 'JNUAF', 'label' => 'Grand temps fort', 'note' => 'Inscriptions ouvertes'],
        ],
      ],
    ],
    'cta' => [
      'title' => 'La prochaine édition se construit avec vous',
      'text' => 'Inscrivez-vous, proposez une intervention ou rejoignez un comité local.',
      'label' => 'S’inscrire à la JNUAF',
      'href' => route('v2.register'),
    ],
  ];

  if ($galleryFolders !== []) {
    $page['blocks'][] = [
      'type' => 'gallery-folders',
      'eyebrow' => 'Galerie photo',
      'title' => 'Retour sur <em>nos éditions</em>',
      'folders' => $galleryFolders,
    ];
  } else {
    $page['blocks'][] = [
      'type' => 'soon',
      'title' => 'Les photos des éditions arrivent bientôt',
      'text' => 'Les dossiers photo publiés par l’équipe seront ajoutés ici au fil des éditions.',
    ];
  }
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'editions'])
@endsection
