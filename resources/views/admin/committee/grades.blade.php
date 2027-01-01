@extends('layouts.admin')
@section('title', "Grades du comit\u{e9}")
@section('content')
@include('admin.partials.tabs', ['tabs' => [['admin.committee.index', 'admin.committee.*', 'Candidatures'], ['admin.grades.index', 'admin.grades.*', 'Grades & page Équipe']]])
  @include('admin.committee.invite-block')
<div class="top"><div><h1>Grades du comit&eacute;</h1><p class="muted" style="margin:0">Toutes les personnes : candidatures (et leur compte) puis comptes sans candidature. Cochez des lignes pour agir en une fois. Un changement de grade met &agrave; jour le r&ocirc;le et le p&eacute;rim&egrave;tre du compte.</p><p class="muted" style="margin:6px 0 0"><b>Page &Eacute;quipe :</b> le grade d&eacute;cide de la section (Comit&eacute; de direction ; Responsable pays ou ville, qui prime sur le p&ocirc;le ; sinon le p&ocirc;le), le p&ocirc;le et la ville compl&egrave;tent la fiche. La colonne &laquo; Page &Eacute;quipe &raquo; montre le r&eacute;sultat.</p></div><a class="btn ghost" href="{{ route('admin.committee.index') }}">Candidatures</a></div>
@if (session('status'))<div class="card"><p>{{ session('status') }}</p></div>@endif
@if ($errors->any())<div class="card"><p>{{ $errors->first() }}</p></div>@endif

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:16px">
  @foreach ($stats as $label => $n)<div class="card"><div style="font-size:26px;font-weight:700">{{ $n }}</div><div class="muted">{{ $label }}</div></div>@endforeach
</div>

<form class="card filters" method="GET">
  <label style="flex:1 1 150px">Statut des candidatures<select name="status"><option value="">Tous</option>@foreach ($statuses as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach</select></label>
  <button class="btn" type="submit">Filtrer</button>
</form>

<form id="bulk-form" method="POST" action="{{ route('admin.grades.bulk') }}" data-bulk-max="50" class="card" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding:10px 14px;position:sticky;top:0;z-index:5">
  @csrf
  <span class="muted"><strong id="bulk-count">0</strong> s&eacute;lection</span>
  <select name="grade" aria-label="Grade"><option value="">Grade&hellip;</option>@foreach ($grades as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
  <select name="territory_id" aria-label="Ville"><option value="">Ville&hellip;</option>@foreach ($cities as $id => $city)<option value="{{ $id }}">{{ $city }}</option>@endforeach</select>
  <button class="btn sm" type="submit" name="action" value="set_grade" data-bulk-confirm="Appliquer ce grade (et la ville si choisie) à {n} ligne(s) ?" disabled>Appliquer le grade</button>
  <button class="btn sm ghost" type="submit" name="action" value="set_city" data-bulk-confirm="Appliquer cette ville à {n} ligne(s) ?" disabled>Appliquer la ville</button>
  <button class="btn sm o" type="submit" name="action" value="create_accounts" data-bulk-confirm="Créer les comptes de {n} ligne(s) ? Une invitation est envoyée à chaque nouveau compte ; une adresse déjà utilisée est fusionnée avec le compte existant." disabled>Créer les comptes</button>
  <button class="btn sm ghost" type="submit" name="action" value="request_consent" data-bulk-confirm="Envoyer la demande d’accord (page Équipe) à {n} personne(s) ?" disabled>Demander l&rsquo;accord</button>
  <button class="btn sm ghost" type="submit" name="action" value="request_photo" data-bulk-confirm="Envoyer une demande de photo à {n} personne(s) ?" disabled>Demander la photo</button>
  <button class="btn sm ghost" type="submit" name="action" value="request_linkedin" data-bulk-confirm="Envoyer la demande de lien LinkedIn à {n} personne(s) ? (ignoré pour celles qui l’ont déjà)" disabled>Demander le LinkedIn</button>
</form>

<div class="card tbl" style="margin-bottom:16px">
  <h2>Candidatures</h2>
  <table class="stack">
    <thead><tr><th><input type="checkbox" id="bulk-all" aria-label="Tout s&eacute;lectionner"></th><th>Photo</th><th>Personne</th><th>Localit&eacute;</th><th>Statut</th><th>Grade</th><th>Compte</th><th>Page &Eacute;quipe</th></tr></thead>
    <tbody>
    @forelse ($applications as $a)
      @php($ok = $a->status->value === 'accepted')
      @php($acct = $accounts[$a->id] ?? null)
      <tr>
        <td data-label=""><input type="checkbox" class="bulk-item" name="ids[]" value="a:{{ $a->id }}" form="bulk-form" aria-label="S&eacute;lectionner"></td>
        <td data-label="Photo">@if ($a->photo_path)<img src="{{ route('admin.committee.photo', $a).'?v='.substr(md5((string) $a->photo_path), 0, 8) }}" alt="Photo de {{ $a->full_name }}" width="48" height="60" loading="lazy" style="object-fit:cover;border-radius:6px">@else<span class="muted">Sans photo</span>@endif</td>
        <td class="lead"><a href="{{ route('admin.committee.show', $a) }}"><b>{{ $a->full_name }}</b></a><br><span class="muted">{{ $a->email }}</span><br><span class="muted">{{ $a->pole }}</span></td>
        <td data-label="Localit&eacute;">{{ $cities[$a->territory_id] ?? "Non d\u{e9}finie" }}<br><span class="muted">{{ $a->country }}</span></td>
        <td data-label="Statut">{{ $a->status->label() }}</td>
        <td data-label="Grade">
          <span class="muted">{{ $grades[$a->grade] ?? $a->grade }}</span>
          @if ($ok)
          <form method="POST" action="{{ route('admin.grades.update', $a) }}" style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px">
            @csrf @method('PATCH')
            <select name="territory_id"><option value="">Aucune ville (pays entier ou Bureau)</option>@foreach ($cities as $id => $city)<option value="{{ $id }}" @selected((int) $a->territory_id === (int) $id)>{{ $city }}</option>@endforeach</select>
            <select name="country" aria-label="Pays"><option value="">Pays…</option>@foreach (config('jnuaf.committee.countries') as $c)<option @selected($a->country === $c)>{{ $c }}</option>@endforeach</select>
            <select name="assigned_pole" aria-label="Pôle"><option value="">Pôle&hellip;</option>@foreach ($poleOptions as $p)<option @selected(($a->assigned_pole ?: $a->pole) === $p)>{{ $p }}</option>@endforeach</select>
            <input name="linkedin" value="{{ $a->linkedin }}" maxlength="255" placeholder="Lien LinkedIn" aria-label="LinkedIn">
            <select name="grade" aria-label="Grade">@foreach ($grades as $k => $l)<option value="{{ $k }}" @selected($a->grade === $k)>{{ $l }}</option>@endforeach</select>
            <button class="btn sm" type="submit">Enregistrer</button>
          </form>
          @endif
        </td>
        <td data-label="Compte">
          @if ($acct)
            {{ $acct->suspended_at ? 'Suspendu' : ($acct->must_change_password ? 'Invitation en attente' : 'Actif') }}<br>
            <span class="muted">{{ $acct->role->label() }} &middot; {{ $acct->avatar_path ? 'photo' : 'sans photo' }} &middot; {{ $acct->last_login_at?->format('d/m/Y') ?? 'jamais connecté' }}</span>
          @elseif ($ok)
            <span class="muted">Pas encore de compte</span>
          @else
            <span class="muted">—</span>
          @endif
        </td>
        <td data-label="Page &Eacute;quipe">@include('admin.committee._team-preview', ['p' => $preview['a:'.$a->id] ?? null, 'consent' => (bool) $a->photo_public_consent_at, 'photo' => (bool) $a->photo_path, 'ok' => $ok])</td>
      </tr>
    @empty
      <tr><td colspan="8" class="muted">Aucune candidature.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>

<div class="card tbl">
  <h2>Comptes sans candidature <span class="muted" style="font-weight:normal">(comité de direction, comptes invités)</span></h2>
  <table class="stack">
    <thead><tr><th></th><th>Personne</th><th>R&ocirc;le</th><th>Ville et p&ocirc;le affich&eacute;s</th><th>&Eacute;tat</th><th>Photo</th><th>Page &Eacute;quipe</th><th>Derni&egrave;re connexion</th></tr></thead>
    <tbody>
    @forelse ($others as $u)
      <tr>
        <td data-label=""><input type="checkbox" class="bulk-item" name="ids[]" value="u:{{ $u->id }}" form="bulk-form" aria-label="S&eacute;lectionner"></td>
        <td class="lead">{{ $u->name }}<br><span class="muted">{{ $u->email }}</span></td>
        <td data-label="R&ocirc;le">{{ $u->role->label() }}</td>
        <td data-label="Ville et p&ocirc;le">
          <form method="POST" action="{{ route('admin.grades.account-profile', $u) }}" style="display:flex;gap:6px;flex-wrap:wrap">
            @csrf @method('PATCH')
            @if ($u->isAdmin())
              <select name="territory_id" aria-label="Ville"><option value="">Global / Bureau</option>@foreach ($cities as $id => $city)<option value="{{ $id }}" @selected((int) $u->territory_id === (int) $id)>{{ $city }}</option>@endforeach</select>
            @else
              <span class="muted" title="Fixe les droits du compte : se modifie dans « Comptes »">{{ $cities[$u->territory_id] ?? 'Aucune ville' }}</span>
            @endif
            <select name="team_country" aria-label="Pays"><option value="">Pays…</option>@foreach (config('jnuaf.committee.countries') as $c)<option @selected($u->team_country === $c)>{{ $c }}</option>@endforeach</select>
            <select name="team_grade" aria-label="Grade (page Équipe)"><option value="">Grade : automatique</option>@foreach ($grades as $k => $l)<option value="{{ $k }}" @selected($u->team_grade === $k)>{{ $l }}</option>@endforeach</select>
            <select name="team_pole_group" aria-label="Pôle"><option value="">Pôle&hellip;</option>@foreach ($poleOptions as $p)<option @selected($u->team_pole_group === $p)>{{ $p }}</option>@endforeach</select>
            <input name="team_pole" value="{{ $u->team_pole }}" maxlength="120" placeholder="Fonction (ex. Président JNUAF Europe)" aria-label="Fonction affichée" title="Affichée pour le Comité de direction">
            <input name="linkedin" value="{{ $u->linkedin }}" maxlength="255" placeholder="Lien LinkedIn" aria-label="LinkedIn">
            <button class="btn sm" type="submit">Enregistrer</button>
          </form>
        </td>
        <td data-label="&Eacute;tat">{{ $u->suspended_at ? 'Suspendu' : ($u->must_change_password ? 'Invitation en attente' : 'Actif') }}</td>
        <td data-label="Photo">{{ $u->avatar_path ? 'Oui' : 'Non' }}</td>
        <td data-label="Page &Eacute;quipe">@include('admin.committee._team-preview', ['p' => $preview['u:'.$u->id] ?? null, 'consent' => (bool) $u->team_public_consent_at, 'photo' => (bool) $u->avatar_path, 'ok' => ! $u->suspended_at])</td>
        <td data-label="Derni&egrave;re connexion">{{ $u->last_login_at?->format('d/m/Y H:i') ?? 'jamais' }}</td>
      </tr>
    @empty
      <tr><td colspan="8" class="muted">Aucun compte sans candidature.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
<script src="{{ asset('js/admin-bulk.js') }}?v=3" defer></script>
@endsection
