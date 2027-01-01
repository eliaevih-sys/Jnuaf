@extends('proposal.layout')

@section('title', 'Boîte à CV VIP · JNUAF')

@section('content')
@php
  $page = [
    'eyebrow' => 'Boîte à CV VIP',
    'title' => ['Votre CV', 'chez nos partenaires'],
    'lead' => 'Vous avez participé à un événement JNUAF ? Déposez votre CV dans la Boîte VIP : il est proposé aux entreprises partenaires qui recrutent en stage, en alternance ou en premier emploi.',
    'meta' => ['Boîte VIP', 'Dépôt libre', 'CV jamais publié'],
    'blocks' => [
      [
        'type' => 'split',
        'eyebrow' => 'Deux façons de déposer',
        'title' => 'Une opportunité <em>à votre mesure</em>',
        'text' => [
          'La Boîte VIP est réservée aux participant(e)s d’un événement JNUAF, avec l’identifiant de votre badge.',
          'Le dépôt libre est ouvert à toutes et tous : l’équipe JNUAF consulte votre CV et le transmet si une opportunité correspond.',
        ],
        'image' => 'images/site/boite-a-cv.jpeg',
        'alt' => 'Étudiante préparant sa candidature',
      ],
      [
        'type' => 'steps',
        'eyebrow' => 'Comment ça marche',
        'title' => 'Du dépôt <em>à l’opportunité</em>',
        'icons' => ['🎟️', '📄', '🔐', '💼'],
        'items' => [
          ['Choisissez la boîte', 'VIP avec votre identifiant de badge, ou dépôt libre.'],
          ['Déposez votre CV', 'Un PDF de 2 Mo maximum, avec vos coordonnées et votre recherche.'],
          ['Transmission', 'Votre CV est partagé uniquement avec les partenaires concernés.'],
          ['Échange', 'Les entreprises vous contactent directement pour leurs offres.'],
        ],
      ],
      [
        'type' => 'form-include',
        'eyebrow' => 'Dépôt de CV',
        'title' => 'Déposez <em>votre CV</em>',
        'note' => 'Votre CV n’est jamais publié sur le site. Vous pouvez demander sa suppression à tout moment.',
        'view' => 'v2.partials.cvbox-form',
      ],
      [
        'type' => 'text',
        'text' => [
          'Vos données sont conservées par la JNUAF et partagées avec ses partenaires uniquement pour des offres de stage, d’alternance, d’emploi ou de mentorat. Pour toute demande de suppression : ' . config('jnuaf.legal.privacy_email') . '.',
        ],
      ],
    ],
    'cta' => [
      'title' => 'Vous êtes entreprise partenaire ?',
      'text' => 'Accédez aux profils de la communauté JNUAF et à la Boîte à CV VIP dans votre espace sécurisé.',
      'label' => 'Devenir partenaire',
      'href' => route('v2.partners'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'cvbox'])
@endsection
