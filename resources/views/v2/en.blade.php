@extends('proposal.layout')

@section('title', 'Women in Digital Day · JNUAF')

@section('head')
<meta name="description" content="JNUAF – Women in Digital Day: we introduce girls and women to digital careers, AI and cybersecurity, in Côte d’Ivoire, Senegal, Morocco and France. Free registration.">
<link rel="alternate" hreflang="en" href="{{ route('v2.en') }}"><link rel="alternate" hreflang="fr" href="{{ route('home') }}">
@endsection

@section('content')
@php
  $page = [
    'eyebrow' => 'English',
    'title' => ['Women in Digital', 'Day'],
    'lead' => 'Since 2021, the JNUAF (Journée du Numérique au Féminin) has introduced girls and women to digital careers, artificial intelligence and cybersecurity, from secondary school to their first job. Born in Abidjan, it now runs in Côte d’Ivoire, Senegal, Morocco and France.',
    'meta' => ['Since 2021', 'Africa · Europe', 'Free registration'],
    'blocks' => [
      [
        'type' => 'split',
        'eyebrow' => 'Our movement',
        'title' => 'A community <em>all year long</em>',
        'text' => [
          'JNUAF is an international organisation for the place of women in the digital world. Alongside its annual flagship event, its programmes run in schools, universities and territories throughout the year.',
          'Everyone can take part: pupils and students, professionals, mentors, partners and local teams.',
        ],
        'image' => 'images/site/accueil-hero.jpeg',
        'alt' => 'JNUAF participants together during a sharing moment',
        'href' => route('v2.about'),
        'link' => 'About us',
      ],
      [
        'type' => 'cards',
        'eyebrow' => 'Get involved',
        'title' => 'Find <em>your way in</em>',
        'items' => [
          ['icon' => '🎟️', 'title' => 'Attend', 'text' => 'Free registration, badge with QR code sent by e-mail (form in French).', 'href' => route('v2.register')],
          ['icon' => '🤝', 'title' => 'Join the team', 'text' => 'Volunteer, mentor or organising committee member in your city.', 'href' => route('v2.committee')],
          ['icon' => '📈', 'title' => 'Become a partner', 'text' => 'Employer branding, talent pool (VIP CV Box), visibility in Africa and Europe.', 'href' => route('v2.partners') . '#partner-form'],
          ['icon' => '✉️', 'title' => 'Contact', 'text' => 'Questions in English are welcome: contact@jnuaf.org', 'href' => 'mailto:contact@jnuaf.org'],
        ],
      ],
      [
        'type' => 'steps',
        'eyebrow' => 'Our model',
        'title' => 'From discovery <em>to employment</em>',
        'items' => collect(config('jnuaf.model', []))->map(fn ($m) => [
          $m['verb'], $m['text'],
        ])->all(),
        'icons' => ['🔎', '💫', '📚', '🤝', '🚀'],
      ],
    ],
    'cta' => [
      'title' => 'Ready to join us?',
      'text' => 'Registration is free and open to all participants.',
      'label' => 'Register',
      'href' => route('v2.register'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'en'])
@endsection
