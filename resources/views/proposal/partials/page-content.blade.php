{{-- Moteur de pages intérieures : structure exacte de la maquette, données de jnuaf-complete. --}}
@php
  $slug = $slug ?? '';
@endphp
<main class="page">
  <section class="page-hero">
    <div class="page-hero__glow" aria-hidden="true"></div>
    <div class="wrap page-hero__grid">
      <div class="page-hero__main">
        <p class="eyebrow">{{ $page['eyebrow'] ?? '' }}</p>
        <h1 class="page-hero__title"><span>{{ $page['title'][0] ?? '' }}</span><em>{{ $page['title'][1] ?? '' }}</em></h1>
        @if (! empty($page['lead']))<p class="page-hero__lede">{{ $page['lead'] }}</p>@endif
        @if (! empty($page['meta']))
          <div class="page-hero__meta" aria-label="En bref">
            @foreach ($page['meta'] as $meta)<span>{{ $meta }}</span>@endforeach
          </div>
        @endif
      </div>
    </div>
  </section>

  @foreach ($page['blocks'] ?? [] as $i => $block)
    @php
      $type = $block['type'] ?? 'text';
      $blockIndex = $loop->index;
    @endphp
    <section class="pblock pblock--{{ $type }} {{ $blockIndex % 2 ? 'pblock--soft' : '' }}{{ ! empty($block['story']) ? ' pblock--story pblock--story-' . $block['story'] : '' }}" id="bloc-{{ $blockIndex }}" aria-labelledby="bloc-title-{{ $blockIndex }}">
      <div class="wrap">
        @if (in_array($type, ['split', 'stats', 'cards', 'steps', 'list', 'gallery', 'gallery-folders', 'form', 'form-include', 'text', 'html']))
          @if (! empty($block['eyebrow']) || ! empty($block['title']))
            <div class="phead" data-reveal>
              @if (! empty($block['eyebrow']))<p class="eyebrow">{{ $block['eyebrow'] }}</p>@endif
              @if (! empty($block['title']))<h2 id="bloc-title-{{ $blockIndex }}">{!! $block['title'] !!}</h2>@endif
            </div>
          @endif
        @endif

        @switch($type)

          @case('split')
            <div class="split-grid">
              <div class="split-copy" data-reveal>
                @foreach ($block['text'] ?? [] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
                @if (! empty($block['href']))<a class="text-link" href="{{ $block['href'] }}">{{ $block['link'] ?? 'En savoir plus' }} <span aria-hidden="true">→</span></a>@endif
              </div>
              <figure class="split-visual" data-reveal style="--d: 90ms">
                <img src="{{ asset($block['image'] ?? 'images/logo.jpg') }}" alt="{{ $block['alt'] ?? '' }}" loading="lazy">
              </figure>
            </div>
            @break

          @case('stats')
            <div class="pstats">
              @foreach ($block['items'] ?? [] as $j => $item)
                <article class="pstat" data-reveal style="--d: {{ $loop->index * 60 }}ms">
                  <b class="{{ ! empty($item['icon']) ? 'pstat--icon' : '' }}" aria-hidden="{{ ! empty($item['icon']) ? 'true' : 'false' }}">{{ $item['icon'] ?? $item['value'] }}</b>
                  <strong>{{ $item['label'] }}</strong>
                  @if (! empty($item['note']))<span>{{ $item['note'] }}</span>@endif
                </article>
              @endforeach
            </div>
            @break

          @case('cards')
            <div class="pcards pcards--{{ count($block['items'] ?? []) === 6 ? 'six' : (count($block['items'] ?? []) > 4 ? 'dense' : 'wide') }}">
              @foreach ($block['items'] ?? [] as $j => $item)
                @if (! empty($item['href']))
                  <a class="pcard" href="{{ $item['href'] }}" data-reveal style="--d: {{ $loop->index * 60 }}ms">
                @else
                  <div class="pcard" data-reveal style="--d: {{ $loop->index * 60 }}ms">
                @endif
                    <span class="pcard__icon" aria-hidden="true">{{ $item['icon'] ?? '•' }}</span>
                    <h3>{{ $item['title'] }}</h3>
                    <p>{{ $item['text'] }}</p>
                    @if (! empty($item['href']))<span class="pcard__link" aria-hidden="true">→</span>@endif
                @if (! empty($item['href']))</a>@else</div>@endif
              @endforeach
            </div>
            @break

          @case('steps')
            <ol class="psteps{{ count($block['items'] ?? []) === 5 ? ' psteps--five' : '' }}{{ ! empty($block['story']) ? ' psteps--story psteps--story-' . $block['story'] : '' }}">
              @foreach ($block['items'] ?? [] as $j => $item)
                <li data-reveal style="--d: {{ $loop->index * 70 }}ms">
                  <span class="psteps__num" aria-hidden="true">{{ $block['icons'][$j] ?? str_pad((string) ($j + 1), 2, '0', STR_PAD_LEFT) }}</span>
                  <h3>{{ is_array($item) ? ($item[0] ?? '') : $item }}</h3>
                  @if (is_array($item) && isset($item[1]))<p>{{ $item[1] }}</p>@endif
                </li>
              @endforeach
            </ol>
            @break

          @case('list')
            <div class="plist">
              @foreach ($block['items'] ?? [] as $j => $item)
                <details data-reveal style="--d: {{ $loop->index * 35 }}ms">
                  <summary><span class="plist__num" aria-hidden="true">{{ $block['icons'][$j] ?? (($block['eyebrow'] ?? '') === 'À la une' ? '📰' : '💬') }}</span>{{ is_array($item) ? ($item[0] ?? '') : $item[0] ?? '' }}<i aria-hidden="true">+</i></summary>
                  <p>{{ is_array($item) ? ($item[1] ?? '') : $item[1] ?? '' }}</p>
                </details>
              @endforeach
            </div>
            @break

          @case('quote')
            <blockquote class="pquote" data-reveal>
              <span aria-hidden="true">“</span>
              <p>{{ $block['text'] ?? '' }}</p>
              @if (! empty($block['author']))<cite>{{ $block['author'] }}</cite>@endif
            </blockquote>
            @break

          @case('gallery')
            @include('proposal.partials.gallery', ['prefix' => 'page-' . $blockIndex, 'folders' => $block['folders'] ?? []])
            @break

          @case('gallery-folders')
            @include('proposal.partials.gallery', ['prefix' => 'page-' . $blockIndex, 'folders' => $block['folders'] ?? []])
            @break

          @case('form-include')
            <div class="pform" data-reveal>
              @if (! empty($block['note']))<p class="pform__note">{{ $block['note'] }}</p>@endif
              @include($block['view'], $block['data'] ?? [])
            </div>
            @break

          @case('html')
            <div class="ptext" data-reveal>{!! $block['html'] ?? '' !!}</div>
            @break

          @case('soon')
            <div class="psoon" data-reveal>
              <span aria-hidden="true">⏳</span>
              <div>
                <h2 id="bloc-title-{{ $blockIndex }}">{{ $block['title'] ?? '' }}</h2>
                <p>{{ $block['text'] ?? '' }}</p>
              </div>
            </div>
            @break

          @default
            <div class="ptext" data-reveal>
              @if ($slug === 'legal' && $blockIndex === 0)<span id="confidentialite" aria-hidden="true"></span>@endif
              @foreach ($block['text'] ?? [] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
            </div>
            @break

        @endswitch
      </div>
    </section>
  @endforeach

  @if (! empty($page['cta']))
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
