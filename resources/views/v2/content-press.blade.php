@extends('proposal.layout')

@section('title', $cfg['label'] . ' · JNUAF')

@section('content')
@php
  ob_start();
@endphp
<style>.pblock--html .ptext{max-width:none}.pcard img{width:100%;height:120px;object-fit:cover;border-radius:10px;margin-bottom:8px}.pf-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:4px}</style>
@include('v2.partials.pf-filter', ['categories' => $categories])
<div class="pcards pcards--{{ count($items) > 4 ? 'dense' : 'wide' }}">
  @forelse ($items as $it)
    <article class="pcard pf-card" data-c="{{ $it->category }}" data-q="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($it->title.' '.$it->m('media'))) }}" data-reveal style="--d: {{ ($loop->index % 6) * 60 }}ms">
      @if ($it->imageUrl())<img src="{{ $it->imageUrl() }}" alt="" loading="lazy">@endif
      <span class="pcard__icon" aria-hidden="true">{{ $cfg['icon'] ?? '📰' }}</span>
      <span class="pf-tag">{{ $it->category ?: 'Presse' }}@if ($it->m('media') !== '') · {{ $it->m('media') }}@endif</span>
      <h3>{{ $it->title }}</h3>
      @if ($it->summary)<p>{{ $it->summary }}</p>@endif
      <div class="pf-actions">
        @if ($it->url)<a class="btn btn-ghost" href="{{ $it->url }}" target="_blank" rel="noopener">Lire ↗</a>@endif
        @if ($it->fileUrl())<a class="btn btn-ghost" href="{{ $it->fileUrl() }}">Télécharger</a>@endif
      </div>
      <small class="muted">{{ $it->published_at?->locale('fr')->translatedFormat('j F Y') }}</small>
    </article>
  @empty
    <p class="muted">Le kit média et les retombées presse seront publiés ici.</p>
  @endforelse
</div>
@php
  $listingHtml = ob_get_clean();
@endphp

@php
  $page = [
    'eyebrow' => $cfg['label'],
    'title' => ['Ils parlent', 'de la JNUAF'],
    'lead' => 'Articles, reportages, communiqués et kit média. Contact presse : contact@jnuaf.org.',
    'meta' => [$items->count() . ' parutions', $categories->count() . ' formats', 'contact@jnuaf.org'],
    'blocks' => [
      [
        'type' => 'text',
        'text' => ['Retrouvez ici les articles, interviews et communiqués qui relatent les actions de la JNUAF en Afrique et en Europe.', 'Pour toute demande presse, écrivez à contact@jnuaf.org.'],
      ],
      [
        'type' => 'html',
        'eyebrow' => 'Retombées',
        'title' => 'La JNUAF <em>dans les médias</em>',
        'html' => $listingHtml,
      ],
    ],
    'cta' => [
      'title' => 'Une question sur la JNUAF ?',
      'text' => 'L’équipe vous répond et vous met en relation avec la bonne personne.',
      'label' => 'Découvrir le mouvement',
      'href' => route('v2.about'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'press'])
@endsection
