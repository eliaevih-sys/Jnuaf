@extends('proposal.layout')

@section('title', $cfg['label'] . ' · JNUAF')

@section('content')
@php
  ob_start();
@endphp
<style>.pblock--html .ptext{max-width:none}.st-grid{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(300px,1fr))}.st-card header{display:flex;align-items:center;gap:12px;margin-bottom:12px}.st-card header img{width:56px;height:56px;border-radius:50%;object-fit:cover}.st-card header div{display:grid;gap:3px}.st-card blockquote{margin:0 0 12px;font-family:var(--serif);font-size:1.12rem;color:var(--forest)}.st-steps{display:grid;gap:6px;margin:0;padding-left:18px;font-size:.82rem}.st-steps li{display:grid;gap:2px}.st-steps b{color:var(--orange-ink)}</style>
@include('v2.partials.pf-filter', ['categories' => $categories])
<div class="pcards pcards--wide st-grid">
  @forelse ($items as $it)
    <article class="pcard pf-card st-card" data-c="{{ $it->category }}" data-q="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($it->title.' '.$it->summary)) }}" data-reveal style="--d: {{ ($loop->index % 6) * 60 }}ms">
      <header>
        @if ($it->imageUrl())<img src="{{ $it->imageUrl() }}" alt="Portrait de {{ $it->title }}" loading="lazy">@endif
        <div><b>{{ $it->title }}</b><small>{{ trim($it->m('role').' · '.$it->city, ' ·') }}</small></div>
      </header>
      <span class="pcard__icon" aria-hidden="true">{{ $cfg['icon'] ?? '💬' }}</span>
      <span class="pf-tag">{{ $it->category }}</span>
      @if ($it->summary)<blockquote>« {{ $it->summary }} »</blockquote>@endif
      <ol class="st-steps">
        @foreach (['before' => 'Avant la JNUAF', 'meeting' => 'La rencontre', 'click' => 'Le déclic', 'today' => 'Aujourd’hui'] as $k => $l)
          @if ($it->m($k) !== '')<li><b>{{ $l }}</b><span>{{ $it->m($k) }}</span></li>@endif
        @endforeach
      </ol>
      <div class="pf-actions">
        @if ($it->url)<a class="btn btn-ghost" href="{{ $it->url }}" target="_blank" rel="noopener">Lire ↗</a>@endif
        @if ($it->fileUrl())<a class="btn btn-ghost" href="{{ $it->fileUrl() }}">Télécharger</a>@endif
      </div>
    </article>
  @empty
    <p class="muted">Les premiers témoignages arrivent bientôt.</p>
  @endforelse
</div>
@php
  $listingHtml = ob_get_clean();
@endphp

@php
  $page = [
    'eyebrow' => $cfg['label'],
    'title' => ['Une histoire,', 'un impact'],
    'lead' => 'Avant la JNUAF, la rencontre, le déclic, aujourd’hui : leurs parcours racontés par elles et eux.',
    'meta' => [$items->count() . ' témoignages', $categories->count() . ' catégories', 'Paroles de la communauté'],
    'blocks' => [
      [
        'type' => 'quote',
        'text' => 'Découvrir un métier du numérique change souvent bien plus qu’un CV : cela change la perception de sa propre place.',
        'author' => 'La communauté JNUAF',
      ],
      [
        'type' => 'html',
        'eyebrow' => 'Les parcours',
        'title' => 'Ils racontent <em>leur déclic</em>',
        'html' => $listingHtml,
      ],
    ],
    'cta' => [
      'title' => 'Votre histoire aussi compte',
      'text' => 'Participez à une édition, rejoignez un pôle ou devenez mentor(e) à votre tour.',
      'label' => 'Voir les programmes',
      'href' => route('v2.programmes'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'stories'])
@endsection
