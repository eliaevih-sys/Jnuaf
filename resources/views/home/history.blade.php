{{-- Frise des éditions (sources : dossiers JNUAF 2023, plan de communication et plan d'action 2026-2027). --}}
@php
  $editions = [
    ['2021', 'Université de Cocody', 'Abidjan · Côte d’Ivoire', '8 mars 2021', '1re édition', '« L’implication de la femme dans le numérique » : conférence, panels et partages d’expérience.', 'Le point de départ', '🎓'],
    ['2022', 'Hôtel Gestone', 'Cocody · Côte d’Ivoire', '8 mars 2022', '2e édition', '« Contribution de la femme dans le numérique pour le développement ».', '500+ participants', '🚀'],
    ['2023', 'Cité Rouge', 'Cocody · Côte d’Ivoire', '29 avril 2023', '3e édition', '« Innovations technologiques et digitales : leviers d’inclusion économique et sociale des femmes ».', 'Inclusion & innovation', '💡'],
    ['2026', 'Campus ESEO', 'Paris-Vélizy · France', '23 avril 2026', '1re en France', '« L’IA pour le développement : les filles façonnent l’avenir numérique ».', '100+ participantes · 18 intervenant(e)s', '🤖'],
    ['2027', 'Afrique & Europe', 'Tournée du Numérique', '8 mars 2027', 'À venir', 'Collèges, lycées et campus, puis le grand temps fort sur nos territoires.', 'Inscriptions ouvertes', '🌍'],
  ];
@endphp
<section id="histoire" class="history pblock">
  <div class="wrap">
    <div class="sec-head phead"><p class="eyebrow">Depuis 2021</p><h2>Notre histoire, <span class="o">édition après édition</span></h2>
      <p class="lede">Née à Abidjan à l’initiative d’une communauté d’étudiants, la JNUAF s’étend aujourd’hui de l’Afrique à l’Europe.</p></div>
    <ol class="ed-line">
      @foreach ($editions as $i => [$year, $place, $where, $date, $rank, $theme, $figure, $icon])
        <li class="ed-card @if ($loop->last) ed-next @endif" style="--d:{{ $i * 90 }}ms">
          <span class="ed-year" aria-hidden="true">{{ $year }}</span>
          <div class="ed-top"><span class="ed-icon" aria-hidden="true">{{ $icon }}</span><span class="ed-rank">{{ $rank }}</span></div>
          <h3><span class="visually-hidden">{{ $year }} · </span>{{ $place }}</h3>
          <p class="ed-where">{{ $where }}</p>
          <p class="ed-date">{{ $date }}</p>
          <p class="ed-theme">{{ $theme }}</p>
          <p class="ed-figure">{{ $figure }}</p>
          @if ($loop->last)<a class="ed-go" href="{{ route('v2.register') }}">Je m’inscris <span aria-hidden="true">&rarr;</span></a>@endif
        </li>
      @endforeach
    </ol>
    <p class="hist-more"><a class="btn btn-orange cta-glow" href="{{ route('home') }}#galerie">Voir les photos <span aria-hidden="true">&rarr;</span></a></p>
  </div>
</section>
