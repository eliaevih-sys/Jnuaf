@extends('proposal.layout')

@section('title', 'Autorisation parentale')

@section('robots', 'noindex,nofollow')

@section('content')
@php
  $page = [
    'eyebrow' => 'Autorisation parentale',
    'title' => ['Inscription de', $registration->first_name],
    'lead' => 'Une autorisation est nécessaire pour les participantes de moins de 15 ans.',
    'meta' => ['Réservé au parent ou responsable légal'],
    'blocks' => [
      [
        'type' => 'form-include',
        'title' => 'Donnez <em>votre accord</em>',
        'note' => 'Le badge d’accès est envoyé dès réception de votre accord.',
        'view' => 'v2.partials.parent-consent-form',
        'data' => ['registration' => $registration, 'token' => $token, 'done' => $done],
      ],
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'parent-consent'])
@endsection
