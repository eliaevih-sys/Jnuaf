@extends('proposal.layout')

@section('title', 'Accueil · Proposition JNUAF')

@section('content')
@php
  $brand = $proposalBrand ?? str_replace('#', '', config('jnuaf.organisation.name'));

  $entries = [
    ['icon' => '🎟️', 'title' => 'Participer', 'text' => 'Inscription gratuite à la prochaine JNUAF, badge par e-mail.', 'link' => 'Je m’inscris', 'href' => route('proposal.register')],
    ['icon' => '🙌', 'title' => 'Rejoindre l’équipe', 'text' => 'Bénévole, mentor ou membre du comité dans votre ville.', 'link' => 'Je candidate', 'href' => route('proposal.committee')],
    ['icon' => '🤝', 'title' => 'Devenir partenaire', 'text' => 'Marque employeur, recrutement de talents, visibilité.', 'link' => 'Je collabore', 'href' => route('proposal.partners')],
    ['icon' => '🎓', 'title' => 'Découvrir nos programmes', 'text' => 'Tournée du Numérique, mentorat, Boîte à CV VIP…', 'link' => 'Je découvre', 'href' => route('proposal.programs')],
  ];

  $steps = [
    ['Inscription', "Un formulaire unique qui s'adapte à votre profil et à votre territoire.", '📝'],
    ['Confirmation', "Un email de confirmation arrive dès l'envoi du formulaire, avec votre lien personnel.", '✉️'],
    ['Badge', "Votre badge PDF et son QR code personnel sont joints à l'email, et renvoyés avec un rappel avant l'événement.", '🎟️'],
    ['Jour J', 'Présentez votre QR code à l’entrée : un scan suffit.', '📱'],
  ];

  $values = [
    ['💪', 'S’engager', 'pour une cause utile et inspirante.'],
    ['📚', 'Développer', 'vos compétences et votre réseau.'],
    ['🤝', 'Collaborer', 'avec une équipe dynamique et passionnée.'],
    ['✨', 'Faire la différence', 'pour promouvoir le numérique au féminin.'],
  ];

  $territories = [
    ['ABJ', 'Abidjan', "Côte d'Ivoire"],
    ['BKÉ', 'Bouaké', "Côte d'Ivoire"],
    ['PAR', 'Paris', 'France'],
    ['DIJ', 'Dijon', 'France'],
    ['ANG', 'Angers', 'France'],
  ];

  $logos = collect($proposalPartnerLogos ?? []);
  $marqueeDuration = max(24, $logos->count() * 6);
@endphp

<main>
  <section class="hero" aria-labelledby="hero-title">
    <div class="hero__ghost" aria-hidden="true">JNUAF</div>

    <div class="wrap hero__grid">
      <div class="hero__copy">
        <p class="hero__kicker"><span aria-hidden="true">›››</span> {{ $brand }} présente</p>

        <h1 id="hero-title"><span>JNUAF</span><em>Ensemble</em></h1>

        <p class="hero__sub">Journée du Numérique au Féminin</p>

        <p class="hero__claim">Votre énergie, notre mission,<br>ensemble, <em>faisons la différence&nbsp;!</em></p>

        <p class="hero__lede">{{ $brand }} agit toute l’année pour la place des femmes dans le numérique. Son grand temps fort : mentors, interventions, ateliers et réseau, sur 5 territoires d’Afrique et d’Europe.</p>

        <div class="hero__actions">
          <a class="btn btn-primary" href="{{ route('proposal.register') }}">Je m’inscris <span class="arrow" aria-hidden="true">→</span></a>
          <a class="btn btn-ghost" href="{{ route('proposal.committee') }}">Rejoindre le comité</a>
          <a class="btn btn-ghost" href="{{ route('proposal.partners') }}">Devenir partenaire</a>
        </div>

        <p class="hero__status"><i aria-hidden="true"></i>Candidatures ouvertes · rejoignez le mouvement</p>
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
            <span class="step__num" aria-hidden="true">{{ $step[2] }}</span>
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
          <div class="day-visual__note"><b aria-hidden="true">✨</b>Une communauté, des territoires, une même ambition.</div>
        </div>

        <div class="day-copy" data-reveal style="--d: 90ms">
          <p class="eyebrow">Le grand temps fort</p>
          <h2 id="evenement-title">La journée <em>au féminin</em></h2>
          <p>Chaque année, la Journée du Numérique au Féminin réunit étudiantes, professionnelles, mentors et intervenant(e)s autour d'une même ambition : donner aux femmes toute leur place dans le numérique.</p>
          <p>Le grand temps fort est organisé par {{ $brand }} : le Bureau de Pilotage coordonne, les Points focaux l'organisent sur chacun des territoires.</p>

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
            <small aria-hidden="true">{{ $value[0] }}</small>
            <h3>{{ $value[1] }}</h3>
            <p>{{ $value[2] }}</p>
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

      @include('proposal.partials.gallery', ['prefix' => 'home'])

      <p class="gallery-note" data-reveal><a class="text-link" href="{{ route('proposal.editions') }}"><span aria-hidden="true">←</span> Tous les dossiers</a></p>
    </div>
  </section>

  <section class="section support" id="soutenir" aria-labelledby="soutenir-title">
    <div class="wrap">
      <div class="support-grid">
        <div data-reveal>
          <p class="eyebrow">Partenaires &amp; sponsors</p>
          <h2 id="soutenir-title">Soutenez <em>la JNUAF</em></h2>
          <p class="support-copy">Depuis 2021, la JNUAF inspire, forme et connecte les femmes du numérique, d’Abidjan à Paris. Devenez partenaire de la JNUAF et de la Tournée du Numérique&nbsp;:</p>

          <div class="benefits">
            <div class="benefit"><span class="benefit__n" aria-hidden="true">🎯</span><div><b>Recrutez</b><span>des talents féminins grâce à la Boîte à CV VIP</span></div></div>
            <div class="benefit"><span class="benefit__n" aria-hidden="true">🌍</span><div><b>Valorisez</b><span>votre engagement RSE et vos role models</span></div></div>
            <div class="benefit"><span class="benefit__n" aria-hidden="true">📣</span><div><b>Gagnez en visibilité</b><span>en Afrique et en Europe</span></div></div>
          </div>

          <div class="hero__actions"><a class="btn btn-dark" href="{{ route('proposal.partners') }}">Devenir partenaire <span class="arrow" aria-hidden="true">→</span></a></div>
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
                  @if (!empty($logo['url']))
                    <a href="{{ $logo['url'] }}" target="_blank" rel="noopener noreferrer" title="{{ $logo['name'] }}" @if ($duplicate) aria-hidden="true" tabindex="-1" @endif>
                      <img src="{{ $logo['src'] }}" alt="{{ $duplicate ? '' : $logo['name'] }}" height="44" loading="eager" decoding="async">
                    </a>
                  @else
                    <img src="{{ $logo['src'] }}" alt="{{ $duplicate ? '' : $logo['name'] }}" height="44" loading="eager" decoding="async" @if ($duplicate) aria-hidden="true" @endif>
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
      <h2 id="final-title">JNUAF<br><em>Les inscriptions sont ouvertes&nbsp;!</em></h2>
      <p>Conférences, ateliers, mentorat et réseau : réservez votre place, c’est gratuit et rapide.</p>
      <a class="btn btn-light" href="{{ route('proposal.register') }}">Je m’inscris <span class="arrow" aria-hidden="true">→</span></a>
    </div>
  </section>
</main>
@endsection
