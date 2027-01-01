@extends('layouts.admin')
@section('title', 'Satisfaction')
@section('content')
<div class="page-head"><div><h1>⭐ Questionnaire de satisfaction</h1><p class="muted" style="margin:0">Envoyé automatiquement 2 jours après l’événement aux personnes pointées (réglable dans Paramètres → Automatisations).</p></div></div>
<div class="grid g3" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px;margin-bottom:16px">
  <div class="card"><div class="muted">Réponses</div><b style="font-size:1.8rem">{{ $n }}</b></div>
  <div class="card"><div class="muted">Note moyenne /10</div><b style="font-size:1.8rem">{{ $avg ?? '—' }}</b></div>
  <div class="card"><div class="muted">NPS (recommandation)</div><b style="font-size:1.8rem">{{ $nps === null ? '—' : ($nps > 0 ? '+' : '').$nps }}</b></div>
  <div class="card"><div class="muted">Reviendraient</div><b style="font-size:1.8rem">{{ $return === null ? '—' : $return.' %' }}</b></div>
</div>
<div class="card tbl"><table class="stack">
  <thead><tr><th>Date</th><th>Personne</th><th>Note</th><th>Ce qui a plu</th><th>À améliorer</th></tr></thead>
  <tbody>
  @forelse ($responses as $r)
    <tr><td>{{ $r->created_at->format('d/m') }}</td><td>{{ $r->registration?->fullName() }}<br><small class="muted">{{ $r->registration?->territory?->city }}</small></td>
      <td><b>{{ $r->score }}</b>/10 @if ($r->would_return === true)<span class="pill g">reviendra</span>@endif</td><td>{{ $r->liked }}</td><td>{{ $r->improve }}</td></tr>
  @empty
    <tr><td colspan="5" class="muted">Pas encore de réponse.</td></tr>
  @endforelse
  </tbody>
</table></div>
@endsection
