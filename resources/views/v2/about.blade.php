@extends('proposal.layout')

@section('title', 'À propos · JNUAF')

@section('content')
@php
  $brand = str_replace('#', '', config('jnuaf.organisation.name'));
  $cleanHistory = function ($value) {
    $sanitized = str_replace(
      ['#JNUAF.ORG', '#', '2026 – 2027', '2026-2027', '2027'],
      ['JNUAF', '', '2026', '2026', ''],
      (string) $value
    );
    return trim(preg_replace('/\s+/', ' ', $sanitized));
  };
  $page = [
    'eyebrow' => 'Le mouvement JNUAF',
    'title' => ['Qui sommes-nous', 'une organisation'],
    'lead' => 'Une organisation internationale qui agit toute l’année pour la place des femmes dans le numérique, de l’Afrique à l’Europe.',
    'meta' => [config('jnuaf.organisation.tagline'), 'Afrique · Europe', 'Depuis 2021'],
    'blocks' => [
      [
        'type' => 'split',
        'eyebrow' => 'Notre mission',
        'title' => 'Une communauté <em>qui agit</em>',
        'text' => [
          $brand . ' est une organisation internationale pour la place des femmes dans le numérique. Elle agit toute l’année, en France et en Afrique, grâce à une gouvernance structurée et à des Points focaux sur chaque territoire.',
          'Notre mission : donner aux filles et aux femmes l’envie, les compétences et le réseau pour réussir dans le numérique, de la découverte des métiers jusqu’à l’emploi.',
        ],
        'image' => 'images/site/accueil-hero.jpeg',
        'alt' => 'Participantes de la JNUAF réunies autour d’un moment de partage',
      ],
      [
        'type' => 'stats',
        'eyebrow' => 'Notre modèle',
        'title' => 'Cinq verbes, <em>une intention</em>',
        'items' => collect(config('jnuaf.model', []))->map(fn ($m) => [
          'icon' => '✦', 'value' => $m['verb'], 'label' => $m['verb'], 'note' => $m['text'],
        ])->all(),
      ],
      [
        'type' => 'steps',
        'eyebrow' => 'Notre histoire',
        'title' => 'Une aventure <em>édition après édition</em>',
        'story' => 'about',
        'icons' => ['🌱', '🚀', '🏛️', '🌍'],
        'items' => collect(config('jnuaf.history', []))->map(fn ($h) => [$cleanHistory($h['title']) . ' · ' . $cleanHistory($h['period']), $cleanHistory($h['text'])])->all(),
      ],
      [
        'type' => 'cards',
        'eyebrow' => 'Notre gouvernance',
        'title' => 'Des équipes <em>structurées</em>',
        'items' => array_merge(
          collect(config('jnuaf.governance', []))->map(fn ($g) => [
            'icon' => '◆', 'title' => $g['body'], 'text' => $g['level'] . ' · ' . $g['text'],
          ])->all(),
          collect(config('jnuaf.teams', []))->map(fn ($text, $team) => [
            'icon' => '•', 'title' => $team, 'text' => $text,
          ])->all()
        ),
      ],
    ],
    'cta' => [
      'title' => 'Envie d’avancer avec nous ?',
      'text' => 'Découvrez nos programmes, rejoignez le comité ou devenez partenaire.',
      'label' => 'Voir les programmes',
      'href' => route('v2.programmes'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'about'])
@endsection
