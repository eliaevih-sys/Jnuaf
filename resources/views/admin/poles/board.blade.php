@extends('layouts.admin')
@section('title', 'Mon pôle')
@section('content')
<div class="top"><div><h1>{{ $def['label'] }}</h1><p class="muted" style="margin:0">{{ $country }} · @if ($canWork)tableau de travail du pôle @else vos demandes à ce pôle @endif</p></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    @if ($pole === 'partenariats' && $canWork)<a class="btn ghost" href="{{ route('admin.prospects.index') }}">Prospection</a><a class="btn ghost" href="{{ route('admin.letters.index') }}">Courriers</a>@endif
  </div></div>
@if (session('status'))<div class="card"><p>{{ session('status') }}</p></div>@endif
@if ($errors->any())<div class="card"><p class="alert">{{ $errors->first() }}</p></div>@endif

<form method="GET" class="card filters">
  <label style="flex:1 1 220px">Pôle<select name="pole" onchange="this.form.submit()">@foreach ($poles as $k => $p)<option value="{{ $k }}" @selected($k === $pole)>{{ $p['label'] }}@if ($k === $mine) (mon pôle)@endif</option>@endforeach</select></label>
  @if ($allCountries)<label style="flex:1 1 160px">Pays<select name="pays" onchange="this.form.submit()">@foreach (config('jnuaf.committee.countries') as $c)<option @selected($c === $country)>{{ $c }}</option>@endforeach</select></label>@endif
</form>

@if ($canWork)
<div class="card" style="display:flex;gap:18px;flex-wrap:wrap">
  @foreach ($todo as $label => $n)<p style="margin:0"><b style="font-size:1.3rem;color:{{ $n ? '#C2410C' : 'inherit' }}">{{ $n }}</b> {{ $label }}</p>@endforeach
</div>
@endif

@php($types = $canWork ? $def['types'] : ($def['requests'] ?? []))
@if ($types)
<form class="card" method="POST" action="{{ route('admin.poles.store') }}" style="display:grid;gap:10px">
  @csrf <input type="hidden" name="pole" value="{{ $pole }}">@if ($allCountries)<input type="hidden" name="country" value="{{ $country }}">@endif
  <h2 style="margin:0">{{ $canWork ? 'Ajouter' : 'Nouvelle demande' }}</h2>
  <div class="filters">
    <label style="flex:1 1 220px">Type<select name="type">@foreach ($types as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
    <label style="flex:2 1 300px">Intitulé *<input name="title" maxlength="200" required></label>
    <label style="flex:1 1 150px">Échéance<input type="date" name="due_on"></label>
  </div>
  <div class="filters">
    <label style="flex:1 1 220px">{{ $def['channel'] }}<input name="channel" maxlength="60"></label>
    <label style="flex:1 1 160px">{{ $def['quantity'] }}<input name="quantity" maxlength="60"></label>
    @if ($canWork)<label style="flex:1 1 200px">Responsable<select name="assignee_id"><option value="">—</option>@foreach ($members as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></label>@endif
  </div>
  <label>Précisions<textarea name="details" rows="2" maxlength="3000"></textarea></label>
  <p><button class="btn" type="submit">{{ $canWork ? 'Ajouter' : 'Envoyer la demande' }}</button></p>
</form>
@endif

<div class="card tbl"><table class="stack">
  <thead><tr><th>Élément</th><th>Échéance</th><th>Responsable</th><th>Statut</th></tr></thead>
  <tbody>
  @forelse ($items as $it)
    <tr @if ($it->status === 'fait') style="opacity:.6" @endif>
      <td class="lead"><b>{{ $it->title }}</b><br><span class="muted">{{ $def['types'][$it->type] ?? ($def['requests'][$it->type] ?? $it->type) }}@if ($it->channel) · {{ $it->channel }}@endif @if ($it->quantity) · {{ $it->quantity }}@endif @if ($it->from_pole) · demande du pôle {{ $poles[$it->from_pole]['label'] ?? $it->from_pole }}@endif</span>@if ($it->details)<br><span class="muted">{{ \Illuminate\Support\Str::limit($it->details, 160) }}</span>@endif</td>
      <td data-label="Échéance">@if ($it->due_on)<span @if ($it->late()) style="color:#C2410C;font-weight:700" @endif>{{ $it->due_on->format('d/m/Y') }}</span>@else — @endif</td>
      <td data-label="Responsable">{{ $it->assignee->name ?? '—' }}<br><span class="muted">par {{ $it->author->name ?? '—' }}</span></td>
      <td data-label="Statut">
        @if ($canWork)
          <form method="POST" action="{{ route('admin.poles.update', $it) }}" style="display:flex;gap:6px;flex-wrap:wrap">@csrf @method('PATCH')
            <select name="status">@foreach (\App\Models\PoleItem::STATUSES as $k => $l)<option value="{{ $k }}" @selected($it->status === $k)>{{ $l }}</option>@endforeach</select>
            <select name="assignee_id"><option value="">—</option>@foreach ($members as $m)<option value="{{ $m->id }}" @selected($it->assignee_id === $m->id)>{{ $m->name }}</option>@endforeach</select>
            <button class="btn sm" type="submit">OK</button></form>
          @if ($isLead || $it->created_by === auth()->id())<form method="POST" action="{{ route('admin.poles.destroy', $it) }}" data-confirm="Supprimer cet élément ?" style="margin-top:4px">@csrf @method('DELETE')<button class="btn sm ghost" type="submit">Supprimer</button></form>@endif
        @else
          <span class="badge">{{ \App\Models\PoleItem::STATUSES[$it->status] }}</span>
        @endif
      </td>
    </tr>
  @empty
    <tr><td colspan="4" class="muted">Rien pour le moment.</td></tr>
  @endforelse
  </tbody>
</table></div>
@endsection
