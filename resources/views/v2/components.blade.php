@extends('proposal.layout')

@section('title', 'Composants v2')

@section('content')
@php
  $demoHtml = '<div class="pcards pcards--wide">'
    . '<article class="pcard"><span class="pcard__icon" aria-hidden="true">◆</span><h3>Boutons</h3><p>'
    . '<a class="btn btn-primary" href="#">Bouton principal</a> '
    . '<a class="btn btn-ghost" href="#">Bouton secondaire</a></p></article>'
    . '<article class="pcard"><span class="pcard__icon" aria-hidden="true">◈</span><h3>Carte</h3>'
    . '<p>Exemple de carte avec le style de la maquette.</p></article>'
    . '</div>';
  $page = [
    'eyebrow' => 'Design system',
    'title' => ['Composants', 'v2'],
    'lead' => 'Démonstration des composants du design, réutilisés tels quels.',
    'meta' => ['Boutons', 'Cartes', 'Formulaire'],
    'blocks' => [
      ['type' => 'html', 'html' => $demoHtml],
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'components'])
@endsection
