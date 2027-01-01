@extends('proposal.layout')

@section('title', 'Partenaires · JNUAF')

@section('content')
@php
  $contacts = \App\Support\SiteStats::zoneContacts();
  $benefits = collect(config('jnuaf.partners.benefits', []))->map(fn ($text) => [
    'icon' => '✦',
    'title' => 'Un engagement utile',
    'text' => $text,
  ])->all();

  $contactHtml = '<div class="pp-contacts">';
  foreach ($contacts as $c) {
    $zone = e($c['zone'] ?? '');
    $who = e(($c['name'] ?? '') ? ($c['name'] . ' · ' . ($c['role'] ?? '')) : ($c['role'] ?? ''));
    $phone = e($c['phone'] ?? '');
    $tel = e($c['tel'] ?? '');
    $contactHtml .= '<div class="pp-contact"><span class="pp-zone">' . $zone . '</span><span>' . $who . '</span>';
    if ($phone !== '') {
      $contactHtml .= '<a class="call-link" href="tel:' . $tel . '" data-call="' . $phone . '">' . $phone . '</a>';
    }
    $contactHtml .= '</div>';
  }
  $contactHtml .= '</div>';
  $achievementsHtml = view('partials.achievements')->render();

  $page = [
    'eyebrow' => 'Partenariats & soutien',
    'title' => ['Faisons grandir', 'ensemble'],
    'lead' => 'La JNUAF agit en Afrique et en Europe : événements, formations, mentorat et mise en relation avec les entreprises. Votre soutien a un impact direct et visible.',
    'meta' => ['Afrique · Europe', 'Sourcing de talents', 'RSE & visibilité'],
    'blocks' => [
      [
        'type' => 'split',
        'eyebrow' => 'Pourquoi nous soutenir',
        'title' => 'La place des femmes <em>dans le numérique</em>',
        'text' => [
          'Entreprises, écoles, collectivités, institutions et bailleurs : il existe plusieurs façons de soutenir JNUAF, ponctuellement ou dans la durée.',
          'Besoins prioritaires : équipement, logistique et communication de la Tournée, offres de stage et d’emploi.',
        ],
        'image' => 'images/site/partenaires-formulaire.jpeg',
        'alt' => 'Échanges entre participantes et partenaires de la JNUAF',
      ],
      [
        'type' => 'cards',
        'eyebrow' => 'Ce que vous apportez',
        'title' => 'Un partenariat <em>à impact mesurable</em>',
        'items' => $benefits,
      ],
      [
        'type' => 'steps',
        'eyebrow' => 'Le partenariat',
        'title' => 'De la prise de contact <em>à l’action</em>',
        'icons' => ['✉️', '📍', '🔐', '🤝'],
        'items' => [
          ['Vous nous écrivez', 'Le formulaire ci-dessous : votre organisation et la forme de soutien envisagée.'],
          ['Échange avec votre zone', 'La présidence Afrique ou Europe vous recontacte pour construire une proposition adaptée.'],
          ['Espace partenaires', 'Dossier de partenariat, documents et suivi, partagés dans un espace sécurisé à votre nom.'],
          ['Nous agissons ensemble', 'Convention, visibilité de votre organisation et bilan partagé à l’issue de l’édition.'],
        ],
      ],
      [
        'type' => 'html',
        'html' => $contactHtml,
      ],
      [
        'type' => 'html',
        'html' => $achievementsHtml,
      ],
      [
        'type' => 'form-include',
        'eyebrow' => 'Devenir partenaire',
        'title' => 'Parlons de <em>votre projet</em>',
        'note' => 'Le formulaire s’adapte à votre organisation et à la forme de soutien choisie.',
        'view' => 'home.partners',
      ],
    ],
    'cta' => [
      'title' => 'Vous recrutez des talents féminins ?',
      'text' => 'La Boîte à CV VIP met en relation nos participantes et les entreprises partenaires.',
      'label' => 'Découvrir la Boîte à CV',
      'href' => route('v2.cvbox'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'partners'])
@endsection
