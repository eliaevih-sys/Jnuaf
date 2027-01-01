@extends('layouts.admin')
@section('title', 'Demandes d’intervention')
@section('content')
<div class="page-head"><div><h1>🎒 Demandes d’intervention</h1><p class="muted" style="margin:0">Collèges, lycées, campus qui demandent la Tournée du Numérique (formulaire de la page « Organiser sur mon campus »).</p></div></div>
<nav class="adm-tabs">
  <a href="{{ route('admin.interventions.index') }}" @if (! request('status')) aria-current="page" @endif>Toutes</a>
  @foreach (\App\Models\InterventionRequest::STATUSES as $k => $l)<a href="{{ route('admin.interventions.index', ['status' => $k]) }}" @if (request('status') === $k) aria-current="page" @endif>{{ $l }}</a>@endforeach
</nav>
<div class="card tbl"><table class="stack">
  <thead><tr><th>Reçue</th><th>Établissement</th><th>Contact</th><th>Public / période</th><th>Suivi</th></tr></thead>
  <tbody>
  @forelse ($items as $r)
    <tr>
      <td>{{ $r->created_at->format('d/m/Y') }}</td>
      <td class="lead"><b>{{ $r->school }}</b><br><small class="muted">{{ \App\Models\InterventionRequest::TYPES[$r->school_type] ?? $r->school_type }} · {{ $r->city }}, {{ $r->country }}</small><details><summary class="muted" style="font-size:.8rem">Message</summary><p style="white-space:pre-line">{{ $r->message }}</p></details></td>
      <td data-label="Contact">{{ $r->contact_name }}@if ($r->contact_role) · {{ $r->contact_role }}@endif<br><a href="mailto:{{ $r->email }}">{{ $r->email }}</a>@if ($r->phone)<br>{{ $r->phone }}@endif</td>
      <td data-label="Public">{{ $r->audience_size ? $r->audience_size.' personnes' : '—' }}<br><small class="muted">{{ $r->wished_period }}</small></td>
      <td data-label="Suivi"><form method="POST" action="{{ route('admin.interventions.update', $r) }}" style="display:grid;gap:6px">@csrf @method('PATCH')
        <select name="status">@foreach (\App\Models\InterventionRequest::STATUSES as $k => $l)<option value="{{ $k }}" @selected($r->status === $k)>{{ $l }}</option>@endforeach</select>
        <textarea name="notes" rows="2" placeholder="Notes internes">{{ $r->notes }}</textarea>
        <button class="btn sm" type="submit">Enregistrer</button></form></td>
    </tr>
  @empty
    <tr><td colspan="5" class="muted">Aucune demande pour l’instant.</td></tr>
  @endforelse
  </tbody>
</table></div>
{{ $items->links('admin.partials.pager') }}
@endsection
