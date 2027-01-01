@extends('partner-portal.layout')
@section('content')
<h1>Boîte à CV VIP</h1>
<p>CV de participantes et participants vérifiés des événements JNUAF @if ($access->countries) ({{ implode(', ', $access->countries) }}) @endif. Merci de les utiliser uniquement pour vos recrutements.</p>
<form class="card" method="GET" action="{{ route('partner-portal.cvs', $token) }}" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end">
  <label style="flex:1 1 200px">Domaine<br><input name="q" value="{{ request('q') }}" placeholder="Ex. cybersécurité, data"></label>
  <label style="flex:1 1 160px">Recherche de<br><select name="seeking"><option value="">Tout</option>@foreach (\App\Models\CvSubmission::SEEKING as $k => $l)<option value="{{ $k }}" @selected(request('seeking') === $k)>{{ $l }}</option>@endforeach</select></label>
  <button class="btn" type="submit">Filtrer</button>
</form>
@forelse ($items as $cv)
  <div class="card">
    <h2>{{ $cv->full_name }}</h2>
    <p><b>{{ $cv->field }}</b> · {{ $cv->level }} · {{ \App\Models\CvSubmission::SEEKING[$cv->seeking] ?? $cv->seeking }}</p>
    <p class="muted">{{ $cv->city ? $cv->city.', ' : '' }}{{ $cv->country }} · {{ $cv->email }}@if ($cv->phone) · {{ $cv->phone }}@endif</p>
    <div class="actions">
      <a class="btn" href="{{ route('partner-portal.cv-file', [$token, $cv->id]) }}">Télécharger le CV</a>
      @if ($cv->linkedin)<a class="btn" href="{{ $cv->linkedin }}" target="_blank" rel="noopener noreferrer">LinkedIn</a>@endif
    </div>
  </div>
@empty
  <div class="card">Aucun CV ne correspond pour le moment.</div>
@endforelse
{{ $items->links() }}
<div class="card"><a href="{{ route('partner-portal.documents', $token) }}">&larr; Retour à mes documents</a></div>
@endsection
