<!doctype html>

<html lang="fr">

<head>

<meta charset="utf-8">

<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">

@include('partials.seo')
@yield('head')

<meta name="csrf-token" content="{{ csrf_token() }}">
@include('partials.favicons')



<link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}?v=1">

<link rel="stylesheet" href="{{ asset('css/site.css') }}?v=14">

<link rel="stylesheet" href="{{ asset('css/sponsors.css') }}?v=2">
<link rel="stylesheet" href="{{ asset('css/footer.css') }}?v=10">
<link rel="stylesheet" href="{{ asset('css/lot31.css') }}?v=8">
<link rel="stylesheet" href="{{ asset('css/proposal.css') }}?v=1">
<link rel="stylesheet" href="{{ asset('css/proposal-pages.css') }}?v=1">
<link rel="stylesheet" href="{{ asset('css/jnuaf-design.css') }}?v=4">
</head>

<body class="v2-bg proposal" data-jnuaf-design="public">

<div class="topbar">
  <div class="wrap">
    <span><strong>{{ config('jnuaf.organisation.name') }}</strong> · Journée du Numérique au Féminin</span>
    <a href="{{ route('v2.committee') }}">Candidatures au comité d’organisation ouvertes · rejoignez le mouvement</a>
  </div>
</div>

<header class="nav site-header">

  <div class="wrap header-wrap">

    <a class="brand" href="{{ route('home') }}" aria-label="JNUAF v2">

      <img class="brand-logo" src="{{ asset('images/logo.jpg') }}" alt="JNUAF" width="200" height="200">
      <span class="brand__text"><b>JNUAF</b><small>Numérique au féminin</small></span>

    </a>

    <nav id="mainNav" class="main-nav" aria-label="Navigation principale">
      @include('partials.nav')
    </nav>

    <div class="nav-actions header-actions">

      <button type="button" id="theme-toggle" aria-label="Changer le mode d'affichage" title="Mode sombre ou clair" style="background:none;border:1.5px solid var(--line);border-radius:999px;padding:6px 10px;color:var(--ink);font:inherit;cursor:pointer">☾</button>

      <a class="btn btn-ghost nav-space account-link" href="{{ route('account.show') }}" aria-label="Mon espace">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="8" r="3.4"/><path d="M4.5 20c.6-3.6 3.6-6 7.5-6s6.9 2.4 7.5 6"/></svg>
        <span>Mon espace</span>
      </a>
      <a class="btn btn-orange btn-primary" href="{{ route('v2.register') }}">S&#39;inscrire <span class="arrow" aria-hidden="true">→</span></a>
      <button class="burger" type="button" aria-controls="mainNav" aria-expanded="false" aria-label="Ouvrir le menu"><span></span></button>

    </div>

  </div>

</header>

<main id="top">
@if (session('flash'))
    <div class="flash" role="status">
        <div class="wrap">{{ session('flash') }}</div>
    </div>
@endif
@if (! empty($pageDraft))<div class="flash" role="status"><div class="wrap">Brouillon : cette page n'est visible que par les administrateurs.</div></div>@endif

  @yield('content')

</main>

@if (! request()->routeIs('v2.chat', 'v2.components', 'v2.partners', 'admin.*'))
    @include('partials.partner-band')
@endif

@if (! request()->routeIs('v2.chat', 'v2.home', 'v2.old_index', 'v2.components', 'admin.*'))
    @include('home.sponsors')
@endif

@if (! request()->routeIs('v2.chat', 'v2.components', 'admin.*'))
    @include('partials.newsletter-band')
@endif

{{-- Invitation à s'inscrire : sur toutes les pages publiques (accueil, blog, pages…), sauf l'inscription elle-même et le chat. --}}
@if (! request()->routeIs('v2.register', 'v2.register.*', 'v2.chat', 'v2.components', 'v2.team.consent.*', 'v2.team.linkedin.*', 'admin.*'))
    @include('partials.signup-nudge')
@endif


@include('partials.footer')<!-- jnuaf-s60b -->

<script>

(function(){

  var b=document.getElementById('theme-toggle'); if(!b){return;}

  var set=function(m){document.documentElement.setAttribute('data-theme',m);try{localStorage.setItem('jnuaf-theme',m)}catch(e){} b.textContent=m==='dark'?'☀':'☾';};

  var cur=(function(){try{return localStorage.getItem('jnuaf-theme')||'auto'}catch(e){return 'auto'}})();

  var dark=cur==='dark'||(cur==='auto'&&window.matchMedia('(prefers-color-scheme: dark)').matches);

  document.documentElement.setAttribute('data-theme', dark?'dark':'light');

  b.textContent=dark?'☀':'☾';

  b.addEventListener('click',function(){var isDark=document.documentElement.getAttribute('data-theme')==='dark';var next=isDark?'light':'dark';cur=next;set(next);});

})();

</script>

<link rel="stylesheet" href="{{ asset('css/phenixia.css') }}?v=3">
<script src="{{ asset('js/site.js') }}?v=10" defer></script>
<script src="{{ asset('js/phenixia.js') }}?v=5" data-base="{{ url('chatbot') }}" data-chat-url="{{ route('v2.chat') }}" data-home-url="{{ url('/') }}" defer></script><!-- jnuaf-s108 -->

<script>
// Menu : sous-menus au clic (téléphone et clavier) ; au survol sur ordinateur (CSS).
document.querySelectorAll('#mainNav .sub-toggle').forEach(function (b) {
  b.addEventListener('click', function (e) {
    e.stopPropagation();
    var li = b.parentElement, open = !li.classList.contains('open');
    document.querySelectorAll('#mainNav .has-sub.open').forEach(function (x) { x.classList.remove('open'); x.querySelector('.sub-toggle').setAttribute('aria-expanded', 'false'); });
    if (open) { li.classList.add('open'); b.setAttribute('aria-expanded', 'true'); }
  });
});
document.addEventListener('click', function () { document.querySelectorAll('#mainNav .has-sub.open').forEach(function (x) { x.classList.remove('open'); }); });
</script>
<link rel="stylesheet" href="{{ asset('css/cookie-banner.css') }}?v=1">
@include('partials.cookie-banner')
<script src="{{ asset('js/input-guard.js') }}?v=2" defer></script>
</body>

</html>


<!-- jnuaf-s70 -->
<!-- jnuaf-s71 -->