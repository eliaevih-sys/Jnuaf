@extends('proposal.layout')

@section('title', 'Actualités · JNUAF')

@section('content')
@php
  ob_start();
@endphp
<style>.pblock--html .ptext{max-width:none}.pcard img{width:100%;height:150px;object-fit:cover;border-radius:12px;margin-bottom:10px}.pcard .post-meta{font-size:.74rem;color:var(--muted)}.pcard a{color:inherit;text-decoration:none}.pagination{display:flex;flex-wrap:wrap;gap:6px;margin-top:28px;list-style:none;padding:0}.pagination .page-link{display:inline-block;padding:8px 12px;border:1px solid var(--line);border-radius:999px;color:var(--forest);font-size:.78rem;text-decoration:none}.pagination .active .page-link{background:var(--forest);color:var(--white)}</style>
<div class="pcards pcards--wide">
  @forelse ($posts as $p)
    <a class="pcard" href="{{ route('blog.show', $p->slug) }}" data-reveal style="--d: {{ ($loop->index % 6) * 60 }}ms">
      @if ($p->coverUrl())<img src="{{ $p->coverUrl() }}" alt="" loading="lazy">@endif
      <span class="pcard__icon" aria-hidden="true">📰</span>
      @if ($p->category)<span class="pf-tag">{{ $p->category }}</span>@endif
      <h3>{{ $p->title }}</h3>
      <p>{{ $p->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($p->content), 140) }}</p>
      <small class="post-meta">{{ $p->published_at?->translatedFormat('j F Y') }} · {{ $p->readingMinutes() }} min de lecture</small>
      <span class="pcard__link" aria-hidden="true">→</span>
    </a>
  @empty
    <p class="muted">Aucun article publié pour le moment.</p>
  @endforelse
</div>
{{ $posts->links() }}
@php
  $postsHtml = ob_get_clean();
@endphp

@php
  $page = [
    'eyebrow' => 'Actualités',
    'title' => ['Nos', 'articles'],
    'lead' => 'Retours d’activité, coulisses des éditions et actualités de la JNUAF.',
    'meta' => [$posts->total() . ' articles', 'Retours d’activité', 'Coulisses des éditions'],
    'blocks' => [
      [
        'type' => 'html',
        'eyebrow' => 'Le journal',
        'title' => 'À lire <em>sur le blog</em>',
        'html' => $postsHtml,
      ],
    ],
    'cta' => [
      'title' => 'Envie de vivre la JNUAF ?',
      'text' => 'Découvrez les prochaines dates de la Tournée du Numérique près de chez vous.',
      'label' => 'Voir l’agenda',
      'href' => route('v2.agenda'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'blog-index'])
@endsection
