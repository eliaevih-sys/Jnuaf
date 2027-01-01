@extends('proposal.layout')

@section('title', 'Votre profil LinkedIn')

@section('robots', 'noindex,nofollow')

@section('content')
@php
  $page = [
    'eyebrow' => 'Équipe',
    'title' => ['Votre profil', 'LinkedIn'],
    'lead' => 'Reliez votre nom à votre profil professionnel sur la page Équipe.',
    'meta' => ['Lien public', 'Modifiable à tout moment'],
    'blocks' => [
      [
        'type' => 'form-include',
        'title' => 'Votre lien <em>professionnel</em>',
        'view' => 'v2.partials.team-linkedin-form',
        'data' => ['name' => $name, 'current' => $current, 'action' => $action, 'done' => $done ?? false],
      ],
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'team-linkedin'])
@endsection
