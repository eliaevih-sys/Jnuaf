@extends('layouts.admin')
@section('title', 'Prospection')
@section('content')
<div class="top"><div><h1>Prospection</h1><p class="muted" style="margin:0">{{ $country }} · entreprises à démarcher. Une fiche « contactée » sans nouvelle depuis {{ \App\Models\Prospect::RELAUNCH_DAYS }} jours passe « à relancer ». Un courrier envoyé met la fiche à jour tout seul.</p></div>
  <a class="btn ghost" href="{{ route('admin.poles.board', ['pole' => 'partenariats']) }}">&larr; Mon pôle</a></div>
@if (session('status'))<div class="card"><p>{{ session('status') }}</p></div>@endif
@if ($errors->any())<div class="card"><p class="alert">{{ $errors->first() }}</p></div>@endif
{{-- Lot 40 : entonnoir de prospection cliquable. --}}
<nav class="kpi-strip" aria-label="Entonnoir">@foreach (\App\Models\Prospect::STATUSES as $k => $l)<a href="{{ route('admin.prospects.index', ['statut' => $k] + ($allCountries ? ['pays' => $country] : [])) }}" @if (request('statut') === $k) aria-current="page" @endif><b>{{ $counts[$k] ?? 0 }}</b><span>{{ ['a_contacter' => '📋', 'contacte' => '✉️', 'relance' => '🔁', 'discussion' => '💬', 'partenaire' => '🤝', 'refus' => '✖️'][$k] ?? '' }} {{ $l }}</span></a>@endforeach</nav>
<form method="GET" class="card filters">
  @if ($allCountries)<label style="flex:1 1 140px">Pays<select name="pays">@foreach (config('jnuaf.committee.countries') as $c)<option @selected($c === $country)>{{ $c }}</option>@endforeach</select></label>@endif
  <label style="flex:2 1 200px">Recherche<input name="q" value="{{ request('q') }}" placeholder="Entreprise ou secteur"></label>
  <label style="flex:1 1 150px">Statut<select name="statut"><option value="">Tous</option>@foreach (\App\Models\Prospect::STATUSES as $k => $l)<option value="{{ $k }}" @selected(request('statut') === $k)>{{ $l }}</option>@endforeach</select></label>
  <label><input type="checkbox" name="prioritaires" value="1" @checked(request('prioritaires'))> Prioritaires (numérique, inclusion, éducation)</label>
  <label><input type="checkbox" name="a_relancer" value="1" @checked(request('a_relancer'))> À relancer</label>
  <button class="btn" type="submit">Filtrer</button>
</form>
<details class="card"><summary><b>Ajouter une entreprise</b></summary>
  <form method="POST" action="{{ route('admin.prospects.store') }}" class="filters" style="margin-top:10px">@csrf @if ($allCountries)<input type="hidden" name="country" value="{{ $country }}">@endif
    <label style="flex:1 1 200px">Entreprise *<input name="company" required maxlength="150"></label>
    <label style="flex:1 1 160px">Secteur<input name="sector" maxlength="100"></label>
    <label style="flex:1 1 180px">Contact<input name="contact_name" maxlength="150"></label>
    <label style="flex:1 1 200px">E-mail<input type="email" name="contact_email" maxlength="190"></label>
    <label style="flex:1 1 140px">Téléphone<input name="contact_phone" maxlength="40"></label>
    <label style="flex:1 1 220px">Site web<input type="url" name="website" maxlength="255"></label>
    <button class="btn" type="submit">Ajouter</button></form>
</details>
<div class="card tbl"><table class="stack">
  <thead><tr><th>Entreprise</th><th>Contact</th><th>Suivi</th><th></th></tr></thead>
  <tbody>
  @forelse ($prospects as $p)
    <tr>
      <td class="lead"><b>{{ $p->company }}</b>@if ($p->priority) <span class="badge">prioritaire</span>@endif @if ($p->needsRelaunch()) <span class="badge" style="background:#FDE7D7;color:#9A3412">à relancer</span>@endif<br><span class="muted">{{ $p->sector }}@if ($p->budget) · {{ $p->budget }}@endif @if ($p->channel) · {{ $p->channel }}@endif</span>@if ($p->website)<br><a href="{{ $p->website }}" target="_blank" rel="noopener">Site / mécénat</a>@endif</td>
      <td data-label="Contact" colspan="2">
        <form method="POST" action="{{ route('admin.prospects.update', $p) }}" style="display:grid;gap:6px">@csrf @method('PATCH')
          <div style="display:flex;gap:6px;flex-wrap:wrap"><input name="contact_name" value="{{ $p->contact_name }}" placeholder="Nom du contact" style="flex:1 1 140px"><input type="email" name="contact_email" value="{{ $p->contact_email }}" placeholder="E-mail" style="flex:1 1 160px"><input name="contact_phone" value="{{ $p->contact_phone }}" placeholder="Téléphone" style="flex:1 1 110px"></div>
          <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
            <select name="status">@foreach (\App\Models\Prospect::STATUSES as $k => $l)<option value="{{ $k }}" @selected($p->status === $k)>{{ $l }}</option>@endforeach</select>
            <select name="owner_id"><option value="">Responsable…</option>@foreach ($members as $m)<option value="{{ $m->id }}" @selected($p->owner_id === $m->id)>{{ $m->name }}</option>@endforeach</select>
            <label style="display:flex;gap:4px;align-items:center">Prochaine action <input type="date" name="next_action_on" value="{{ $p->next_action_on?->format('Y-m-d') }}"></label>
            <button class="btn sm" type="submit">Enregistrer</button></div>
          <input name="notes" value="{{ $p->notes }}" placeholder="Notes" maxlength="3000">
          <span class="muted">@if ($p->last_contact_at)Dernier contact : {{ $p->last_contact_at->format('d/m/Y') }} · @endif{{ $p->letters_count }} courrier(s)</span>
        </form>
      </td>
      <td data-label="" style="white-space:nowrap"><a class="btn sm" href="{{ route('admin.letters.create', ['prospect' => $p->id]) }}">Écrire</a></td>
    </tr>
  @empty
    <tr><td colspan="4" class="muted">Aucune entreprise. Ajoutez-en une, ou importez la base sponsors (voir le guide).</td></tr>
  @endforelse
  </tbody>
</table></div>
@endsection
