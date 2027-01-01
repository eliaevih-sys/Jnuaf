@extends('layouts.admin')

@section('title', 'Evenements')

@section('content')

<div class="top">

  <div><h1>&Eacute;v&eacute;nements</h1><p class="muted" style="margin:0">Formations, rencontres et grands rendez-vous. Chaque &eacute;v&eacute;nement a ses dates, ses inscriptions et ses attestations.</p></div>

  <a class="btn o" href="{{ route('admin.events.create') }}">Nouvel &eacute;v&eacute;nement</a>

</div>

{{-- Lot 40 : événements en cartes (date, remplissage, statut, actions), à venir puis passés. --}}
@php($upcoming = $events->filter(fn ($e) => $e->starts_at->isFuture() || $e->starts_at->isToday()))
@php($past = $events->diff($upcoming))
<div class="ev-kpis">
  <div class="card"><span class="muted">À venir</span><b>{{ $upcoming->count() }}</b></div>
  <div class="card"><span class="muted">Inscrits (à venir)</span><b>{{ $upcoming->sum('registrations_count') }}</b></div>
  <div class="card"><span class="muted">Inscriptions ouvertes</span><b>{{ $upcoming->where('registration_open', true)->count() }}</b></div>
  <div class="card"><span class="muted">Passés</span><b>{{ $past->count() }}</b></div>
</div>
@foreach (['À venir' => $upcoming, 'Passés' => $past] as $label => $list)
  @if ($list->isNotEmpty())
  <h2 class="ev-h">{{ $label }}</h2>
  <div class="ev-grid">
    @foreach ($list as $e)
      @php($pct = $e->capacity ? min(100, (int) round($e->registrations_count * 100 / max(1, $e->capacity))) : null)
      @php($days = (int) now()->startOfDay()->diffInDays($e->starts_at->copy()->startOfDay(), false))
      <article class="card ev-card @if ($label === 'Passés') past @endif">
        <div class="ev-top">
          <div class="ev-date"><b>{{ $e->starts_at->format('d') }}</b><span>{{ $e->starts_at->locale('fr')->translatedFormat('M Y') }}</span></div>
          <div class="ev-meta"><span class="pill">{{ $e->typeLabel() }}</span>
            @if ($e->is_published)<span class="pill g">Publié</span>@else<span class="pill">Brouillon</span>@endif
            @if ($e->registration_open)<span class="pill o">Inscriptions ouvertes</span>@endif</div>
        </div>
        <h3>{{ $e->title }}</h3>
        <p class="muted">📍 {{ $e->territory?->city ?? '—' }} · 🕘 {{ $e->starts_at->format('H\hi') }}@if ($label === 'À venir') · <b>{{ $days === 0 ? 'aujourd’hui' : 'J-'.$days }}</b>@endif</p>
        <a class="ev-fill" href="{{ route('admin.events.registrations', $e) }}" title="Voir les inscrits">
          <span><b>{{ $e->registrations_count }}</b>@if ($e->capacity) / {{ $e->capacity }}@endif inscrit(s)</span>
          @if ($pct !== null)<i style="--p:{{ $pct }}%"@class(['full' => $pct >= 90])></i>@endif
        </a>
        <div class="ev-actions">
          <a class="btn sm" href="{{ route('admin.events.edit', $e) }}">Modifier</a>
          @if ($e->is_published || $e->type === 'jnuaf')
            <a class="btn sm ghost" href="{{ $e->publicUrl() }}" target="_blank" rel="noopener">Voir</a>
            <button class="btn sm ghost" type="button" data-copy="{{ $e->publicUrl() }}" title="Copier le lien d’inscription à partager">🔗 Lien</button>
          @else
            <a class="btn sm ghost" href="{{ $e->publicUrl() }}" target="_blank" rel="noopener" title="Aperçu réservé au Bureau tant que l’événement n’est pas publié">Aperçu</a>
          @endif
          <a class="btn sm ghost" href="{{ route('admin.events.registrations', $e) }}">Liste</a>
        </div>
      </article>
    @endforeach
  </div>
  @endif
@endforeach
@if ($events->isEmpty())<div class="card muted">Aucun événement. Cliquez sur « Nouvel événement ».</div>@endif
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-copy]');
  if (!b) return;
  var url = b.getAttribute('data-copy');
  var done = function () { var t = b.textContent; b.textContent = 'Lien copié'; setTimeout(function () { b.textContent = t; }, 1500); };
  if (navigator.clipboard) { navigator.clipboard.writeText(url).then(done, function () { window.prompt('Copiez ce lien :', url); }); }
  else { window.prompt('Copiez ce lien :', url); }
});
</script>
@endsection

