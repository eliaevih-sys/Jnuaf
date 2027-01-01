@extends('proposal.layout')

@section('title', 'Équipe · JNUAF')

@section('content')
@php
  $all = collect($groups)->flatten(1);
  // Pays d'une fiche : son pays, plus toute sa zone si sa fonction la mentionne (ex. « Président JNUAF Afrique »).
  $zones = ['afrique' => ["Côte d'Ivoire", 'Sénégal', 'Maroc'], 'europe' => ['France']];
  $countriesOf = function ($m) use ($zones) {
      $list = array_filter([trim(explode('·', (string) $m['scope'])[0])]);
      foreach ($zones as $word => $cs) {
          if (str_contains(mb_strtolower((string) $m['role']), $word)) { $list = array_merge($list, $cs); }
      }
      return array_values(array_unique($list));
  };
  $countries = $all->flatMap(fn ($m) => $countriesOf($m))->unique()->sort()->values();
  $icons = ['Comité de direction' => '⭐', 'Responsables pays & villes' => '📍'];
  $flag = fn ($c) => ['France' => '🇫🇷', "Côte d'Ivoire" => '🇨🇮', 'Sénégal' => '🇸🇳', 'Maroc' => '🇲🇦'][$c] ?? '🌍';

  // Le html des fiches est construit ici avec les vraies données, puis injecté dans un bloc du moteur.
  ob_start();
@endphp
<style>.pblock--html .ptext{max-width:none}</style>
@if ($countries->count() > 1)
  <div class="pfilters" role="group" aria-label="Filtrer par pays">
    <button class="is-active" type="button" data-team-filter="all" data-c="" aria-pressed="true">Tous <span>{{ $all->count() }}</span></button>
    @foreach ($countries as $c)
      <button type="button" data-team-filter="{{ $c }}" data-c="{{ $c }}" aria-pressed="false">{{ $flag($c) }} {{ $c }} <span>{{ $all->filter(fn ($m) => in_array($c, $countriesOf($m), true))->count() }}</span></button>
    @endforeach
  </div>
@endif

<div class="pteam">
  @foreach ($groups as $group => $members)
    <section class="team-group" data-team-group data-group="{{ $group }}">
      <header class="team-group__head" data-reveal>
        <h3><span aria-hidden="true">{{ $icons[$group] ?? '◆' }}</span> {{ $group }}</h3>
        <span>{{ count($members) }} @choice('membre|membres', count($members))</span>
      </header>
      <div class="team-grid">
        @foreach ($members as $i => $m)
          @php
            $memberCountries = $countriesOf($m);
          @endphp
          <article class="team-card" data-countries="{{ implode('|', $memberCountries) }}" data-c="{{ implode('|', $memberCountries) }}" data-reveal style="--d: {{ ($i % 4) * 60 }}ms">
            <div class="team-card__photo">
              <img src="{{ $m['kind'] === 'account' ? route('v2.team.account-photo', [$m['id'], $m['v']]) : route('v2.team.photo', [$m['id'], $m['v']]) }}" alt="Portrait de {{ $m['name'] }}" loading="lazy">
            </div>
            <div class="team-card__body">
              <h4>{{ $m['name'] }}</h4>
              <p class="team-card__role">{{ $m['role'] }}</p>
              @if ($m['scope'])
                <p class="team-card__scope">{{ $flag(trim(explode('·', (string) $m['scope'])[0])) }} {{ $m['scope'] }}</p>
              @endif
              @if ($m['linkedin'])
                <a class="team-card__link" href="{{ $m['linkedin'] }}" target="_blank" rel="noopener noreferrer">LinkedIn <span aria-hidden="true">↗</span></a>
              @endif
            </div>
          </article>
        @endforeach
      </div>
    </section>
  @endforeach
</div>
@if (empty($groups))
  <p class="muted">L’équipe sera présentée ici très bientôt.</p>
@endif
@php
  $teamHtml = ob_get_clean();
@endphp

@php
  $page = [
    'eyebrow' => 'Le mouvement JNUAF',
    'title' => ['Les visages de la', 'JNUAF'],
    'lead' => 'Des bénévoles engagé(e)s en Afrique et en Europe : la direction, les responsables pays et villes, puis chaque pôle.',
    'meta' => [$all->count() . ' membres', $countries->count() . ' pays', count($groups) . ' équipes'],
    'blocks' => [
      [
        'type' => 'stats',
        'eyebrow' => 'L’équipe en chiffres',
        'title' => 'Des femmes et des hommes <em>engagés</em>',
        'items' => [
          ['icon' => '👥', 'value' => (string) $all->count(), 'label' => 'Membres', 'note' => 'Fiches publiées avec leur accord'],
          ['icon' => '🌍', 'value' => (string) $countries->count(), 'label' => 'Pays', 'note' => 'Afrique et Europe'],
          ['icon' => '◆', 'value' => (string) count($groups), 'label' => 'Équipes', 'note' => 'Direction, territoires et pôles'],
        ],
      ],
      [
        'type' => 'html',
        'eyebrow' => 'Notre organisation',
        'title' => 'La direction, les territoires, <em>les pôles</em>',
        'html' => $teamHtml,
      ],
    ],
    'cta' => [
      'title' => 'Envie de faire bouger les lignes ?',
      'text' => 'Rejoignez le comité d’organisation de la JNUAF dans votre ville ou votre pays.',
      'label' => 'Nous rejoindre',
      'href' => route('v2.committee'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'team'])
@endsection
