@extends('layouts.admin')
@section('title', 'Inscriptions')

@section('content')
<div class="top">
  <div><h1>Inscriptions</h1><p class="muted" style="margin:0">{{ $registrations->total() }} résultat(s)@unless (auth()->user()->isAdmin()) · @if ($territories->isNotEmpty()) votre périmètre ({{ $territories->pluck('city')->implode(', ') }})@else territoire de {{ auth()->user()->territory?->city }}@endif @endunless</p></div>
  <a class="btn ghost" href="{{ route('admin.registrations.export', request()->query()) }}">Exporter en CSV</a>
</div>

{{-- Lot 35 : onglets par profil, actions en masse. --}}
<nav class="adm-tabs" aria-label="Profils">
  <a href="{{ route('admin.registrations.index', array_filter(\Illuminate\Support\Arr::except($filters, ['profile']))) }}" @if (empty($filters['profile'])) aria-current="page" @endif>Tous</a>
  @foreach ($tabs as $value => $t)
    <a href="{{ route('admin.registrations.index', array_filter(['profile' => $value] + \Illuminate\Support\Arr::except($filters, ['profile']))) }}" @if (($filters['profile'] ?? '') === $value) aria-current="page" @endif>{{ $t['label'] }} <span class="tab-n">{{ $t['total'] }}</span>@if ($t['pending'])<span class="tab-n tab-o" title="Candidatures en étude">{{ $t['pending'] }} en étude</span>@endif</a>
  @endforeach
</nav>
<style>.tab-n{display:inline-block;margin-left:6px;padding:1px 7px;border-radius:999px;background:var(--green-soft,#E6F3E8);color:var(--green-deep,#14592A);font-size:.75rem}.adm-tabs a[aria-current="page"] .tab-n{background:rgba(255,255,255,.25);color:#fff}.tab-o{background:var(--orange,#F26B1D)!important;color:#fff!important}</style>

<form class="card filters" method="GET">
  <label style="flex:2 1 220px">Recherche<input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nom, email ou code badge"></label>
  @if ($territories->isNotEmpty())
    <label style="flex:1 1 140px">Territoire<select name="territory"><option value="">Tous</option>@foreach ($territories as $t)<option value="{{ $t->id }}" @selected(($filters['territory'] ?? '') == $t->id)>{{ $t->city }}</option>@endforeach</select></label>
  @endif
  <label style="flex:1 1 140px">Profil<select name="profile"><option value="">Tous</option>@foreach ($profiles as $v => $l)<option value="{{ $v }}" @selected(($filters['profile'] ?? '') === $v)>{{ $l }}</option>@endforeach</select></label>
  <label style="flex:1 1 130px">Statut<select name="status"><option value="">Tous</option><option value="confirmed" @selected(($filters['status'] ?? '') === 'confirmed')>Confirmée</option><option value="waitlisted" @selected(($filters['status'] ?? '') === 'waitlisted')>Liste d'attente</option><option value="cancelled" @selected(($filters['status'] ?? '') === 'cancelled')>Annulée</option><option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Candidature en étude</option><option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>Candidature non retenue</option></select></label>
  <label style="flex:1 1 130px">Présence<select name="presence"><option value="">Toutes</option><option value="present" @selected(($filters['presence'] ?? '') === 'present')>Présentes</option><option value="absent" @selected(($filters['presence'] ?? '') === 'absent')>Non pointées</option></select></label>
  <button class="btn" type="submit">Filtrer</button>
  <a class="btn ghost" href="{{ route('admin.registrations.index') }}">Réinitialiser</a>
</form>

<form id="bulk-form" method="POST" action="{{ route('admin.registrations.bulk') }}" data-bulk-max="100" class="card" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding:10px 14px">@csrf
  <label style="display:flex;gap:6px;align-items:center;margin:0"><input type="checkbox" id="bulk-all"> Tout</label>
  <span class="muted"><b id="bulk-count">0</b> sélectionnée(s)</span>
  <button class="btn sm" type="submit" name="action" value="confirm" data-bulk-confirm="Valider {n} candidature(s) en étude ? Le badge est envoyé à chacune." disabled>Valider les candidatures</button>
  <button class="btn sm ghost" type="submit" name="action" value="reject" data-bulk-confirm="Refuser {n} candidature(s) en étude ? Chaque personne est prévenue par e-mail." disabled>Refuser</button>
  <button class="btn sm ghost" type="submit" name="action" value="resend" data-bulk-confirm="Renvoyer le badge à {n} personne(s) confirmée(s) ?" disabled>Renvoyer le badge</button>
</form>

<div class="card tbl">
  <table class="stack">
    <thead><tr><th style="width:34px"></th><th>Badge</th><th>Nom</th><th>Profil</th><th>Territoire</th><th>Contact</th><th>Statut</th><th>Inscrite le</th></tr></thead>
    <tbody>
    @forelse ($registrations as $r)
      <tr>
        <td data-label=""><input type="checkbox" class="bulk-item" name="ids[]" value="{{ $r->id }}" form="bulk-form" aria-label="Sélectionner {{ $r->fullName() }}"></td>
        <td data-label="Badge"><code>{{ $r->badge_code }}</code></td>
        <td class="lead"><a href="{{ route('admin.registrations.show', $r) }}"><b>{{ $r->fullName() }}</b></a>@if ($r->accessibility_needs) <span class="pill o" title="{{ $r->accessibility_needs }}">accessibilité</span>@endif</td>
        <td data-label="Profil"><span class="pill">{{ $r->profile->label() }}</span></td>
        <td data-label="Territoire">{{ $r->territory?->city ?? '—' }}</td>
        <td data-label="Contact"><span>{{ $r->email }}<br><span class="muted">{{ $r->phone }}</span></span></td>
        <td data-label="Statut">
          @if ($r->isCancelled())<span class="pill r">Annulée</span>
          @elseif ($r->isWaitlisted())<span class="pill o">Liste d'attente</span>
          @elseif ($r->checked_in_at)<span class="pill">Présent(e) {{ $r->checked_in_at->format('H:i') }}</span>
          @elseif ($r->status === \App\Enums\RegistrationStatus::Pending)<span class="pill o">En étude</span>
          @elseif ($r->status === \App\Enums\RegistrationStatus::Rejected)<span class="pill r">Refusée</span>
          @else<span class="pill g">Confirmée</span>@endif
        </td>
        <td data-label="Inscrite le">{{ $r->created_at->format('d/m/Y') }}</td>
      </tr>
    @empty
      <tr><td colspan="8" class="muted">Aucune inscription ne correspond à ces filtres.</td></tr>
    @endforelse
    </tbody>
  </table>
  {{ $registrations->links('admin.partials.pager') }}
</div>
<script src="{{ asset('js/admin-bulk.js') }}?v=2" defer></script>
@endsection
