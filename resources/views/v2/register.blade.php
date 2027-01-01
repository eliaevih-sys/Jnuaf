@extends('proposal.layout')

@section('title', 'Inscription · JNUAF')

@section('content')
@php
  $brand = str_replace('#', '', config('jnuaf.organisation.name'));
  $profiles = $profiles ?? [];
  $page = [
    'eyebrow' => 'Participer',
    'title' => ['Réservez', 'votre place'],
    'lead' => 'Inscription gratuite à la JNUAF : le formulaire s’adapte à votre profil et à votre territoire.',
    'meta' => [($registrationsOpen ?? false) ? 'Inscriptions ouvertes' : 'Inscriptions fermées', count($profiles) . ' profils', 'Badge QR par e-mail'],
    'blocks' => [
      [
        'type' => 'cards',
        'eyebrow' => 'Quatre façons de participer',
        'title' => 'Choisissez <em>votre profil</em>',
        'items' => [
          ['icon' => '🙋', 'title' => 'Participante', 'text' => 'Je viens apprendre, découvrir les métiers et rencontrer la communauté.'],
          ['icon' => '🤝', 'title' => 'Bénévole', 'text' => 'J’aide à l’organisation, à l’accueil et aux ateliers sur mon territoire.'],
          ['icon' => '🧭', 'title' => 'Mentor', 'text' => 'J’accompagne des participantes et je partage mon expérience professionnelle.'],
          ['icon' => '🎤', 'title' => 'Intervenante', 'text' => 'Je prends la parole dans une conférence, un atelier ou un échange.'],
        ],
      ],
      [
        'type' => 'split',
        'eyebrow' => 'Avant de commencer',
        'title' => 'Un parcours <em>simple et rapide</em>',
        'text' => [
          'Comptez deux minutes : votre profil, vos coordonnées et votre territoire. Un email de confirmation vous est envoyé dès l’envoi du formulaire.',
          'Votre badge PDF avec QR code personnel est joint à l’email, puis renvoyé avec un rappel avant l’événement.',
        ],
        'image' => 'images/site/inscription-formulaire.jpeg',
        'alt' => 'Participantes de la JNUAF',
      ],
      [
        'type' => 'form-include',
        'eyebrow' => 'Formulaire',
        'title' => 'Inscrivez-vous <em>en deux minutes</em>',
        'note' => 'Les champs marqués d’un astérisque sont obligatoires.',
        'view' => 'home.registration',
        'data' => [
          'territories' => $territories,
          'profiles' => $profiles,
          'registrationsOpen' => $registrationsOpen,
          'lockedTerritory' => $lockedTerritory ?? null,
          'fullTerritoryIds' => $fullTerritoryIds,
        ],
      ],
      [
        'type' => 'steps',
        'eyebrow' => 'Votre parcours',
        'title' => 'De l’inscription <em>au jour J</em>',
        'icons' => ['📝', '✉️', '🎟️', '📱'],
        'items' => [
          ['Inscription', 'Un formulaire unique adapté à votre profil et à votre territoire.'],
          ['Confirmation', 'Un email arrive dès l’envoi, avec votre lien personnel.'],
          ['Badge', 'Votre badge PDF et son QR code personnel sont joints à l’email.'],
          ['Jour J', 'Présentez votre QR code à l’entrée : un scan suffit.'],
        ],
      ],
    ],
    'cta' => [
      'title' => 'Une question avant de vous inscrire ?',
      'text' => 'Retrouvez les réponses aux questions les plus fréquentes.',
      'label' => 'Consulter la FAQ',
      'href' => route('v2.faq'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'register'])
@endsection
