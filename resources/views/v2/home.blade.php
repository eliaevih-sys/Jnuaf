@extends('proposal.layout')

@section('title', 'Accueil · JNUAF')

@section('content')
@php
  $brand = str_replace('#', '', config('jnuaf.organisation.name'));
  $territoryCode = function ($code) {
    return $code === 'BYK' ? 'BKÉ' : $code;
  };
  $territories = $territories ?? collect();
  $profiles = $profiles ?? [];
  $photos = $photos ?? collect();
  $galleryLots = $galleryLots ?? [];

  $entries = [
    ['icon' => '🎟️', 'title' => 'Participer', 'text' => 'Inscription gratuite à la prochaine JNUAF, badge par e-mail.', 'link' => 'Je m’inscris', 'href' => route('v2.register')],
    ['icon' => '🙌', 'title' => 'Rejoindre l’équipe', 'text' => 'Bénévole, mentor ou membre du comité dans votre ville.', 'link' => 'Je candidate', 'href' => route('v2.committee')],
    ['icon' => '🤝', 'title' => 'Devenir partenaire', 'text' => 'Marque employeur, recrutement de talents, visibilité.', 'link' => 'Je collabore', 'href' => route('v2.partners') . '#partner-form'],
    ['icon' => '🚀', 'title' => 'Découvrir nos programmes', 'text' => 'Tournée du Numérique, mentorat, Boîte à CV VIP…', 'link' => 'Je découvre', 'href' => route('v2.programmes')],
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

  $folders = $photos->filter(fn ($p) => $p->url())->groupBy(function ($p) {
    if ($p->path && str_starts_with($p->path, 'images/galerie/')) {
      return explode('/', $p->path)[2] ?? 'divers';
    }
    return 'televerse-' . $p->edition;
  })->map(function ($items, $folder) use ($galleryLots) {
    $m = $galleryLots[$folder] ?? [];
    $first = $items->first();
    $shots = $items->values()->map(fn ($p) => [
      'title' => $p->title ?: 'Photo JNUAF',
      'thumb' => $p->url(),
      'full' => $p->url(),
    ])->all();
    return [
      'key' => $folder,
      'name' => $m['title'] ?? ($first->title ?: $folder),
      'edition' => $m['edition'] ?? $first->edition,
      'cover' => $first->url(),
      'count' => $items->count(),
      'photos' => $shots,
    ];
  })->sortByDesc('edition')->values()->all();

  try {
    $logos = \App\Models\SponsorLogo::active()->get();
  } catch (\Throwable $e) {
    $logos = collect();
  }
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

        <p class="hero__lede">{{ $brand }} agit toute l’année pour la place des femmes dans le numérique. Son grand temps fort : mentors, interventions, ateliers et réseau, sur {{ $territories->count() }} territoires d’Afrique et d’Europe.</p>

        <div class="hero__actions">
          <a class="btn btn-primary" href="{{ route('v2.register') }}">Je m’inscris <span class="arrow" aria-hidden="true">→</span></a>
          <a class="btn btn-ghost" href="{{ route('v2.committee') }}">Rejoindre le comité</a>
          <a class="btn btn-ghost" href="{{ route('v2.partners') }}">Devenir partenaire</a>
        </div>

        <p class="hero__status"><i aria-hidden="true"></i>Candidatures ouvertes · rejoignez le mouvement</p>
      </div>

      <div class="hero__visual" data-reveal style="--d: 120ms">
        <div class="hero__frame">
          <img src="{{ asset('images/site/accueil-hero.jpeg') }}" alt="Participantes de la JNUAF au campus ESEO de Vélizy" width="694" height="590">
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

  @if ((\Illuminate\Support\Facades\Cache::remember('public_pages_map', 60, fn () => \Illuminate\Support\Facades\DB::table('public_pages')->pluck('status', 'page_key')->all())['impact'] ?? 'draft') === 'published')
    @php($figures = \App\Models\ImpactFigure::published())
    @if ($figures->isNotEmpty())
      <section class="section section--soft" id="impact" aria-labelledby="impact-title">
        <div class="wrap">
          <div class="sec-head" data-reveal>
            <p class="eyebrow">Notre impact</p>
            <div><h2 id="impact-title">Des chiffres <em>vérifiés</em></h2></div>
          </div>
          <div class="pstats">
            @foreach ($figures as $j => $f)
              <article class="pstat" data-reveal style="--d: {{ $j * 60 }}ms">
                <b>{{ $f->icon ?: $f->value }}</b>
                <strong>{{ $f->label }}</strong>
                @if ($f->period)<span>{{ $f->period }}</span>@endif
              </article>
            @endforeach
          </div>
        </div>
      </section>
    @endif
  @endif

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
            <img src="{{ asset('images/site/accueil-temps-fort.jpeg') }}" alt="Participantes de la JNUAF à Abidjan" width="560" height="420" loading="lazy">
          </div>
          <div class="day-visual__note"><b aria-hidden="true">✨</b>Une communauté, des territoires, une même ambition.</div>
        </div>

        <div class="day-copy" data-reveal style="--d: 90ms">
          <p class="eyebrow">Le grand temps fort</p>
          <h2 id="evenement-title">La journée <em>au féminin</em></h2>
          <p>Chaque année, la Journée du Numérique au Féminin réunit étudiantes, professionnelles, mentors et intervenant(e)s autour d'une même ambition : donner aux femmes toute leur place dans le numérique.</p>
          <p>Le grand temps fort est organisé par {{ $brand }} : le Bureau de Pilotage coordonne, les Points focaux l'organisent sur chacun des territoires.</p>

          <div class="figures" data-reveal style="--d: 140ms">
            <div class="figure"><b>{{ $territories->count() }}</b><span>territoires</span></div>
            <div class="figure"><b>{{ count($profiles) }}</b><span>profils d’inscription</span></div>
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
            <b>{{ $territoryCode($t->code) }}</b>
            <div><strong>{{ $t->city }}</strong><small>{{ $t->country }}</small></div>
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

      @include('proposal.partials.gallery', ['prefix' => 'home', 'folders' => $folders])

      <p class="gallery-note" data-reveal><a class="text-link" href="{{ route('v2.editions') }}"><span aria-hidden="true">←</span> Toutes les éditions</a></p>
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

          <div class="hero__actions"><a class="btn btn-dark" href="{{ route('v2.partners') }}">Devenir partenaire <span class="arrow" aria-hidden="true">→</span></a></div>
        </div>

        <div class="support-stats" data-reveal style="--d: 90ms">
          <div class="stat"><b>{{ $territories->count() }}</b><span>territoires actifs<br>Afrique · Europe</span></div>
          <div class="stat"><b>{{ count($profiles) }}</b><span>profils d’inscription<br>participante, bénévole…</span></div>
          <div class="stat"><b>1</b><span>badge QR<br>par participante</span></div>
          <div class="stat"><b>{{ count(config('jnuaf.history', [])) }}</b><span>étapes d’histoire<br>depuis 2021</span></div>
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
                      <img src="{{ route('sponsors.logo', $logo) }}?v={{ optional($logo->updated_at)->timestamp }}" alt="{{ $duplicate ? '' : $logo->name }}" height="44" loading="lazy">
                    </a>
                  @else
                    <img src="{{ route('sponsors.logo', $logo) }}?v={{ optional($logo->updated_at)->timestamp }}" alt="{{ $duplicate ? '' : $logo->name }}" height="44" loading="lazy" @if ($duplicate) aria-hidden="true" @endif>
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

      <form class="newsletter-form" action="{{ route('newsletter.subscribe') }}#newsletter" method="POST" data-reveal style="--d: 90ms">
        @csrf
        <div class="form-row">
          <input type="email" name="email" value="{{ old('email') }}" placeholder="Votre adresse e-mail" aria-label="Votre adresse e-mail" required>
          <input class="ft-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" hidden>
          <button class="btn btn-light" type="submit">S’inscrire <span class="arrow" aria-hidden="true">→</span></button>
        </div>
        <label class="check"><input type="checkbox" name="consent" value="1" required> J’accepte de la recevoir</label>
      </form>
    </div>
  </section>

  <section class="final-cta" aria-labelledby="final-title">
    <div class="wrap" data-reveal>
      <h2 id="final-title">JNUAF<br><em>Les inscriptions sont ouvertes&nbsp;!</em></h2>
      <p>Conférences, ateliers, mentorat et réseau : réservez votre place, c’est gratuit et rapide.</p>
      <a class="btn btn-light" href="{{ route('v2.register') }}">Je m’inscris <span class="arrow" aria-hidden="true">→</span></a>
    </div>
  </section>
</main>
@endsection
