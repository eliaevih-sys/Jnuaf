@extends('proposal.layout')

@section('title', 'Page équipe : votre accord')

@section('content')
@php
  $page = [
    'eyebrow' => 'Équipe',
    'title' => ['Votre accord pour la page', 'Équipe'],
    'lead' => 'Vous décidez de l’apparition de votre photo, de votre nom et de votre pôle sur la page Équipe.',
    'meta' => ['Un choix révocable à tout moment'],
    'blocks' => [
      [
        'type' => 'form-include',
        'title' => 'Votre <em>visibilité</em>',
        'view' => 'v2.partials.team-consent-form',
        'data' => ['name' => $name, 'given' => $given, 'action' => $action, 'done' => $done ?? false, 'accepted' => $accepted ?? false],
      ],
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'team-consent'])
@endsection
