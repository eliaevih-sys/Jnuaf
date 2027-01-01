<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  @include('partials.seo')
  @yield('head')
  <meta name="csrf-token" content="{{ csrf_token() }}">
  @include('partials.favicons')

  {{-- Shell exact de la proposition : seules ces deux feuilles définissent le design. --}}
  <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}?v=1">
  <link rel="stylesheet" href="{{ asset('css/proposal.css') }}?v=16">
  <link rel="stylesheet" href="{{ asset('css/proposal-pages.css') }}?v=12">
</head>
<body class="proposal" id="top">

@php
  $brand = $proposalBrand ?? str_replace('#', '', config('jnuaf.organisation.name'));

  $footerContacts = \App\Support\SiteStats::zoneContacts();
  $footerCities = \App\Models\Territory::where('is_active', true)->orderBy('position')->pluck('city');
  $footerVisits = \App\Support\SiteStats::visits();

  $defaultSocials = [
    ['label' => 'Facebook', 'url' => 'https://www.facebook.com/jnuaforg', 'tip' => 'Facebook : actualités, photos et annonces de la JNUAF', 'icon' => 'facebook'],
    ['label' => 'Instagram', 'url' => 'https://www.instagram.com/jnuaf/', 'tip' => 'Instagram : coulisses, visuels et stories des événements', 'icon' => 'instagram'],
    ['label' => 'LinkedIn', 'url' => 'https://www.linkedin.com/company/jnuaforg/', 'tip' => 'LinkedIn : partenariats, intervenant(e)s et opportunités professionnelles', 'icon' => 'linkedin'],
    ['label' => 'Chaîne WhatsApp', 'url' => 'https://whatsapp.com/channel/0029VbBT1GUGehETr62UCc0w', 'tip' => 'Chaîne WhatsApp : recevoir les annonces officielles', 'icon' => 'whatsapp'],
    ['label' => 'Communauté WhatsApp', 'url' => 'https://chat.whatsapp.com/K522h400XTdG4SU96FxKXb?s=cl&p=i&mlu=4&ilr=4', 'tip' => 'Communauté WhatsApp : échanger avec les membres et participantes', 'icon' => 'whatsapp-community'],
  ];
  $configuredSocials = config('jnuaf_social.links', []);
  $footerSocials = is_array($configuredSocials) && count($configuredSocials) > 0 ? $configuredSocials : $defaultSocials;
  $socialIcon = function (array $link): string {
    if (! empty($link['icon'])) { return (string) $link['icon']; }
    $haystack = mb_strtolower((string) ($link['label'] ?? '') . ' ' . (string) ($link['url'] ?? ''));
    if (str_contains($haystack, 'facebook')) { return 'facebook'; }
    if (str_contains($haystack, 'instagram')) { return 'instagram'; }
    if (str_contains($haystack, 'linkedin')) { return 'linkedin'; }
    if (str_contains($haystack, 'channel') || str_contains($haystack, 'chaîne')) { return 'whatsapp'; }
    if (str_contains($haystack, 'whatsapp')) { return 'whatsapp-community'; }
    return 'facebook';
  };
@endphp

<div class="topbar">
  <div class="wrap">
    <span><strong>{{ $brand }}</strong> · Journée du Numérique au Féminin</span>
    <a href="{{ route('v2.committee') }}">Candidatures au comité d’organisation ouvertes · rejoignez le mouvement</a>
  </div>
</div>

<header class="site-header">
  <div class="wrap header-wrap">
    <input class="nav-toggle-input" type="checkbox" id="navToggle" aria-label="Ouvrir le menu de navigation">
    <label class="nav-toggle" for="navToggle"><i aria-hidden="true"></i>Menu</label>

    <a class="brand" href="{{ route('home') }}" aria-label="JNUAF — accueil">
      <img src="{{ asset('images/logo.jpg') }}" alt="JNUAF" width="48" height="48">
      <span class="brand__text"><b>JNUAF</b><small>Numérique au féminin</small></span>
    </a>

    <nav class="main-nav" aria-label="Navigation principale">
      @include('proposal.partials.nav')
    </nav>

    <div class="header-actions">
      <a class="account-link" href="{{ route('account.show') }}" aria-label="Mon espace">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="8" r="3.4"/><path d="M4.5 20c.6-3.6 3.6-6 7.5-6s6.9 2.4 7.5 6"/></svg>
        <span>Mon espace</span>
      </a>
      <a class="btn btn-primary" href="{{ route('v2.register') }}">S’inscrire <span class="arrow" aria-hidden="true">→</span></a>
    </div>
  </div>
</header>

@if (session('flash'))
  <div class="visually-hidden" role="status">{{ session('flash') }}</div>
@endif
@if (! empty($pageDraft))
  <div class="visually-hidden" role="status">Brouillon : cette page n'est visible que par les administrateurs.</div>
@endif

@yield('content')

<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Photo agrandie" hidden>
  <button class="lightbox__close" type="button" data-lightbox-close aria-label="Fermer la photo">×</button>
  <button class="lightbox__prev" type="button" data-lightbox-prev aria-label="Photo précédente">‹</button>
  <figure>
    <img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="" aria-hidden="true">
    <figcaption><b data-lightbox-counter></b><span data-lightbox-caption></span></figcaption>
  </figure>
  <button class="lightbox__next" type="button" data-lightbox-next aria-label="Photo suivante">›</button>
</div>

<footer class="site-footer">
  <div class="wrap">
    <div class="footer-grid">
      <div class="footer-brand">
        <h3>{{ $brand }}</h3>
        <p>La Journée du Numérique au Féminin rassemble, forme et met en lumière les femmes du numérique, de l’Afrique à l’Europe.</p>
        <p class="social-title">Nous suivre :</p>
        <div class="socials">
          @foreach ($footerSocials as $link)
            @php
              $label = (string) ($link['label'] ?? 'Réseau social');
              $tip = (string) ($link['tip'] ?? $link['title'] ?? $label);
              $url = ! empty($link['url']) ? (string) $link['url'] : route('home');
            @endphp
            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" data-tip="{{ $tip }}" title="{{ $tip }}" aria-label="{{ $label }} (s’ouvre dans un nouvel onglet)">
              @include('proposal.partials.social-icon', ['name' => $socialIcon($link)])
              <span class="visually-hidden">{{ $label }}</span>
            </a>
          @endforeach
        </div>
      </div>

      <div class="footer-col">
        <h4>Découvrir</h4>
        <a href="{{ route('v2.about') }}#qui-sommes-nous">Qui sommes-nous</a>
        <a href="{{ route('v2.team') }}">Équipe</a>
        <a href="{{ route('blog.index') }}">Actualités</a>
      </div>

      <div class="footer-col">
        <h4>Participer</h4>
        <a href="{{ route('v2.register') }}">S’inscrire</a>
        <a href="{{ route('v2.committee') }}">Rejoindre le comité</a>
        <a href="{{ route('v2.partners') }}">Devenir partenaire</a>
        <a href="{{ route('v2.faq') }}">FAQ</a>
      </div>

      <div class="footer-col">
        <h4>Nous contacter</h4>
        @foreach ($footerContacts as $contact)
          @if (! empty($contact['phone']))
            <a class="footer-contact" href="https://wa.me/{{ preg_replace('/\D+/', '', (string) $contact['phone']) }}?text={{ rawurlencode('Bonjour JNUAF, ') }}" target="_blank" rel="noopener noreferrer">
              @include('proposal.partials.social-icon', ['name' => 'whatsapp-contact'])
              <span>Zone {{ $contact['zone'] }} WhatsApp</span>
            </a>
          @endif
        @endforeach
        <a class="footer-contact" href="mailto:{{ config('jnuaf.contact_email', 'contact@jnuaf.org') }}?subject={{ rawurlencode('Contact via le site JNUAF') }}">
          @include('proposal.partials.social-icon', ['name' => 'mail'])
          <span>Nous écrire</span>
        </a>
      </div>
    </div>

    <div class="footer-bottom">
      <span>&copy; {{ now()->year }} Association JNUAF · Journée du Numérique au Féminin · <a href="{{ route('v2.legal') }}">Mentions légales</a> · <a href="{{ route('v2.legal') }}#confidentialite">Confidentialité</a> · <a href="{{ route('cookies') }}">Cookies</a></span>
      <span>
        {{ $footerCities->isNotEmpty() ? $footerCities->implode(' · ') : 'Abidjan · Bouaké · Paris · Dijon · Angers' }}
        <span class="visually-hidden flip-counter" data-url="{{ route('v2.visits') }}" data-value="{{ $footerVisits }}">
          <span class="flip-digits" aria-hidden="true">@foreach (str_split(str_pad((string) $footerVisits, 4, '0', STR_PAD_LEFT)) as $digit)<span class="flip-d">{{ $digit }}</span>@endforeach</span>
          <span class="flip-label">Visiteurs</span>
          <span data-visits-text>{{ number_format($footerVisits, 0, ',', ' ') }} visiteurs</span>
        </span>
      </span>
    </div>
  </div>
</footer>

<script>
  (function () {
    var items = document.querySelectorAll('[data-reveal]');
    if (!('IntersectionObserver' in window)) {
      items.forEach(function (el) { el.classList.add('is-visible'); });
    } else {
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
      items.forEach(function (el) { observer.observe(el); });
    }

    var navItems = document.querySelectorAll('.nav-item');
    var mobileNav = window.matchMedia('(max-width: 1020px)');
    var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');

    function setNavItem(item, open) {
      item.classList.toggle('is-open', open);
      var link = item.querySelector('.nav-link');
      if (link) { link.setAttribute('aria-expanded', String(open)); }
    }

    function closeNavItems(except) {
      navItems.forEach(function (item) {
        if (item !== except) { setNavItem(item, false); }
      });
    }

    navItems.forEach(function (item) {
      var link = item.querySelector('.nav-link');
      if (!link) { return; }

      /* Desktop : survol et focus ouvrent le panneau, un seul à la fois. */
      if (finePointer.matches && !mobileNav.matches) {
        item.addEventListener('mouseenter', function () {
          closeNavItems(item);
          setNavItem(item, true);
        });
        item.addEventListener('mouseleave', function () { setNavItem(item, false); });
      }

      /* Mobile : accordéon au clic, le lien du titre mène à la page hub. */
      link.addEventListener('click', function (event) {
        if (!mobileNav.matches) { return; }
        var wasOpen = item.classList.contains('is-open');
        closeNavItems(item);
        setNavItem(item, !wasOpen);
        event.preventDefault();
      });

      link.addEventListener('keydown', function (event) {
        if (event.key !== 'ArrowDown' || item.classList.contains('is-open')) { return; }
        setNavItem(item, true);
        var first = item.querySelector('.mega a');
        if (first) { first.focus(); }
        event.preventDefault();
      });
    });

    document.addEventListener('click', function (event) {
      if (!event.target.closest('.nav-item')) { closeNavItems(); }
    });
    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape') { return; }
      var openItem = document.querySelector('.nav-item.is-open');
      closeNavItems();
      if (openItem) {
        var trigger = openItem.querySelector('.nav-link');
        if (trigger) { trigger.focus(); }
      }
    });
    var navToggle = document.getElementById('navToggle');
    if (navToggle) {
      navToggle.addEventListener('change', function () {
        if (!navToggle.checked) { closeNavItems(); }
      });
    }

    /* Filtre de l’équipe par pays */
    var teamFilters = document.querySelectorAll('[data-team-filter]');
    teamFilters.forEach(function (button) {
      button.addEventListener('click', function () {
        var value = button.getAttribute('data-team-filter');
        teamFilters.forEach(function (other) {
          var active = other === button;
          other.classList.toggle('is-active', active);
          other.setAttribute('aria-pressed', String(active));
        });
        document.querySelectorAll('.team-card').forEach(function (card) {
          var countries = (card.getAttribute('data-countries') || '').split('|').filter(Boolean);
          var visible = value === 'all' || countries.indexOf(value) !== -1;
          card.hidden = !visible;
          if (visible) { card.classList.add('is-visible'); }
        });
        document.querySelectorAll('[data-team-group]').forEach(function (group) {
          var cards = group.querySelectorAll('.team-card');
          group.hidden = !Array.prototype.some.call(cards, function (card) { return !card.hidden; });
        });
      });
    });

    /* Formulaires adaptés au profil */
    var formProfiles = document.querySelectorAll('[data-form-profile]');
    formProfiles.forEach(function (button) {
      button.addEventListener('click', function () {
        var form = button.closest('form');
        var index = button.getAttribute('data-form-profile');
        if (!form) { return; }
        formProfiles.forEach(function (other) {
          if (other.closest('form') !== form) { return; }
          var active = other === button;
          other.classList.toggle('is-active', active);
          other.setAttribute('aria-pressed', String(active));
        });
        form.querySelectorAll('[data-form-set]').forEach(function (set) {
          set.hidden = set.getAttribute('data-form-set') !== index;
        });
      });
    });

    /* Ville de candidature : les options dépendent du pays, comme sur le site d’origine. */
    document.querySelectorAll('select[data-depends-on]').forEach(function (select) {
      var form = select.closest('form');
      if (!form) { return; }
      var trigger = form.querySelector('[name="' + select.getAttribute('data-depends-on') + '"]');
      if (!trigger) { return; }
      function syncCityOptions() {
        var country = trigger.value;
        select.querySelectorAll('option[data-country]').forEach(function (option) {
          var match = country !== '' && option.getAttribute('data-country') === country;
          option.hidden = !match;
          option.disabled = !match;
        });
        var current = select.querySelector('option:checked');
        if (current && current.hidden) { select.value = ''; }
      }
      trigger.addEventListener('change', syncCityOptions);
      syncCityOptions();
    });

    /* Dépôt de fichiers : afficher le nom choisi (aperçu, aucun envoi). */
    document.querySelectorAll('[data-file-field] input[type="file"]').forEach(function (input) {
      var zone = input.closest('[data-file-field]');
      var output = zone.querySelector('[data-file-name]');
      if (!output) { return; }
      input.addEventListener('change', function () {
        var name = input.files && input.files.length ? input.files[0].name : '';
        output.textContent = name || 'Aucun fichier sélectionné';
        zone.classList.toggle('has-file', !!name);
      });
    });

    /* Dossiers photos */
    var galleryTriggers = document.querySelectorAll('[data-gallery-open]');
    function closeGalleryPanels() {
      document.querySelectorAll('.gpanel').forEach(function (panel) { panel.hidden = true; });
      galleryTriggers.forEach(function (button) { button.setAttribute('aria-expanded', 'false'); });
    }
    galleryTriggers.forEach(function (button) {
      button.addEventListener('click', function () {
        var panel = document.getElementById(button.getAttribute('aria-controls'));
        var shouldOpen = panel && panel.hidden;
        closeGalleryPanels();
        if (shouldOpen) {
          panel.hidden = false;
          button.setAttribute('aria-expanded', 'true');
        }
      });
    });
    document.querySelectorAll('[data-gallery-close]').forEach(function (button) {
      button.addEventListener('click', function () {
        var trigger = document.querySelector('[data-gallery-open][aria-controls="' + button.closest('.gpanel').id + '"]');
        closeGalleryPanels();
        if (trigger) { trigger.focus(); }
      });
    });

    /* Lightbox partagé */
    var lightbox = document.getElementById('lightbox');
    if (lightbox) {
      var lightboxImage = lightbox.querySelector('img');
      var lightboxCounter = lightbox.querySelector('[data-lightbox-counter]');
      var lightboxCaption = lightbox.querySelector('[data-lightbox-caption]');
      var lightboxClose = lightbox.querySelector('[data-lightbox-close]');
      var activeShots = [];
      var activeIndex = 0;
      var lastShot = null;

      function renderLightbox() {
        var shot = activeShots[activeIndex];
        if (!shot) { return; }
        var thumb = shot.querySelector('img');
        lightboxImage.src = shot.getAttribute('data-lightbox-full');
        lightboxImage.alt = thumb ? thumb.alt : 'Photo de la galerie JNUAF';
        lightboxCounter.textContent = (activeIndex + 1) + ' / ' + activeShots.length;
        lightboxCaption.textContent = shot.getAttribute('data-lightbox-caption') || '';
      }
      function openLightbox(shot) {
        var panel = shot.closest('[data-gallery-panel]');
        activeShots = panel ? Array.prototype.slice.call(panel.querySelectorAll('[data-lightbox]')) : [shot];
        activeIndex = Math.max(0, Number(shot.getAttribute('data-lightbox-index') || activeShots.indexOf(shot)) || 0);
        lastShot = shot;
        renderLightbox();
        lightbox.hidden = false;
        document.body.classList.add('lightbox-open');
        lightboxClose.focus();
      }
      function closeLightbox() {
        if (lightbox.hidden) { return; }
        lightbox.hidden = true;
        document.body.classList.remove('lightbox-open');
        if (lastShot) { lastShot.focus(); }
      }
      function stepLightbox(direction) {
        if (!activeShots.length) { return; }
        activeIndex = (activeIndex + direction + activeShots.length) % activeShots.length;
        renderLightbox();
      }

      document.addEventListener('click', function (event) {
        var shot = event.target.closest('[data-lightbox]');
        if (shot) { openLightbox(shot); }
      });
      lightboxClose.addEventListener('click', closeLightbox);
      lightbox.querySelector('[data-lightbox-prev]').addEventListener('click', function () { stepLightbox(-1); });
      lightbox.querySelector('[data-lightbox-next]').addEventListener('click', function () { stepLightbox(1); });
      lightbox.addEventListener('click', function (event) {
        if (event.target === lightbox || event.target.tagName === 'FIGURE') { closeLightbox(); }
      });
      document.addEventListener('keydown', function (event) {
        if (lightbox.hidden) { return; }
        if (event.key === 'Escape') { closeLightbox(); }
        if (event.key === 'ArrowLeft') { stepLightbox(-1); }
        if (event.key === 'ArrowRight') { stepLightbox(1); }
      });
    }
  })();
</script>

{{-- Fonctionnalités conservées du site complet, sans ajouter de section visuelle. --}}
<link rel="stylesheet" href="{{ asset('css/phenixia.css') }}?v=3">
<link rel="stylesheet" href="{{ asset('css/cookie-banner.css') }}?v=1">
<script src="{{ asset('js/site.js') }}?v=10" defer></script>
<script src="{{ asset('js/phenixia.js') }}?v=5" data-base="{{ url('chatbot') }}" data-chat-url="{{ route('v2.chat') }}" data-home-url="{{ url('/') }}" defer></script>
<script src="{{ asset('js/input-guard.js') }}?v=2" defer></script>
@include('partials.cookie-banner')

<script>
(function () {
  var box = document.querySelector('.flip-counter');
  if (!box) { return; }
  var digits = box.querySelector('.flip-digits');
  var txt = box.querySelector('[data-visits-text]');
  if (!digits || !txt) { return; }
  function render(n, animate) {
    var s = String(n);
    while (s.length < 4) { s = '0' + s; }
    while (digits.children.length < s.length) {
      var e = document.createElement('span');
      e.className = 'flip-d';
      e.textContent = '0';
      digits.insertBefore(e, digits.firstChild);
    }
    s.split('').forEach(function (ch, i) {
      var d = digits.children[i];
      if (d.textContent !== ch) {
        if (animate) {
          d.classList.remove('flip');
          void d.offsetWidth;
          d.classList.add('flip');
          setTimeout(function () { d.textContent = ch; }, 280);
        } else { d.textContent = ch; }
      }
    });
    txt.textContent = Number(n).toLocaleString('fr-FR') + ' visiteurs';
    box.dataset.value = n;
  }
  Array.prototype.forEach.call(digits.children, function (d, i) { setTimeout(function () { d.classList.add('flip'); }, 150 * i); });
  setInterval(function () {
    fetch(box.dataset.url, { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (j && j.visits && Number(j.visits) !== Number(box.dataset.value)) { render(j.visits, true); } })
      .catch(function () {});
  }, 45000);
})();
</script>

</body>
</html>
