<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="robots" content="noindex,nofollow">
  <meta name="description" content="Site officiel JNUAF — Journée du Numérique au Féminin : programmes, inscriptions, équipe, galerie et actualités.">
  <title>@yield('title', 'Proposition de refonte · JNUAF')</title>
  <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}?v=1">
  <link rel="stylesheet" href="{{ asset('css/proposal.css') }}?v=25">
  <link rel="stylesheet" href="{{ asset('css/proposal-pages.css') }}?v=16">
</head>
<body class="proposal" id="top">

@php
  $brand = $proposalBrand ?? str_replace('#', '', config('jnuaf.organisation.name'));
  $menus = [
    [
      'label' => 'La JNUAF',
      'href' => route('proposal.hub-about'),
      'id' => 'menu-jnuaf',
      'items' => [
        ['icon' => '🎯', 'label' => 'À propos', 'desc' => 'Notre mission et nos valeurs', 'href' => route('proposal.about')],
        ['icon' => '👥', 'label' => 'Équipe', 'desc' => 'Les visages du comité', 'href' => route('proposal.team')],
        ['icon' => '📚', 'label' => 'Éditions', 'desc' => 'Notre histoire depuis 2021', 'href' => route('proposal.editions')],
        ['icon' => '📈', 'label' => 'Impact', 'desc' => 'Bientôt', 'href' => route('proposal.impact')],
        ['icon' => '📰', 'label' => 'Presse', 'desc' => 'Bientôt', 'href' => route('proposal.presse')],
        ['icon' => '❓', 'label' => 'FAQ', 'desc' => 'Vos questions fréquentes', 'href' => route('proposal.faq')],
      ],
    ],
    [
      'label' => 'Nos actions',
      'href' => route('proposal.hub-actions'),
      'id' => 'menu-actions',
      'items' => [
        ['icon' => '🎓', 'label' => 'Programmes', 'desc' => 'Toute l’année, pas seulement un jour', 'href' => route('proposal.programs')],
        ['icon' => '🗓️', 'label' => 'Agenda', 'desc' => 'Bientôt', 'href' => route('proposal.agenda')],
        ['icon' => '🎤', 'label' => 'Intervenant(e)s', 'desc' => 'Celles et ceux qui prennent la parole', 'href' => route('proposal.speakers')],
        ['icon' => '📎', 'label' => 'Ressources', 'desc' => 'Bientôt', 'href' => route('proposal.resources')],
        ['icon' => '💬', 'label' => 'Témoignages', 'desc' => 'Bientôt', 'href' => route('proposal.testimonials')],
      ],
    ],
    [
      'label' => 'Rejoindre',
      'href' => route('proposal.hub-join'),
      'id' => 'menu-join',
      'items' => [
        ['icon' => '🙌', 'label' => 'Comité d’organisation', 'desc' => 'Organiser la JNUAF avec nous', 'href' => route('proposal.committee')],
        ['icon' => '🧭', 'label' => 'Ma route JNUAF', 'desc' => 'Bientôt', 'href' => route('proposal.route')],
        ['icon' => '🌱', 'label' => 'Mentorat', 'desc' => 'Bientôt', 'href' => route('proposal.mentorship')],
        ['icon' => '💼', 'label' => 'Boîte à CV VIP', 'desc' => 'Stages, alternances, emplois', 'href' => route('proposal.cv')],
        ['icon' => '🏫', 'label' => 'Organiser sur mon campus', 'desc' => 'Le kit pour accueillir la JNUAF', 'href' => route('proposal.campus')],
      ],
    ],
    [
      'label' => 'Partenaires',
      'href' => route('proposal.partners'),
      'id' => 'menu-partners',
      'items' => [
        ['icon' => '🤝', 'label' => 'Nos partenaires', 'desc' => 'Ils nous soutiennent', 'href' => route('proposal.partners')],
        ['icon' => '💼', 'label' => 'Devenir partenaire', 'desc' => 'Soutenir, recruter, être visible', 'href' => route('proposal.partners') . '#formulaire'],
      ],
    ],
  ];
@endphp

<div class="topbar">
  <div class="wrap">
    <span><strong>{{ $brand }}</strong> · Journée du Numérique au Féminin</span>
    <a href="{{ route('proposal.committee') }}">Candidatures au comité d’organisation ouvertes · rejoignez le mouvement</a>
  </div>
</div>

<header class="site-header">
  <div class="wrap header-wrap">
    <input class="nav-toggle-input" type="checkbox" id="navToggle" aria-label="Ouvrir le menu de navigation">
    <label class="nav-toggle" for="navToggle" aria-label="Ouvrir le menu de navigation"><i aria-hidden="true"></i>Menu</label>

    <a class="brand" href="{{ route('proposal') }}" aria-label="JNUAF — accueil de la proposition">
      <img src="{{ asset('images/logo.jpg') }}" alt="JNUAF" width="48" height="48">
      <span class="brand__text"><b>JNUAF</b><small>Numérique au féminin</small></span>
    </a>

    <nav class="main-nav" aria-label="Navigation principale">
      <a class="nav-link" href="{{ route('proposal') }}">Accueil</a>

      @foreach ($menus as $menu)
        <div class="nav-item{{ $loop->index >= 2 ? ' nav-item--end' : '' }}{{ count($menu['items']) <= 2 ? ' nav-item--compact' : '' }}" id="item-{{ $menu['id'] }}">
          <a class="nav-link" href="{{ $menu['href'] }}" aria-haspopup="true" aria-expanded="false" aria-controls="{{ $menu['id'] }}">{{ $menu['label'] }}</a>
          <div class="mega" id="{{ $menu['id'] }}">
            <div class="mega__inner">
              <a class="mega__title" href="{{ $menu['href'] }}">{{ $menu['label'] }}</a>
              @foreach ($menu['items'] as $item)
                <a href="{{ $item['href'] }}">
                  <span class="mega__icon" aria-hidden="true">{{ $item['icon'] }}</span>
                  <span class="mega__text"><b>{{ $item['label'] }}</b><small>{{ $item['desc'] }}</small></span>
                </a>
              @endforeach
            </div>
          </div>
        </div>
      @endforeach

      <a class="nav-link" href="{{ route('proposal.news') }}">Actualités</a>
    </nav>

    <div class="header-actions">
      <a class="account-link" href="{{ route('proposal.account') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="8" r="3.4"/><path d="M4.5 20c.6-3.6 3.6-6 7.5-6s6.9 2.4 7.5 6"/></svg>
        <span>Mon espace</span>
      </a>
      <a class="btn btn-primary" href="{{ route('proposal.register') }}">S’inscrire <span class="arrow" aria-hidden="true">→</span></a>
    </div>
  </div>
</header>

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
          <a href="https://www.facebook.com/jnuaforg" target="_blank" rel="noopener noreferrer" data-tip="Facebook : actualités, photos et annonces de la JNUAF" title="Facebook : actualités, photos et annonces de la JNUAF" aria-label="Facebook (s’ouvre dans un nouvel onglet)">@include('proposal.partials.social-icon', ['name' => 'facebook'])<span class="visually-hidden">Facebook</span></a>
          <a href="https://www.instagram.com/jnuaf/" target="_blank" rel="noopener noreferrer" data-tip="Instagram : coulisses, visuels et stories des événements" title="Instagram : coulisses, visuels et stories des événements" aria-label="Instagram (s’ouvre dans un nouvel onglet)">@include('proposal.partials.social-icon', ['name' => 'instagram'])<span class="visually-hidden">Instagram</span></a>
          <a href="https://www.linkedin.com/company/jnuaforg/" target="_blank" rel="noopener noreferrer" data-tip="LinkedIn : partenariats, intervenant(e)s et opportunités professionnelles" title="LinkedIn : partenariats, intervenant(e)s et opportunités professionnelles" aria-label="LinkedIn (s’ouvre dans un nouvel onglet)">@include('proposal.partials.social-icon', ['name' => 'linkedin'])<span class="visually-hidden">LinkedIn</span></a>
          <a href="https://whatsapp.com/channel/0029VbBT1GUGehETr62UCc0w" target="_blank" rel="noopener noreferrer" data-tip="Chaîne WhatsApp : recevoir les annonces officielles" title="Chaîne WhatsApp : recevoir les annonces officielles" aria-label="Chaîne WhatsApp (s’ouvre dans un nouvel onglet)">@include('proposal.partials.social-icon', ['name' => 'whatsapp'])<span class="visually-hidden">Chaîne WhatsApp</span></a>
          <a href="https://chat.whatsapp.com/K522h400XTdG4SU96FxKXb?s=cl&amp;p=i&amp;mlu=4&amp;ilr=4" target="_blank" rel="noopener noreferrer" data-tip="Communauté WhatsApp : échanger avec les membres et participantes" title="Communauté WhatsApp : échanger avec les membres et participantes" aria-label="Communauté WhatsApp (s’ouvre dans un nouvel onglet)">@include('proposal.partials.social-icon', ['name' => 'whatsapp-community'])<span class="visually-hidden">Communauté WhatsApp</span></a>
        </div>
      </div>

      <div class="footer-col">
        <h4>Découvrir</h4>
        <a href="{{ route('proposal.about') }}">Qui sommes-nous</a>
        <a href="{{ route('proposal.team') }}">Équipe</a>
        <a href="{{ route('proposal.news') }}">Actualités</a>
      </div>

      <div class="footer-col">
        <h4>Participer</h4>
        <a href="{{ route('proposal.register') }}">S’inscrire</a>
        <a href="{{ route('proposal.committee') }}">Rejoindre le comité</a>
        <a href="{{ route('proposal.partners') }}">Devenir partenaire</a>
        <a href="{{ route('proposal.faq') }}">FAQ</a>
      </div>

      <div class="footer-col">
        <h4>Nous contacter</h4>
        <a class="footer-contact" href="https://wa.me/2250777200873?text=Bonjour%20JNUAF%2C%20" target="_blank" rel="noopener noreferrer">@include('proposal.partials.social-icon', ['name' => 'whatsapp-contact'])<span>Zone Afrique WhatsApp</span></a>
        <a class="footer-contact" href="https://wa.me/33746389823?text=Bonjour%20JNUAF%2C%20" target="_blank" rel="noopener noreferrer">@include('proposal.partials.social-icon', ['name' => 'whatsapp-contact'])<span>Zone Europe WhatsApp</span></a>
        <a class="footer-contact" href="mailto:contact@jnuaf.org?subject=Contact%20via%20le%20site%20JNUAF">@include('proposal.partials.social-icon', ['name' => 'mail'])<span>Nous écrire</span></a>
      </div>
    </div>

    @php try { $visits = $visits ?? (int) \Illuminate\Support\Facades\DB::table('site_visits')->sum('views'); } catch (\Throwable $e) { $visits = $visits ?? 0; } @endphp
    <div class="footer-bottom">
      <span>© 2026 Association JNUAF · Journée du Numérique au Féminin · <a href="{{ route('proposal.legal') }}">Mentions légales</a> · <a href="{{ route('proposal.legal') }}#confidentialite">Confidentialité</a> · <a href="{{ route('proposal.cookies') }}">Cookies</a></span>
      <div class="visit-counter" data-url="{{ route('visites.json') }}" data-value="{{ $visits }}" aria-label="Nombre de visiteurs">
        <span class="visit-counter__label">Visiteurs</span>
        <span class="visit-counter__digits" aria-hidden="true">{{ number_format($visits, 0, ',', ' ') }}</span>
        <span class="visually-hidden" data-visits-text>{{ number_format($visits, 0, ',', ' ') }} visiteurs</span>
      </div>
      <span>Abidjan · Bouaké · Paris · Dijon · Angers</span>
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

    var visitBox = document.querySelector('.visit-counter');
    if (visitBox) {
      var visitDigits = visitBox.querySelector('.visit-counter__digits');
      var visitTxt = visitBox.querySelector('[data-visits-text]');
      fetch(visitBox.dataset.url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) {
          if (!j || typeof j.visits === 'undefined') return;
          var formatted = Number(j.visits).toLocaleString('fr-FR');
          if (visitDigits) visitDigits.textContent = formatted;
          if (visitTxt) visitTxt.textContent = formatted + ' visiteurs';
          visitBox.dataset.value = j.visits;
        })
        .catch(function () {});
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
    document.querySelectorAll('[data-gallery-panel]').forEach(function (panel) {
      var shots = panel.querySelectorAll('[data-lightbox]');
      var progress = panel.querySelector('[data-gallery-progress]');
      if (!progress || !shots.length) { return; }
      shots.forEach(function (shot, index) {
        shot.addEventListener('focus', function () {
          progress.textContent = (index + 1) + ' / ' + shots.length;
        });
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
        var panel = shot.closest('[data-gallery-panel]');
        var progress = panel ? panel.querySelector('[data-gallery-progress]') : null;
        if (progress) { progress.textContent = (activeIndex + 1) + ' / ' + activeShots.length; }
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

</body>
</html>
