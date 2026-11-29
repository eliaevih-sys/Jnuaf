<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="robots" content="noindex,nofollow">
  <meta name="description" content="Proposition de refonte éditoriale du site officiel JNUAF — Édition {{ config('jnuaf.edition') }}.">
  <title>Proposition de refonte · JNUAF {{ config('jnuaf.edition') }}</title>
  <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}?v=1">
  <link rel="stylesheet" href="{{ asset('css/proposal.css') }}?v=6">
</head>
<body class="proposal" id="top">

@php
  $edition = config('jnuaf.edition');
  $org = config('jnuaf.organisation.name');
  $official = 'https://jnuaf.org/me/public';
  try { $visits = (int) \Illuminate\Support\Facades\DB::table('site_visits')->sum('views'); } catch (\Throwable $e) { $visits = 0; }

  $menus = [
    [
      'label' => 'La JNUAF',
      'items' => [
        ['icon' => '◉', 'label' => 'À propos', 'desc' => 'Notre mission et nos valeurs', 'href' => route('v2.about')],
        ['icon' => '◍', 'label' => 'Équipe', 'desc' => 'Les visages du comité', 'href' => route('v2.team')],
        ['icon' => '◇', 'label' => 'Éditions', 'desc' => 'Notre histoire depuis 2021', 'href' => route('v2.editions')],
        ['icon' => '◐', 'label' => 'Impact', 'desc' => 'Bientôt', 'soon' => true],
        ['icon' => '▤', 'label' => 'Presse', 'desc' => 'Bientôt', 'soon' => true],
        ['icon' => '◇', 'label' => 'FAQ', 'desc' => 'Vos questions fréquentes', 'href' => route('v2.faq')],
      ],
    ],
    [
      'label' => 'Nos actions',
      'items' => [
        ['icon' => '↗', 'label' => 'Programmes', 'desc' => 'Toute l’année, pas seulement un jour', 'href' => route('v2.programmes')],
        ['icon' => '◷', 'label' => 'Agenda', 'desc' => 'Bientôt', 'soon' => true],
        ['icon' => '✦', 'label' => 'Intervenant(e)s', 'desc' => 'Celles et ceux qui prennent la parole', 'href' => route('v2.speakers')],
        ['icon' => '▤', 'label' => 'Ressources', 'desc' => 'Bientôt', 'soon' => true],
        ['icon' => '❝', 'label' => 'Témoignages', 'desc' => 'Bientôt', 'soon' => true],
      ],
    ],
    [
      'label' => 'Rejoindre',
      'items' => [
        ['icon' => '✦', 'label' => 'Comité d’organisation', 'desc' => 'Organiser la JNUAF avec nous', 'href' => route('v2.committee')],
        ['icon' => '◇', 'label' => 'Ma route JNUAF', 'desc' => 'Bientôt', 'soon' => true],
        ['icon' => '◍', 'label' => 'Mentorat', 'desc' => 'Bientôt', 'soon' => true],
        ['icon' => '↗', 'label' => 'Boîte à CV VIP', 'desc' => 'Stages, alternances, emplois', 'href' => $official . '/boite-a-cv', 'external' => true],
        ['icon' => '⌂', 'label' => 'Organiser sur mon campus', 'desc' => 'Le kit pour accueillir la JNUAF', 'href' => $official . '/organiser-sur-mon-campus', 'external' => true],
      ],
    ],
    [
      'label' => 'Partenaires',
      'items' => [
        ['icon' => '✦', 'label' => 'Nos partenaires', 'desc' => 'Ils nous soutiennent', 'href' => route('v2.partners')],
        ['icon' => '↗', 'label' => 'Devenir partenaire', 'desc' => 'Soutenir, recruter, être visible', 'href' => route('v2.partners')],
      ],
    ],
  ];

  $entries = [
    ['icon' => '↗', 'title' => 'Participer', 'text' => 'Inscription gratuite à la prochaine JNUAF, badge par e-mail.', 'link' => 'Je m’inscris', 'href' => route('v2.register')],
    ['icon' => '✦', 'title' => 'Rejoindre l’équipe', 'text' => 'Bénévole, mentor ou membre du comité dans votre ville.', 'link' => 'Je candidate', 'href' => route('v2.committee')],
    ['icon' => '◎', 'title' => 'Devenir partenaire', 'text' => 'Marque employeur, recrutement de talents, visibilité.', 'link' => 'Je collabore', 'href' => route('v2.partners')],
    ['icon' => '◇', 'title' => 'Découvrir nos programmes', 'text' => 'Tournée du Numérique, mentorat, Boîte à CV VIP…', 'link' => 'Je découvre', 'href' => route('v2.programmes')],
  ];

  $steps = [
    ['Inscription', "Un formulaire unique qui s'adapte à votre profil et à votre territoire."],
    ['Confirmation', "Un email de confirmation arrive dès l'envoi du formulaire, avec votre lien personnel."],
    ['Badge', "Votre badge PDF et son QR code personnel sont joints à l'email, et renvoyés avec un rappel avant l'événement."],
    ['Jour J', 'Présentez votre QR code à l’entrée : un scan suffit.'],
  ];

  $values = [
    ['S’engager', 'pour une cause utile et inspirante.'],
    ['Développer', 'vos compétences et votre réseau.'],
    ['Collaborer', 'avec une équipe dynamique et passionnée.'],
    ['Faire la différence', 'pour promouvoir le numérique au féminin.'],
  ];

  $territories = [
    ['ABJ', 'Abidjan', "Côte d'Ivoire"],
    ['BYK', 'Bouaké', "Côte d'Ivoire"],
    ['PAR', 'Paris', 'France'],
    ['DIJ', 'Dijon', 'France'],
    ['ANG', 'Angers', 'France'],
  ];

  $editions = [
    ['JNUAF Paris 1', 'Édition 2027', '17 photos', 'edition-2027.jpeg'],
    ['JNUAF CI 3', 'Édition 2023', '30 photos', 'edition-2023.jpeg'],
    ['JNUAF CI 2', 'Édition 2022', '55 photos', 'edition-2022.jpeg'],
    ['JNUAF CI 1', 'Édition 2021', '3 photos', 'edition-2021.jpeg'],
  ];

  try {
    $logos = \App\Models\SponsorLogo::active()->get();
  } catch (\Throwable $e) {
    $logos = collect();
  }
  $marqueeDuration = max(24, $logos->count() * 6);
@endphp

<div class="topbar">
  <div class="wrap">
    <span><strong>{{ $org }}</strong> · Édition {{ $edition }}</span>
    <a href="{{ route('v2.committee') }}">Candidatures au comité d’organisation ouvertes · plan d’action 2026-2027</a>
  </div>
</div>

<header class="site-header">
  <div class="wrap header-wrap">
    <input class="nav-toggle-input" type="checkbox" id="navToggle" aria-label="Ouvrir le menu de navigation">
    <label class="nav-toggle" for="navToggle"><i aria-hidden="true"></i>Menu</label>

    <a class="brand" href="#top" aria-label="JNUAF — retour en haut">
      <img src="{{ asset('images/logo.jpg') }}" alt="JNUAF" width="48" height="48">
      <span class="brand__text"><b>JNUAF</b><small>Numérique au féminin</small></span>
    </a>

    <nav class="main-nav" aria-label="Navigation principale">
      <a class="nav-link" href="#top">Accueil</a>

      @foreach ($menus as $menu)
        <details class="nav-item">
          <summary class="nav-link">{{ $menu['label'] }} <span class="nav-chevron" aria-hidden="true"></span></summary>
          <div class="mega">
            @foreach ($menu['items'] as $item)
              @if (!empty($item['soon']))
                <span class="soon" aria-disabled="true">
                  <span class="mega__icon" aria-hidden="true">{{ $item['icon'] }}</span>
                  <span class="mega__text"><b>{{ $item['label'] }}</b><small>{{ $item['desc'] }}</small></span>
                </span>
              @else
                <a href="{{ $item['href'] }}" @if (!empty($item['external'])) target="_blank" rel="noopener noreferrer" @endif>
                  <span class="mega__icon" aria-hidden="true">{{ $item['icon'] }}</span>
                  <span class="mega__text"><b>{{ $item['label'] }}</b><small>{{ $item['desc'] }}</small></span>
                </a>
              @endif
            @endforeach
          </div>
        </details>
      @endforeach

      <a class="nav-link" href="{{ route('blog.index') }}">Actualités</a>
    </nav>

    <div class="header-actions">
      <a class="account-link" href="{{ route('account.show') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="8" r="3.4"/><path d="M4.5 20c.6-3.6 3.6-6 7.5-6s6.9 2.4 7.5 6"/></svg>
        <span>Mon espace</span>
      </a>
      <a class="btn btn-primary" href="{{ route('v2.register') }}">S’inscrire <span class="arrow" aria-hidden="true">→</span></a>
    </div>
  </div>
</header>

<main>
  <section class="hero" aria-labelledby="hero-title">
    <div class="hero__ghost" aria-hidden="true">JNUAF</div>

    <div class="wrap hero__grid">
      <div class="hero__copy">
        <p class="hero__kicker"><span aria-hidden="true">›››</span> {{ $org }} présente</p>

        <h1 id="hero-title"><span>JNUAF</span><em>{{ $edition }}</em></h1>

        <p class="hero__sub">Journée du Numérique au Féminin</p>

        <p class="hero__claim">Votre énergie, notre mission,<br>ensemble, <em>faisons la différence&nbsp;!</em></p>

        <p class="hero__lede">{{ $org }} agit toute l’année pour la place des femmes dans le numérique. Son grand temps fort, la JNUAF {{ $edition }} : mentors, interventions, ateliers et réseau, sur 5 territoires d’Afrique et d’Europe.</p>

        <div class="hero__actions">
          <a class="btn btn-primary" href="{{ route('v2.register') }}">Je m’inscris <span class="arrow" aria-hidden="true">→</span></a>
          <a class="btn btn-ghost" href="{{ route('v2.committee') }}">Rejoindre le comité</a>
          <a class="btn btn-ghost" href="{{ route('v2.partners') }}">Devenir partenaire</a>
        </div>

        <p class="hero__status"><i aria-hidden="true"></i>Candidatures ouvertes · plan d’action 2026-2027</p>
      </div>

      <div class="hero__visual" data-reveal style="--d: 120ms">
        <div class="hero__frame">
          <img src="{{ asset('images/proposal/hero-official.jpeg') }}" alt="Participantes de la JNUAF réunies autour d’un moment de partage" width="1280" height="853">
        </div>
        <div class="hero__badge">
          <b>NB</b>
          <small>Candidature féminine vivement recherchée&nbsp;!</small>
          <small>Ensemble, construisons un événement mémorable&nbsp;! ♡</small>
        </div>
        <div class="hero__vertical" aria-hidden="true">Édition {{ $edition }} · Abidjan → Paris</div>
      </div>
    </div>

    <div class="hero__scroll" aria-hidden="true"><i></i> Défiler</div>
  </section>

  <section class="section" id="commencer" aria-labelledby="commencer-title">
    <div class="wrap">
      <div class="sec-head" data-reveal>
        <p class="eyebrow">Par où commencer&nbsp;?</p>
        <div>
          <h2 id="commencer-title">Choisissez <em>votre porte d’entrée</em></h2>
          <p class="lede">Quatre façons de participer, de s’engager, de soutenir et de découvrir la JNUAF.</p>
        </div>
      </div>

      <div class="entry-grid">
        @foreach ($entries as $i => $entry)
          <a class="entry" href="{{ $entry['href'] }}" data-reveal style="--d: {{ $i * 70 }}ms">
            <span class="entry__icon" aria-hidden="true">{{ $entry['icon'] }}</span>
            <h3>{{ $entry['title'] }}</h3>
            <p>{{ $entry['text'] }}</p>
            <span class="entry__link">{{ $entry['link'] }} <span aria-hidden="true">→</span></span>
          </a>
        @endforeach
      </div>
    </div>
  </section>

  <section class="section section--soft" id="parcours" aria-labelledby="parcours-title">
    <div class="wrap">
      <div class="sec-head" data-reveal>
        <p class="eyebrow">Votre parcours</p>
        <div>
          <h2 id="parcours-title">De l'inscription <em>à l'entrée</em></h2>
          <p class="lede">Un parcours clair, en quatre temps, du formulaire jusqu’au scan de votre badge.</p>
        </div>
      </div>

      <ol class="steps">
        @foreach ($steps as $i => $step)
          <li class="step" data-reveal style="--d: {{ $i * 80 }}ms">
            <span class="step__num">{{ $i + 1 }}</span>
            <h3>{{ $step[0] }}</h3>
            <p>{{ $step[1] }}</p>
          </li>
        @endforeach
      </ol>
    </div>
  </section>

  <section class="section" id="evenement" aria-labelledby="evenement-title">
    <div class="wrap">
      <div class="day-grid">
        <div class="day-visual" data-reveal>
          <div class="day-visual__frame">
            <img src="{{ asset('images/proposal/temps-fort-official.jpeg') }}" alt="Intervenantes et participantes échangeant pendant la journée au féminin" width="960" height="640" loading="lazy">
          </div>
          <div class="day-visual__note"><b>01</b>Une communauté, des territoires, une même ambition.</div>
        </div>

        <div class="day-copy" data-reveal style="--d: 90ms">
          <p class="eyebrow">JNUAF {{ $edition }} · le grand temps fort</p>
          <h2 id="evenement-title">La journée <em>au féminin</em></h2>
          <p>Chaque année, la Journée du Numérique au Féminin réunit étudiantes, professionnelles, mentors et intervenant(e)s autour d'une même ambition : donner aux femmes toute leur place dans le numérique.</p>
          <p>L'édition {{ $edition }} est organisée par {{ $org }} : le Bureau de Pilotage coordonne, les Points focaux l'organisent sur chacun des territoires.</p>

          <div class="figures" data-reveal style="--d: 140ms">
            <div class="figure"><b>5</b><span>territoires</span></div>
            <div class="figure"><b>4</b><span>profils d’inscription</span></div>
            <div class="figure"><b>1</b><span>badge QR par personne</span></div>
          </div>
        </div>
      </div>

      <div class="values">
        @foreach ($values as $i => $value)
          <div class="value" data-reveal style="--d: {{ $i * 70 }}ms">
            <small>0{{ $i + 1 }}</small>
            <h3>{{ $value[0] }}</h3>
            <p>{{ $value[1] }}</p>
          </div>
        @endforeach
      </div>
    </div>
  </section>

  <section class="section section--dark terr" id="territoires" aria-labelledby="territoires-title">
    <div class="wrap">
      <div class="sec-head" data-reveal>
        <p class="eyebrow">Notre déploiement territorial</p>
        <div>
          <h2 id="territoires-title">Inscrivez-vous <em>près de chez vous</em></h2>
          <p class="lede">En France, en Côte d'Ivoire, au Sénégal et au Maroc, un Point focal coordonne localement la mobilisation, les partenariats et les bénévoles. Chaque inscription est rattachée à un territoire : votre coordination locale vous accompagne avant et pendant l'événement.</p>
        </div>
      </div>

      <div class="terr-grid">
        @foreach ($territories as $i => $t)
          <article class="terr-card" data-reveal style="--d: {{ $i * 60 }}ms">
            <b>{{ $t[0] }}</b>
            <div><strong>{{ $t[1] }}</strong><small>{{ $t[2] }}</small></div>
          </article>
        @endforeach
      </div>
    </div>
  </section>

  <section class="section" id="galerie" aria-labelledby="galerie-title">
    <div class="wrap">
      <div class="sec-head" data-reveal>
        <p class="eyebrow">Galerie</p>
        <div>
          <h2 id="galerie-title">Retour sur <em>nos éditions</em></h2>
          <p class="lede">Ouvrez un dossier, puis touchez une photo pour l’agrandir.</p>
        </div>
      </div>

      <div class="gallery-grid">
        @foreach ($editions as $i => $g)
          <a class="gal-card" href="{{ route('v2.editions') }}" data-reveal style="--d: {{ $i * 70 }}ms" aria-label="{{ $g[0] }} — {{ $g[1] }} — {{ $g[2] }}">
            <img src="{{ asset('images/proposal/' . $g[3]) }}" alt="{{ $g[0] }} — {{ $g[1] }}" width="1280" height="853" loading="lazy">
            <span class="gal-card__count">{{ $g[2] }}</span>
            <span class="gal-card__meta"><b>{{ $g[0] }}</b><small>{{ $g[1] }} · {{ $g[2] }}</small></span>
          </a>
        @endforeach
      </div>

      <p class="gallery-note" data-reveal><a class="text-link" href="{{ route('v2.editions') }}"><span aria-hidden="true">←</span> Tous les dossiers</a></p>
    </div>
  </section>

  <section class="section support" id="soutenir" aria-labelledby="soutenir-title">
    <div class="wrap">
      <div class="support-grid">
        <div data-reveal>
          <p class="eyebrow">Partenaires &amp; sponsors</p>
          <h2 id="soutenir-title">Soutenez l’édition <em>{{ $edition }}</em></h2>
          <p class="support-copy">Depuis 2021, la JNUAF inspire, forme et connecte les femmes du numérique, d’Abidjan à Paris. Devenez partenaire de l’édition {{ $edition }} et de la Tournée du Numérique&nbsp;:</p>

          <div class="benefits">
            <div class="benefit"><span class="benefit__n">01</span><div><b>Recrutez</b><span>des talents féminins grâce à la Boîte à CV VIP</span></div></div>
            <div class="benefit"><span class="benefit__n">02</span><div><b>Valorisez</b><span>votre engagement RSE et vos role models</span></div></div>
            <div class="benefit"><span class="benefit__n">03</span><div><b>Gagnez en visibilité</b><span>en Afrique et en Europe</span></div></div>
          </div>

          <div class="hero__actions"><a class="btn btn-dark" href="{{ route('v2.partners') }}">Devenir partenaire <span class="arrow" aria-hidden="true">→</span></a></div>
        </div>

        <div class="support-stats" data-reveal style="--d: 90ms">
          <div class="stat"><b>4</b><span>éditions depuis 2021<br>Abidjan · Paris-Vélizy</span></div>
          <div class="stat"><b>650+</b><span>participants<br>Abidjan</span></div>
          <div class="stat"><b>100+</b><span>participantes<br>Paris-Vélizy 2026</span></div>
          <div class="stat"><b>18</b><span>intervenants<br>Capgemini · Airbus Protect · NXP</span></div>
        </div>
      </div>

      <div class="partners" data-reveal>
        <p class="eyebrow">Ils nous soutiennent</p>
        @if ($logos->isNotEmpty())
          <div class="marquee" aria-label="Ils nous soutiennent">
            <div class="marquee__track" style="--marquee-duration: {{ $marqueeDuration }}s">
              @foreach ([false, true] as $duplicate)
                @foreach ($logos as $logo)
                  @if ($logo->url)
                    <a href="{{ $logo->url }}" target="_blank" rel="noopener noreferrer" title="{{ $logo->name }}" @if ($duplicate) aria-hidden="true" tabindex="-1" @endif>
                      <img src="{{ route('sponsors.logo', $logo) }}?v={{ optional($logo->updated_at)->timestamp }}" alt="{{ $duplicate ? '' : $logo->name }}" height="44" loading="eager" decoding="async">
                    </a>
                  @else
                    <img src="{{ route('sponsors.logo', $logo) }}?v={{ optional($logo->updated_at)->timestamp }}" alt="{{ $duplicate ? '' : $logo->name }}" height="44" loading="eager" decoding="async" @if ($duplicate) aria-hidden="true" @endif>
                  @endif
                @endforeach
              @endforeach
            </div>
          </div>
        @else
          <p class="partners-empty">Logos partenaires à venir.</p>
        @endif
      </div>
    </div>
  </section>

  <section class="section newsletter" id="newsletter" aria-labelledby="newsletter-title">
    <div class="wrap newsletter__grid">
      <div data-reveal>
        <p class="eyebrow">Rester connectée</p>
        <h2 id="newsletter-title">Newsletter <em>JNUAF</em></h2>
        <p>Éditions, événements et opportunités, directement dans votre boîte mail.</p>
      </div>

      <form class="newsletter-form" action="#newsletter" method="get" data-reveal style="--d: 90ms">
        <div class="form-row">
          <input type="email" name="email" placeholder="Votre adresse e-mail" aria-label="Votre adresse e-mail" required>
          <button class="btn btn-light" type="submit">S’inscrire <span class="arrow" aria-hidden="true">→</span></button>
        </div>
        <label class="check"><input type="checkbox" name="consent" required> J’accepte de la recevoir</label>
      </form>
    </div>
  </section>

  <section class="final-cta" aria-labelledby="final-title">
    <div class="wrap" data-reveal>
      <h2 id="final-title">JNUAF {{ $edition }}<br><em>Les inscriptions sont ouvertes&nbsp;!</em></h2>
      <p>Conférences, ateliers, mentorat et réseau : réservez votre place, c’est gratuit et rapide.</p>
      <a class="btn btn-light" href="{{ route('v2.register') }}">Je m’inscris <span class="arrow" aria-hidden="true">→</span></a>
    </div>
  </section>
</main>

<footer class="site-footer">
  <div class="wrap">
    <div class="footer-grid">
      <div class="footer-brand">
        <h3>{{ $org }}</h3>
        <p>La Journée du Numérique au Féminin rassemble, forme et met en lumière les femmes du numérique, de l’Afrique à l’Europe.</p>
        <div class="socials">
          <a href="https://www.facebook.com/jnuaforg" target="_blank" rel="noopener noreferrer">Facebook</a>
          <a href="https://www.instagram.com/jnuaf/" target="_blank" rel="noopener noreferrer">Instagram</a>
          <a href="https://www.linkedin.com/company/jnuaforg/" target="_blank" rel="noopener noreferrer">LinkedIn</a>
          <a href="https://whatsapp.com/channel/0029VbBT1GUGehETr62UCc0w" target="_blank" rel="noopener noreferrer">Chaîne WhatsApp</a>
          <a href="https://chat.whatsapp.com/K522h400XTdG4SU96FxKXb?s=cl&amp;p=i&amp;mlu=4&amp;ilr=4" target="_blank" rel="noopener noreferrer">Communauté WhatsApp</a>
        </div>
      </div>

      <div class="footer-col">
        <h4>Découvrir</h4>
        <a href="{{ route('v2.about') }}">Qui sommes-nous</a>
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
        <a href="https://wa.me/2250777200873?text=Bonjour%20JNUAF%2C%20" target="_blank" rel="noopener noreferrer">Zone Afrique WhatsApp</a>
        <a href="https://wa.me/33746389823?text=Bonjour%20JNUAF%2C%20" target="_blank" rel="noopener noreferrer">Zone Europe WhatsApp</a>
        <a href="mailto:contact@jnuaf.org?subject=Contact%20via%20le%20site%20JNUAF">Nous écrire</a>
      </div>
    </div>

    <div class="footer-bottom">
      <span>© 2026 Association JNUAF · Journée du Numérique au Féminin · <a href="{{ $official }}/legal">Mentions légales</a> · <a href="{{ $official }}/legal#confidentialite">Confidentialité</a> · <a href="{{ $official }}/cookies">Cookies</a></span>
      <div class="visit-counter" data-url="{{ route('visites.json') }}" data-value="{{ $visits }}" aria-label="Nombre de visiteurs">
        <span class="visit-counter__label">Visiteurs</span>
        <span class="visit-counter__digits" aria-hidden="true">{{ number_format($visits, 0, ',', ' ') }}</span>
        <span class="visually-hidden" data-visits-text>{{ number_format($visits, 0, ',', ' ') }} visiteurs</span>
      </div>
      <span>Édition {{ $edition }} · Abidjan · Bouaké · Paris · Dijon · Angers</span>
    </div>
  </div>
</footer>

<script>
  (function () {
    var items = document.querySelectorAll('[data-reveal]');
    if (!('IntersectionObserver' in window)) {
      items.forEach(function (el) { el.classList.add('is-visible'); });
      return;
    }
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
    items.forEach(function (el) { observer.observe(el); });
  })();

  (function () {
    var box = document.querySelector('.visit-counter');
    if (!box) return;
    var digits = box.querySelector('.visit-counter__digits');
    var txt = box.querySelector('[data-visits-text]');
    function render(n) {
      var formatted = Number(n).toLocaleString('fr-FR');
      if (digits) digits.textContent = formatted;
      if (txt) txt.textContent = formatted + ' visiteurs';
      box.dataset.value = n;
    }
    fetch(box.dataset.url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (j) { if (j && typeof j.visits !== 'undefined') render(j.visits); })
      .catch(function () {});
  })();
</script>

</body>
</html>
