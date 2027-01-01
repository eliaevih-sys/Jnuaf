@extends('proposal.layout')

@section('title', 'Agenda · JNUAF')

@section('content')
@php
  ob_start();
@endphp
<style>.pblock--html .ptext{max-width:none}</style>
@if ($events->isEmpty())
  <p class="muted">Les prochaines dates seront publiées ici très bientôt.</p>
@else
  {{-- Carte de la tournée (dessinée sur place, sans service de cartographie externe ni cookie). --}}
  @php
    $geo = config('jnuaf_geo');
    $byCity = $events->groupBy('t_city');
    $pts = collect($geo)->only($byCity->keys()->all())->map(fn ($c, $city) => ['city' => $city, 'lat' => $c[0], 'lng' => $c[1], 'n' => $byCity[$city]->count(), 'country' => $byCity[$city]->first()->t_country, 'next' => \Illuminate\Support\Carbon::parse($byCity[$city]->first()->starts_at)]);
    $minLat = 2; $maxLat = 52; $minLng = -20; $maxLng = 9; $mw = 600; $mh = 520;
    $xy = fn ($lat, $lng) => [round(($lng - $minLng) / ($maxLng - $minLng) * $mw, 1), round(($maxLat - $lat) / ($maxLat - $minLat) * $mh, 1)];
    $route = $pts->sortBy('next')->values();
  @endphp
  @if ($pts->isNotEmpty())
    <figure class="ag-map" aria-label="Carte des étapes">
      <svg viewBox="0 0 {{ $mw }} {{ $mh }}" role="img" aria-labelledby="ag-map-t"><title id="ag-map-t">Les villes de la tournée JNUAF</title>
        @for ($la = 5; $la <= 50; $la += 5)<line x1="0" x2="{{ $mw }}" y1="{{ $xy($la, 0)[1] }}" y2="{{ $xy($la, 0)[1] }}" class="ag-grid"/>@endfor
        @for ($lo = -20; $lo <= 5; $lo += 5)<line y1="0" y2="{{ $mh }}" x1="{{ $xy(0, $lo)[0] }}" x2="{{ $xy(0, $lo)[0] }}" class="ag-grid"/>@endfor
        <text x="{{ $xy(47.5, -3)[0] }}" y="{{ $xy(51, 0)[1] }}" class="ag-zone">EUROPE</text>
        <text x="{{ $xy(30, -18)[0] }}" y="{{ $xy(30, 0)[1] }}" class="ag-zone">AFRIQUE</text>
        @if ($route->count() > 1)<polyline class="ag-route" points="{{ $route->map(fn ($p) => implode(',', $xy($p['lat'], $p['lng'])))->implode(' ') }}"/>@endif
        @foreach ($pts as $p)
          @php
            [$x, $y] = $xy($p['lat'], $p['lng']);
          @endphp
          <g class="ag-pin" tabindex="0" role="button" data-f="{{ $p['country'] }}" aria-label="{{ $p['city'] }} : {{ $p['n'] }} événement(s)">
            <circle cx="{{ $x }}" cy="{{ $y }}" r="16" class="ag-halo"/><circle cx="{{ $x }}" cy="{{ $y }}" r="7"/>
            <text x="{{ $x + 12 }}" y="{{ $y + 4 }}">{{ $p['city'] }} · {{ $p['next']->locale('fr')->translatedFormat('j M') }}</text>
          </g>
        @endforeach
      </svg>
      <figcaption class="muted">Cliquez sur une ville pour voir ses événements.</figcaption>
    </figure>
  @endif

  <div class="pfilters pf-filters" role="group" aria-label="Filtrer">
    <button type="button" class="on is-active" data-f="">Tous les pays</button>
    @foreach ($countries as $c)<button type="button" data-f="{{ $c }}">{{ $c }}</button>@endforeach
    <input type="search" id="ag-q" placeholder="Ville, thème…" aria-label="Rechercher">
  </div>
  @foreach ($events->groupBy(fn ($e) => \Illuminate\Support\Carbon::parse($e->starts_at)->locale('fr')->translatedFormat('F Y')) as $month => $list)
    <h3 class="ag-month" data-month>{{ ucfirst($month) }}</h3>
    <div class="ag-list">
      @foreach ($list as $e)
        @php
          $d = \Illuminate\Support\Carbon::parse($e->starts_at)->locale('fr');
        @endphp
        <article class="ag-card" data-c="{{ $e->t_country }}" data-q="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($e->title.' '.$e->t_city.' '.$e->location.' '.$e->type)) }}">
          <div class="ag-date"><b>{{ $d->format('d') }}</b><span>{{ $d->translatedFormat('M') }}</span></div>
          <div class="ag-body"><h4>{{ $e->title }}</h4>
            <p>📍 {{ trim(($e->location ? $e->location.', ' : '').$e->t_city.' · '.$e->t_country, ' ·') }}@if ($d->format('H:i') !== '00:00') · 🕘 {{ $d->format('H\hi') }}@endif</p>
            @if ($e->description)<p class="muted">{{ \Illuminate\Support\Str::limit(strip_tags($e->description), 140) }}</p>@endif</div>
          <a class="btn btn-orange" href="{{ route('events.show', $e->slug) }}">@if ($e->registration_open)S’inscrire @else Voir @endif</a>
        </article>
      @endforeach
    </div>
  @endforeach
@endif
@php
  $agendaHtml = ob_get_clean();
@endphp

@php
  $page = [
    'eyebrow' => 'Agenda',
    'title' => ['Les prochains événements', 'près de chez vous'],
    'lead' => 'JNUAF, Tournée du Numérique, rencontres et ateliers en Afrique et en Europe. Choisissez votre pays et inscrivez-vous gratuitement.',
    'meta' => [
      $events->count() . ' événements',
      $countries->count() . ' pays',
      $types->count() . ' formats',
    ],
    'blocks' => [
      [
        'type' => 'html',
        'eyebrow' => 'La tournée',
        'title' => 'Une étape <em>près de chez vous</em>',
        'html' => $agendaHtml,
      ],
    ],
    'cta' => [
      'title' => 'Et si la prochaine étape était la vôtre ?',
      'text' => 'Accueillez la JNUAF dans votre établissement et faites découvrir les métiers du numérique.',
      'label' => 'Organiser sur mon campus',
      'href' => route('v2.campus'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'agenda'])

<script>
(function () {
  var btns = document.querySelectorAll('.pf-filters button'), q = document.getElementById('ag-q'), c = '';
  function apply() {
    var t = (q && q.value || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    document.querySelectorAll('.ag-card').forEach(function (a) { a.hidden = !((!c || a.dataset.c === c) && (!t || a.dataset.q.indexOf(t) !== -1)); });
    document.querySelectorAll('.ag-list').forEach(function (l) { var any = l.querySelector('.ag-card:not([hidden])'); l.hidden = !any; l.previousElementSibling.hidden = !any; });
  }
  btns.forEach(function (b) { b.addEventListener('click', function () { btns.forEach(function (x) { x.classList.toggle('on', x === b); }); c = b.dataset.f; apply(); }); });
  if (q) q.addEventListener('input', apply);
  document.querySelectorAll('.ag-pin').forEach(function (p) {
    function go() { var b = Array.prototype.find.call(btns, function (x) { return x.dataset.f === p.dataset.f; }); if (b) b.click(); document.querySelector('.ag-month') && document.querySelector('.ag-month:not([hidden])').scrollIntoView({ behavior: 'smooth', block: 'start' }); }
    p.addEventListener('click', go); p.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
  });
})();
</script>
@endsection
