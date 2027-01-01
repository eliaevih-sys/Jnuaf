@extends('proposal.layout')

@section('title', $cfg['label'] . ' · JNUAF')

@section('content')
@php
  ob_start();
@endphp
<style>.pblock--html .ptext{max-width:none}.pcard img{width:100%;height:120px;object-fit:cover;border-radius:10px;margin-bottom:8px}.pf-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:4px}.pcard details{font-size:.82rem}.pcard details summary{cursor:pointer;color:var(--orange-ink);font-weight:700}</style>
@include('v2.partials.pf-filter', ['categories' => $categories])
<div class="pcards pcards--{{ count($items) > 4 ? 'dense' : 'wide' }}">
  @forelse ($items as $it)
    <article class="pcard pf-card" data-c="{{ $it->category }}" data-q="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($it->title.' '.$it->summary.' '.$it->country)) }}" data-reveal style="--d: {{ ($loop->index % 6) * 60 }}ms">
      @if ($it->imageUrl())<img src="{{ $it->imageUrl() }}" alt="" loading="lazy">@endif
      <span class="pcard__icon" aria-hidden="true">{{ $cfg['icon'] ?? '📚' }}</span>
      <span class="pf-tag">{{ $it->category ?: 'Ressource' }}</span>
      <h3>{{ $it->title }}</h3>
      @if ($it->summary)<p>{{ $it->summary }}</p>@endif
      @if ($it->body)<details><summary>En savoir plus</summary><div class="pf-body">{!! $it->body !!}</div></details>@endif
      <div class="pf-actions">
        @if ($it->url)<a class="btn btn-ghost" href="{{ $it->url }}" target="_blank" rel="noopener">Consulter ↗</a>@endif
        @if ($it->fileUrl())<a class="btn btn-ghost" href="{{ $it->fileUrl() }}">Télécharger</a>@endif
      </div>
      <small class="muted">Mis à jour le {{ $it->updated_at?->format('d/m/Y') }}</small>
    </article>
  @empty
    <p class="muted">Les premières ressources arrivent bientôt.</p>
  @endforelse
</div>
@php
  $listingHtml = ob_get_clean();
@endphp

@php
  $page = [
    'eyebrow' => $cfg['label'],
    'title' => ['Pour avancer', 'dans le numérique'],
    'lead' => 'Bourses, stages, formations, métiers : une sélection vérifiée par l’équipe, mise à jour régulièrement.',
    'meta' => [$items->count() . ' ressources', $categories->count() . ' catégories', 'Sélection vérifiée'],
    'blocks' => [
      [
        'type' => 'text',
        'text' => ['Chaque ressource est publiée par l’équipe JNUAF avec sa catégorie, son résumé et, quand c’est possible, un fichier à télécharger.', 'Utilisez les filtres pour affiner par catégorie ou rechercher un mot-clé.'],
      ],
      [
        'type' => 'html',
        'eyebrow' => 'La sélection',
        'title' => 'Des ressources <em>utiles et vérifiées</em>',
        'html' => $listingHtml,
      ],
    ],
    'cta' => [
      'title' => 'Besoin d’un accompagnement ?',
      'text' => 'Nos mentors partagent leur expérience et accompagnent les filles et les femmes dans leur parcours numérique.',
      'label' => 'Découvrir le mentorat',
      'href' => route('v2.mentors'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'resources'])
@endsection
