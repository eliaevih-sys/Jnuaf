@extends('layouts.admin')
@section('title', 'Boîte à CV VIP')
@section('content')
<div class="top"><div><h1>Boîte à CV VIP</h1><p class="muted" style="margin:0">{{ $items->total() }} CV · déposés sur <a href="{{ route('v2.cvbox') }}" target="_blank" rel="noopener">la page publique</a>. Présélectionnez, puis exportez la liste à joindre à un envoi partenaire.</p></div>
  <a class="btn ghost" href="{{ route('admin.cvbox.export', request()->query()) }}">Exporter la liste (CSV)</a></div>
@if (session('status'))<div class="card"><p>{{ session('status') }}</p></div>@endif
<div class="card">
  <h2 style="margin-top:0">Accès des partenaires à la Boîte VIP</h2>
  <p class="muted">Les partenaires autorisés voient, dans leur espace, les CV de la Boîte VIP (participation vérifiée, non archivés), filtrés par pays si vous le précisez. Chaque téléchargement est tracé.</p>
  @forelse ($accesses as $a)
    <p style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><b>{{ $a->share->name ?? '—' }}</b> <span class="muted">{{ $a->share->email ?? '' }} · {{ $a->countries ? implode(', ', $a->countries) : 'tous les pays' }}</span>
      <form method="POST" action="{{ route('admin.cvbox.revoke', $a) }}" data-confirm="Retirer l’accès de ce partenaire ?" style="display:inline">@csrf @method('DELETE')<button class="btn sm ghost" type="submit">Retirer</button></form></p>
  @empty
    <p class="muted">Aucun partenaire n’a encore accès.</p>
  @endforelse
  <form method="POST" action="{{ route('admin.cvbox.grant') }}" class="filters" style="margin-top:8px">
    @csrf
    <label style="flex:1 1 220px">Espace partenaire actif<select name="partner_share_id" required><option value="">Choisir…</option>@foreach ($shares as $sh)<option value="{{ $sh->id }}">{{ $sh->name }} ({{ $sh->email }})</option>@endforeach</select></label>
    <label style="flex:1 1 220px">Pays visibles (aucun = tous)<select name="countries[]" multiple size="3">@foreach (config('jnuaf.committee.countries') as $c)<option>{{ $c }}</option>@endforeach</select></label>
    <button class="btn" type="submit">Donner l’accès</button>
  </form>
</div>
<form class="card filters" method="GET">
  <label style="flex:1 1 160px">Recherche<input name="q" value="{{ request('q') }}" placeholder="Nom, domaine, ville"></label>
  <label style="flex:1 1 150px">Boîte<select name="box"><option value="">Les deux</option>@foreach (\App\Models\CvSubmission::BOXES as $k => $l)<option value="{{ $k }}" @selected(request('box') === $k)>{{ $l }}</option>@endforeach</select></label>
  <label style="flex:1 1 150px">Recherche de<select name="seeking"><option value="">Tout</option>@foreach (\App\Models\CvSubmission::SEEKING as $k => $l)<option value="{{ $k }}" @selected(request('seeking') === $k)>{{ $l }}</option>@endforeach</select></label>
  <label style="flex:1 1 150px">Pays<select name="country"><option value="">Tous</option>@foreach (config('jnuaf.committee.countries') as $c)<option @selected(request('country') === $c)>{{ $c }}</option>@endforeach</select></label>
  <label style="flex:1 1 150px">Statut<select name="status"><option value="">Tous</option>@foreach (\App\Models\CvSubmission::STATUSES as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select></label>
  <button class="btn" type="submit">Filtrer</button>
</form>
<div class="card tbl">
  <table class="stack">
    <thead><tr><th>Personne</th><th>Profil</th><th>Recherche</th><th>Statut et notes</th><th></th></tr></thead>
    <tbody>
    @forelse ($items as $cv)
      <tr>
        <td class="lead"><b>{{ $cv->full_name }}</b><br><span class="muted">{{ $cv->email }}@if ($cv->phone) · {{ $cv->phone }}@endif</span><br><span class="muted">{{ $cv->city ? $cv->city.', ' : '' }}{{ $cv->country }} · déposé le {{ $cv->created_at?->format('d/m/Y') }}</span></td>
        <td data-label="Profil">{{ $cv->level }}<br><span class="muted">{{ $cv->field }}</span>@if ($cv->linkedin)<br><a href="{{ $cv->linkedin }}" target="_blank" rel="noopener">LinkedIn</a>@endif</td>
        <td data-label="Recherche">{{ \App\Models\CvSubmission::SEEKING[$cv->seeking] ?? $cv->seeking }}<br><span class="badge">{{ $cv->box === 'vip' ? 'VIP · participation vérifiée' : 'Dépôt libre' }}</span></td>
        <td data-label="Statut">
          <form method="POST" action="{{ route('admin.cvbox.update', $cv) }}" style="display:grid;gap:6px">
            @csrf @method('PATCH')
            <select name="status">@foreach (\App\Models\CvSubmission::STATUSES as $k => $l)<option value="{{ $k }}" @selected($cv->status === $k)>{{ $l }}</option>@endforeach</select>
            <input name="notes" value="{{ $cv->notes }}" maxlength="2000" placeholder="Note interne (partenaire, suivi…)">
            <button class="btn sm" type="submit">Enregistrer</button>
          </form>
        </td>
        <td data-label="" style="white-space:nowrap">
          <a class="btn sm ghost" href="{{ route('admin.cvbox.download', $cv) }}">Télécharger le CV</a>
          <form method="POST" action="{{ route('admin.cvbox.destroy', $cv) }}" data-confirm="Supprimer définitivement ce CV ?" style="display:inline">@csrf @method('DELETE')<button class="btn sm danger" type="submit">Supprimer</button></form>
        </td>
      </tr>
    @empty
      <tr><td colspan="5" class="muted">Aucun CV pour ces critères.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
{{ $items->links() }}
@endsection
