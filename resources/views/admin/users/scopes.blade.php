@extends('layouts.admin')
@section('title', 'Périmètre du compte')
@section('content')
<div class="top">
  <div>
    <h1>Périmètre de {{ $target->name }}</h1>
    <p class="muted" style="margin:0">{{ $target->role->label() }} &middot; ville de rattachement : {{ $target->territory?->city ?? 'aucune' }}</p>
  </div>
  <a class="btn ghost" href="{{ route('admin.users.index') }}">Comptes</a>
</div>
@if (session('status'))<div class="card"><p>{{ session('status') }}</p></div>@endif
@if ($errors->any())<div class="card"><p>{{ $errors->first() }}</p></div>@endif

<div class="card tbl" style="margin-bottom:16px">
  <h2>Périmètres actuels</h2>
  <p class="muted">La ville de rattachement est toujours incluse. Un périmètre élargi ne s'applique qu'aux coordinations ; un membre reste limité à sa ville.</p>
  <table class="stack">
    <thead><tr><th>Périmètre</th><th>Origine</th><th></th></tr></thead>
    <tbody>
    @forelse ($scopes as $s)
      <tr>
        <td class="lead">{{ $s->label }}</td>
        <td data-label="Origine">{{ $s->source === 'committee' ? 'Grade du comité' : 'Ajout manuel' }}</td>
        <td>@if ($s->source !== 'committee')
          <form class="inline" method="POST" action="{{ route('admin.users.scopes.destroy', [$target, $s->id]) }}" data-confirm="Retirer ce périmètre ? La validation du super admin est requise.">@csrf @method('DELETE')<button class="btn danger sm">Retirer</button></form>
        @endif</td>
      </tr>
    @empty
      <tr><td colspan="3" class="muted">Aucun périmètre supplémentaire.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>

@if (! $target->isAdmin())
<div class="card">
  <h2>Ajouter un périmètre</h2>
  <p class="muted">Exemple : responsable du pôle Afrique → « Continent : Afrique ». L'ajout est soumis à la validation du super admin.</p>
  <form class="form" method="POST" action="{{ route('admin.users.scopes.store', $target) }}">
    @csrf
    <div class="row">
      <label>Type
        <select name="scope_type" id="scope-type" required>
          <option value="city">Ville</option>
          <option value="country">Pays</option>
          <option value="continent">Continent</option>
          <option value="global">Global (tous les territoires)</option>
        </select>
      </label>
      <label>Valeur
        <select name="scope_value" id="scope-value">
          <optgroup label="Villes" data-type="city">@foreach ($territories as $t)<option value="{{ $t->id }}">{{ $t->city }} ({{ $t->country }})</option>@endforeach</optgroup>
          <optgroup label="Pays" data-type="country">@foreach ($countries as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach</optgroup>
          <optgroup label="Continents" data-type="continent">@foreach ($continents as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach</optgroup>
        </select>
      </label>
    </div>
    <button class="btn">Ajouter</button>
  </form>
</div>
<script>
(function () {
  var type = document.getElementById('scope-type'), value = document.getElementById('scope-value');
  if (!type || !value) return;
  function sync() {
    var groups = value.querySelectorAll('optgroup'), first = null;
    groups.forEach(function (g) {
      var on = g.getAttribute('data-type') === type.value;
      g.hidden = !on;
      g.querySelectorAll('option').forEach(function (o) { o.disabled = !on; if (on && !first) first = o; });
    });
    value.disabled = type.value === 'global';
    if (first) value.value = first.value;
  }
  type.addEventListener('change', sync);
  sync();
})();
</script>
@endif
@endsection
