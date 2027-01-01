<!doctype html>
<html lang="fr" data-sensitive-base="{{ url('admin/confirmation-sensible') }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="robots" content="noindex,nofollow">
  @include('partials.favicons')
  <title>@yield('title') · Admin JNUAF</title>
  <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}?v=1">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=6">
  <link rel="stylesheet" href="{{ asset('css/admin-nav.css') }}?v=1">
</head>
<body>
@php($u = auth()->user())
<div class="shell">
  
<?php

  $pending = $u->isSuperAdmin()

      ? \App\Models\SensitiveAction::where('status', 'pending')->where('expires_at', '>', now())->count()

      : 0;

  // Menu regroupé par usage (lot 30) : chaque page reste à la même adresse.
  $navGroups = [
    ['label' => "📅 \u{c9}v\u{e9}nements", 'items' => [
      ['admin.events.index', 'admin.events.*', "\u{c9}v\u{e9}nements", true],
      ['admin.registrations.index', 'admin.registrations.*', 'Inscriptions', 'coord'],
      ['admin.checkin.index', 'admin.checkin.*', 'Pointage', false],
      ['admin.program.index', 'admin.program.*', 'Programme', true],
      ['admin.speakers.index', 'admin.speakers.*', 'Intervenant(e)s', true],
      ['admin.territories.index', 'admin.territories.*', 'Territoires', true],
    ]],
    ['label' => "🧑‍🤝‍🧑 Comit\u{e9}", 'items' => [
      ['admin.committee.index', ['admin.committee.*', 'admin.grades.*'], "Candidatures & page \u{c9}quipe", true],
      ['admin.poles.board', 'admin.poles.*', "Mon p\u{f4}le", 'pole'],
      ['admin.cards.index', 'admin.cards.*', 'Cartes de membre', true],
      ['admin.drive.index', 'admin.drive.*', "Drive", false],
    ]],
    ['label' => '🤝 Partenaires', 'items' => [
      ['admin.partners.index', ['admin.partners.*', 'admin.partner-portal.*', 'admin.partner-logos.*'], 'Demandes & documents', true],
      ['admin.prospects.index', 'admin.prospects.*', "Prospection", 'partenariats'],
      ['admin.letters.index', 'admin.letters.*', "Courriers partenariats", 'partenariats'],
      ['admin.sponsors.index', 'admin.sponsors.*', 'Bandeau partenaires', true],
      ['admin.cvbox.index', 'admin.cvbox.*', "Bo\u{ee}te \u{e0} CV VIP", true],
    ]],
    ['label' => '🌐 Site & blog', 'items' => [
      ['admin.posts.index', ['admin.posts.*', 'admin.comments.*'], 'Blog & commentaires', true],
      ['admin.pages.index', 'admin.pages.*', 'Pages publiques', true],
      ['admin.impact.index', 'admin.impact.*', "Chiffres d\u{2019}impact", true],
      ['admin.content.home', ['admin.content.*', 'admin.interventions.*', 'admin.surveys.*'], 'Contenus & demandes', true],
      ['admin.gallery.index', 'admin.gallery.*', 'Galerie', true],
      ['admin.chatbot.index', 'admin.chatbot.*', 'Chatbot PHENIXIA', true],
      ['admin.preview.index', 'admin.preview.*', "Coup d\u{2019}\u{153}il", true],
    ]],
    ['label' => '✉️ Communication', 'items' => [
      ['admin.newsletter.index', 'admin.newsletter.*', 'Newsletter', true],
      ['admin.mailbox.inbox', 'admin.mailbox.*', 'Messagerie', true],
      ['admin.chat.show', 'admin.chat.*', 'Discussions', false],
    ]],
    ['label' => '⚙️ Administration', 'items' => [
      ['admin.sensitive.index', 'admin.sensitive.*', 'Validations', true, true],
      ['admin.users.index', 'admin.users.*', "Comptes & exports", true],
      ['admin.settings.edit', 'admin.settings.*', "Param\u{e8}tres", true],
      ['admin.security.index', 'admin.security.*', "Journal de s\u{e9}curit\u{e9}", true],
      ...(auth()->user()?->isSuperAdmin() ? [['admin.audit.rights', 'admin.audit.*', 'Audit des droits', true]] : []),
      ['admin.trash.index', 'admin.trash.*', 'Corbeille', true, false],
    ]],
  ];

  $navGroups = collect($navGroups)->map(function ($g) use ($u) {

      $g['items'] = array_values(array_filter($g['items'], fn ($i) => $u->isAdmin() || $i[3] === false || ($i[3] === 'coord' && $u->canCoordinate()) || ($i[3] === 'partenariats' && \App\Support\PoleAccess::inPole($u, \App\Support\PoleAccess::PARTNERSHIPS)) || ($i[3] === 'pole' && (\App\Support\PoleAccess::poleKey($u) !== null || $u->canCoordinate()))));

      return $g;

  })->filter(fn ($g) => count($g['items']) > 0)->values()->all();

?>

<aside class="side" id="admin-side">

  <div class="side-top">

    <a class="brand" href="{{ route('admin.dashboard') }}" aria-label="JNUAF, tableau de bord"><img class="brand-logo" src="{{ asset('images/logo.jpg') }}" alt="JNUAF" width="200" height="200"></a>

    <button type="button" class="menu-toggle" aria-expanded="false" aria-controls="admin-nav">Menu</button>

  </div>

  <nav class="side-nav" id="admin-nav" aria-label="Navigation principale">

    @if ($u->canCoordinate())<a class="nav" href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>🏠 Tableau de bord</a>@endif

    @foreach ($navGroups as $g)

      <?php $open = collect($g['items'])->contains(fn ($i) => request()->routeIs($i[1])); ?>

      <details class="grp" @if ($open) open @endif>

        <summary>{!! $g['label'] !!}</summary>

        @foreach ($g['items'] as $i)

          <a class="nav" href="{{ route($i[0]) }}" @if (request()->routeIs($i[1])) aria-current="page" @endif>{!! $i[2] !!}@if (! empty($i[4]) && $pending > 0)<span class="badge-count">{{ $pending }}</span>@endif</a>

        @endforeach

      </details>

    @endforeach

    <a class="nav" href="{{ route('admin.profile') }}" @if (request()->routeIs('admin.profile*')) aria-current="page" @endif>Mon profil</a>

    <a class="nav" href="{{ route('home') }}" target="_blank" rel="noopener">Voir le site &#8599;</a>

  </nav>

  <div class="who">
      
<a href="{{ route('admin.profile') }}" style="display:flex;align-items:center;gap:8px;color:inherit;text-decoration:none">@if($u->avatar_path)<img src="{{ $u->avatarUrl() }}" alt="" width="36" height="36" style="border-radius:50%;object-fit:cover">@else<span style="width:36px;height:36px;border-radius:50%;background:#E3F1E5;color:#14592A;display:inline-flex;align-items:center;justify-content:center;font-weight:700">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>@endif<span>{{ $u->name }}</span></a>
<br>
      <span style="opacity:.75">{{ $u->role->label() }}@if ($u->territory) · {{ $u->territory->city }}@endif</span><br>
      <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Se déconnecter</button></form>
    </div>

</aside>

  <main class="main">
    @if (session('status'))<div class="flash" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())
      <div class="errors" role="alert"><strong>Certaines informations sont invalides :</strong><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
  </main>
</div>
@stack('scripts')
<script src="{{ asset('js/admin-ui.js') }}?v2" defer></script>
<script src="{{ asset('js/admin-nav.js') }}?v=1" defer></script>
<script src="{{ asset('js/sensitive-modal.js') }}?v=1" defer></script>
<script src="{{ asset('js/input-guard.js') }}?v=2" defer></script>
</body>
</html>
