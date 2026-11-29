@extends('proposal.layout')

@section('title', $page['title'][0] . ' ' . $page['title'][1] . ' · Proposition JNUAF')

@section('content')
<main class="page">
  <section class="page-hero">
    <div class="page-hero__glow" aria-hidden="true"></div>
    <div class="wrap page-hero__grid">
      <div class="page-hero__main">
        <p class="eyebrow">{{ $page['eyebrow'] }}</p>
        <h1 class="page-hero__title"><span>{{ $page['title'][0] }}</span><em>{{ $page['title'][1] }}</em></h1>
        <p class="page-hero__lede">{{ $page['lead'] }}</p>
        <div class="page-hero__meta" aria-label="En bref">
          @foreach ($page['meta'] as $meta)
            <span>{{ $meta }}</span>
          @endforeach
        </div>
      </div>
    </div>
  </section>

  @foreach ($page['blocks'] as $i => $block)
    <section class="pblock pblock--{{ $block['type'] }} {{ $i % 2 ? 'pblock--soft' : '' }}{{ !empty($block['story']) ? ' pblock--story pblock--story-' . $block['story'] : '' }}" id="bloc-{{ $i }}" aria-labelledby="bloc-title-{{ $i }}">
      <div class="wrap">
        @if (in_array($block['type'], ['split', 'stats', 'cards', 'steps', 'list', 'logos', 'gallery', 'gallery-folders', 'form', 'text']))
          @if (!empty($block['eyebrow']) || !empty($block['title']))
            <div class="phead" data-reveal>
              @if (!empty($block['eyebrow']))<p class="eyebrow">{{ $block['eyebrow'] }}</p>@endif
              @if (!empty($block['title']))<h2 id="bloc-title-{{ $i }}">{{ $block['title'] }}</h2>@endif
            </div>
          @endif
        @endif

        @switch($block['type'])

          @case('split')
            <div class="split-grid">
              <div class="split-copy" data-reveal>
                @foreach ($block['text'] as $paragraph)
                  <p>{{ $paragraph }}</p>
                @endforeach
                @if (!empty($block['href']))
                  <a class="text-link" href="{{ $block['href'] }}">{{ $block['link'] ?? 'En savoir plus' }} <span aria-hidden="true">→</span></a>
                @endif
              </div>
              <figure class="split-visual" data-reveal style="--d: 90ms">
                <img src="{{ asset($block['image']) }}" alt="" loading="lazy">
                @if (!empty($block['href']))
                  <figcaption><span aria-hidden="true">🔗</span> {{ $block['link'] ?? 'En savoir plus' }}</figcaption>
                @endif
              </figure>
            </div>
            @break

          @case('stats')
            <div class="pstats">
              @foreach ($block['items'] as $j => $item)
                <article class="pstat" data-reveal style="--d: {{ $j * 60 }}ms">
                  <b class="{{ !empty($item['icon']) ? 'pstat--icon' : '' }}" aria-hidden="{{ !empty($item['icon']) ? 'true' : 'false' }}">{{ $item['icon'] ?? $item['value'] }}</b>
                  <strong>{{ $item['label'] }}</strong>
                  <span>{{ $item['note'] }}</span>
                </article>
              @endforeach
            </div>
            @break

          @case('cards')
            <div class="pcards pcards--{{ count($block['items']) === 6 ? 'six' : (count($block['items']) > 4 ? 'dense' : 'wide') }}">
              @foreach ($block['items'] as $j => $item)
                @php $hasMedia = !empty($item['image']); @endphp
                @if (!empty($item['href']))
                  <a class="pcard{{ $hasMedia ? ' pcard--media' : '' }}" href="{{ $item['href'] }}" data-reveal style="--d: {{ $j * 60 }}ms">
                @else
                  <div class="pcard{{ $hasMedia ? ' pcard--media' : '' }}" data-reveal style="--d: {{ $j * 60 }}ms">
                @endif
                    @if ($hasMedia)
                      <span class="pcard__media"><img src="{{ asset($item['image']) }}" alt="" loading="lazy"></span>
                      <span class="pcard__body">
                    @endif
                      <span class="pcard__icon" aria-hidden="true">{{ $item['icon'] }}</span>
                      <h3>{{ $item['title'] }}</h3>
                      <p>{{ $item['text'] }}</p>
                    @if ($hasMedia)
                      </span>
                    @endif
                    @if (!empty($item['href']))<span class="pcard__link" aria-hidden="true">→</span>@endif
                @if (!empty($item['href']))
                  </a>
                @else
                  </div>
                @endif
              @endforeach
            </div>
            @break

          @case('steps')
            <ol class="psteps{{ count($block['items']) === 5 ? ' psteps--five' : '' }}{{ !empty($block['story']) ? ' psteps--story psteps--story-' . $block['story'] : '' }}">
              @foreach ($block['items'] as $j => $item)
                <li data-reveal style="--d: {{ $j * 70 }}ms">
                  @if (count($block['items']) === 5)<span class="psteps__count" aria-hidden="true">{{ str_pad((string) ($j + 1), 2, '0', STR_PAD_LEFT) }}</span>@endif
                  <span class="psteps__num" aria-hidden="true">{{ $block['icons'][$j] ?? str_pad((string) ($j + 1), 2, '0', STR_PAD_LEFT) }}</span>
                  <h3>{{ $item[0] }}</h3>
                  <p>{{ $item[1] }}</p>
                </li>
              @endforeach
            </ol>
            @break

          @case('list')
            <div class="plist">
              @foreach ($block['items'] as $j => $item)
                <details data-reveal style="--d: {{ $j * 35 }}ms">
                  <summary><span class="plist__num" aria-hidden="true">{{ $block['icons'][$j] ?? (($block['eyebrow'] ?? '') === 'À la une' ? '📰' : '💬') }}</span>{{ $item[0] }}<i aria-hidden="true">+</i></summary>
                  <p>{{ $item[1] }}</p>
                </details>
              @endforeach
            </div>
            @break

          @case('quote')
            <blockquote class="pquote" data-reveal>
              <span aria-hidden="true">“</span>
              <p>{{ $block['text'] }}</p>
              @if (!empty($block['author']))<cite>{{ $block['author'] }}</cite>@endif
            </blockquote>
            @break

          @case('gallery')
            <div class="pgallery">
              @foreach ($block['items'] as $j => $item)
                <article data-reveal style="--d: {{ $j * 70 }}ms">
                  <img src="{{ asset('images/proposal/' . $item[2]) }}" alt="{{ $item[0] }} — {{ $item[1] }}" loading="lazy">
                  <div><strong>{{ $item[0] }}</strong><small>{{ $item[1] }}</small></div>
                </article>
              @endforeach
            </div>
            @break

          @case('gallery-folders')
            @include('proposal.partials.gallery', ['prefix' => 'page-' . $i])
            @break

          @case('team')
            @php
              $members = collect($proposalTeam ?? []);
              $groups = $members->groupBy('group');
              $countries = $members
                ->flatMap(fn ($member) => $member['countries'] ?? [])
                ->filter()
                ->unique()
                ->sort()
                ->values();
            @endphp
            <div class="pfilters" role="group" aria-label="Filtrer l’équipe par pays">
              <button class="is-active" type="button" data-team-filter="all" aria-pressed="true">Tous <span>{{ $members->count() }}</span></button>
              @foreach ($countries as $country)
                <button type="button" data-team-filter="{{ $country }}" aria-pressed="false">
                  {{ $country }}
                  <span>{{ $members->filter(fn ($member) => in_array($country, $member['countries'] ?? [], true))->count() }}</span>
                </button>
              @endforeach
            </div>

            <div class="pteam">
              @foreach ($groups as $groupName => $groupMembers)
                <section class="team-group" data-team-group>
                  <header class="team-group__head" data-reveal>
                    <h3>{{ $groupName }}</h3>
                    <span>{{ $groupMembers->count() }}</span>
                  </header>
                  <div class="team-grid{{ $groupName === 'Comité de direction' ? ' team-grid--leaders' : '' }}">
                    @foreach ($groupMembers as $j => $member)
                      @php
                        $initials = collect(preg_split('/\s+/u', trim($member['name'])))
                          ->filter()
                          ->take(2)
                          ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                          ->implode('');
                      @endphp
                      <article class="team-card" data-countries="{{ implode('|', $member['countries'] ?? []) }}" data-reveal style="--d: {{ ($j % 4) * 60 }}ms">
                        <div class="team-card__photo">
                          @if (!empty($member['photo']))
                            <img src="{{ asset($member['photo']) }}" alt="Portrait de {{ $member['name'] }}" style="object-position: {{ $member['photo_position'] ?? 'center top' }}" loading="lazy">
                          @else
                            <span aria-hidden="true">{{ $initials }}</span>
                          @endif
                        </div>
                        <div class="team-card__body">
                          <h4>{{ $member['name'] }}</h4>
                          <p class="team-card__role">{{ $member['role'] }}</p>
                          @if (!empty($member['scope']))<p class="team-card__scope">{{ $member['scope'] }}</p>@endif
                          @if (!empty($member['linkedin']))
                            <a class="team-card__link" href="{{ $member['linkedin'] }}" target="_blank" rel="noopener noreferrer">LinkedIn @include('proposal.partials.social-icon', ['name' => 'linkedin'])</a>
                          @endif
                        </div>
                      </article>
                    @endforeach
                  </div>
                </section>
              @endforeach
            </div>
            @break

          @case('logos')
            @if (!empty($proposalPartnerLogos))
              <div class="marquee marquee--page" aria-label="Ils nous soutiennent" data-reveal>
                <div class="marquee__track" style="--marquee-duration: {{ max(24, count($proposalPartnerLogos) * 6) }}s">
                  @foreach ([false, true] as $duplicate)
                    @foreach ($proposalPartnerLogos as $logo)
                      @if (!empty($logo['url']))
                        <a href="{{ $logo['url'] }}" target="_blank" rel="noopener noreferrer" title="{{ $logo['name'] }}" @if ($duplicate) aria-hidden="true" tabindex="-1" @endif>
                          <img src="{{ $logo['src'] }}" alt="{{ $duplicate ? '' : $logo['name'] }}" height="44" loading="lazy">
                        </a>
                      @else
                        <img src="{{ $logo['src'] }}" alt="{{ $duplicate ? '' : $logo['name'] }}" height="44" loading="lazy" @if ($duplicate) aria-hidden="true" @endif>
                      @endif
                    @endforeach
                  @endforeach
                </div>
              </div>
            @else
              <p class="partners-empty" data-reveal>Logos partenaires à venir.</p>
            @endif
            @break

          @case('form')
            @php $profiles = $block['profiles'] ?? null; @endphp
            <form class="pform" id="formulaire" novalidate onsubmit="return false" data-reveal>
              @if (!empty($block['note']))<p class="pform__note">{{ $block['note'] }}</p>@endif

              @if ($profiles)
                <div class="pform__profiles" role="group" aria-label="Choisir mon profil">
                  @foreach ($profiles as $profileName => $profile)
                    <button class="pform__profile{{ $loop->first ? ' is-active' : '' }}" type="button" data-form-profile="{{ $loop->index }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                      <span aria-hidden="true">{{ $profile['icon'] }}</span>{{ $profileName }}
                    </button>
                  @endforeach
                </div>
              @endif

              @if ($profiles)
                @foreach ($profiles as $profileName => $profile)
                  <div class="pform__set" data-form-set="{{ $loop->index }}" @if (!$loop->first) hidden @endif>
                    @if (!empty($profile['note']))<p class="pform__note pform__set-note">{{ $profile['note'] }}</p>@endif
                    <div class="pform__grid">
                      @include('proposal.partials.form-fields', ['fields' => $profile['fields']])
                    </div>
                    <div class="pform__foot">
                      <button class="btn btn-primary" type="submit">{{ $profile['submit'] }} <span class="arrow" aria-hidden="true">→</span></button>
                      <small>Aperçu de la proposition de refonte : aucun formulaire n’est envoyé depuis cette maquette.</small>
                    </div>
                  </div>
                @endforeach
              @else
                <div class="pform__set">
                  <div class="pform__grid">
                    @include('proposal.partials.form-fields', ['fields' => $block['fields']])
                  </div>
                  <div class="pform__foot">
                    <button class="btn btn-primary" type="submit">{{ $block['submit'] }} <span class="arrow" aria-hidden="true">→</span></button>
                    <small>Aperçu de la proposition de refonte : aucun formulaire n’est envoyé depuis cette maquette.</small>
                  </div>
                </div>
              @endif
            </form>
            @break

          @case('soon')
            <div class="psoon" data-reveal>
              <span aria-hidden="true">⏳</span>
              <div>
                <h2 id="bloc-title-{{ $i }}">{{ $block['title'] }}</h2>
                <p>{{ $block['text'] }}</p>
              </div>
            </div>
            @break

          @case('text')
            <div class="ptext" data-reveal>
              @if ($slug === 'legal' && $i === 0)<span id="confidentialite" aria-hidden="true"></span>@endif
              @foreach ($block['text'] as $paragraph)
                <p>{{ $paragraph }}</p>
              @endforeach
            </div>
            @break

        @endswitch
      </div>
    </section>
  @endforeach

  @if (!empty($page['cta']))
    <section class="pcta">
      <div class="wrap pcta__grid" data-reveal>
        <div>
          <p class="eyebrow">La suite</p>
          <h2>{{ $page['cta']['title'] }}</h2>
          <p>{{ $page['cta']['text'] }}</p>
        </div>
        <a class="btn btn-light" href="{{ $page['cta']['href'] }}">{{ $page['cta']['label'] }} <span class="arrow" aria-hidden="true">→</span></a>
      </div>
    </section>
  @endif
</main>
@endsection
