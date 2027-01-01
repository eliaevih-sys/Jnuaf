@extends('proposal.layout')

@section('title', 'Mon inscription · '.$registration->eventTitle())

@section('robots', 'noindex,nofollow')

@section('content')
@php
  $page = [
    'eyebrow' => 'Mon inscription',
    'title' => ['Bonjour', $registration->first_name],
    'lead' => 'Retrouvez ici les informations que vous nous avez confiées. Vous pouvez les modifier, annuler votre venue ou les supprimer définitivement.',
    'meta' => [$registration->eventTitle(), $registration->status->label(), $registration->territory->city . ' (' . $registration->territory->country . ')'],
    'blocks' => [
      [
        'type' => 'form-include',
        'title' => 'Gérer <em>mon inscription</em>',
        'view' => 'registration.partials.manage-forms',
        'data' => ['registration' => $registration, 'token' => $token],
      ],
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'manage'])
<!-- jnuaf-s95 -->
@endsection
