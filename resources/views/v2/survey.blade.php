@extends('proposal.layout')

@section('title', 'Votre avis')

@section('robots', 'noindex,nofollow')

@section('content')
@php
  $page = [
    'eyebrow' => 'Votre avis',
    'title' => ['Comment s’est passée', 'la JNUAF'],
    'lead' => 'Votre retour aide l’équipe à préparer la prochaine édition.',
    'meta' => ['Deux minutes', 'Anonyme', 'Une seule réponse'],
    'blocks' => [
      [
        'type' => 'form-include',
        'title' => 'Partagez <em>votre expérience</em>',
        'note' => 'Vos réponses sont enregistrées une seule fois.',
        'view' => 'v2.partials.survey-form',
        'data' => ['registration' => $registration, 'done' => $done],
      ],
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'survey'])
@endsection
