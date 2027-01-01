@extends('proposal.layout')

@section('title', 'Actualités')

@section('content')
@php
  $page = [
    'eyebrow' => 'Actualités',
    'title' => ['Nos', 'actualités'],
    'lead' => 'Les dernières nouvelles de la JNUAF.',
    'meta' => ['À venir'],
    'blocks' => [
      [
        'type' => 'soon',
        'title' => 'Le fil d’actualité arrive bientôt',
        'text' => 'Retrouvez dès maintenant les articles publiés sur la page Actualités.',
      ],
    ],
    'cta' => [
      'title' => 'Ne rien manquer',
      'text' => 'Consultez le fil d’actualités déjà en ligne.',
      'label' => 'Voir toutes les actualités',
      'href' => route('blog.index'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'news'])
@endsection
