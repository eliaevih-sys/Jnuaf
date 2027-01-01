@extends('layouts.admin')
@section('title', 'Nouveau courrier')
@section('content')
<div class="top"><div><h1>Nouveau courrier</h1><p class="muted" style="margin:0">Choisissez le type de courrier et le destinataire : l’e-mail et la lettre sont pré-rédigés @if ($country) pour {{ $country }}@endif, vous pourrez tout relire et modifier avant l’aperçu.</p></div></div>
<form class="card" method="POST" action="{{ route('admin.letters.store') }}" style="display:grid;gap:14px;max-width:760px">
  @csrf
  @if ($prospect)<input type="hidden" name="prospect_id" value="{{ $prospect->id }}"><p class="muted" style="margin:0">Courrier lié à la fiche de prospection <b>{{ $prospect->company }}</b> : elle sera mise à jour à l’envoi.</p>@endif
  @if ($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif
  <div class="filters">
    <label style="flex:1 1 200px">Type de courrier<select name="kind" id="lt-kind">@foreach (\App\Models\Letter::KINDS as $k => $l)<option value="{{ $k }}" @selected(old('kind', $prospect ? 'demande' : null) === $k)>{{ $l }}</option>@endforeach</select></label>
    <label style="flex:1 1 200px" id="lt-type">Nature de la demande<select name="request_type"><option value="">Choisir…</option>@foreach (\App\Models\Letter::REQUEST_TYPES as $k => $l)<option value="{{ $k }}" @selected(old('request_type') === $k)>{{ $l }}</option>@endforeach</select></label>
    <label style="flex:1 1 200px">Destinataire<select name="audience">@foreach (\App\Models\Letter::AUDIENCES as $k => $l)<option value="{{ $k }}" @selected(old('audience') === $k)>{{ $l }}</option>@endforeach</select></label>
    @if (! $country)<label style="flex:1 1 160px">Pays (admin)<select name="country">@foreach (config('jnuaf.committee.countries') as $c)<option @selected(old('country') === $c)>{{ $c }}</option>@endforeach</select></label>@endif
  </div>
  <div class="filters">
    <label style="flex:0 1 140px">Civilité<select name="civility"><option value="">—</option>@foreach (['Madame', 'Monsieur', 'Maître', 'Docteur', 'Professeur'] as $c)<option @selected(old('civility') === $c)>{{ $c }}</option>@endforeach</select></label>
    <label style="flex:1 1 220px">Nom et prénom du destinataire *<input name="recipient_name" value="{{ old('recipient_name', $prospect->contact_name ?? '') }}" required></label>
    <label style="flex:1 1 220px">Fonction<input name="recipient_title" value="{{ old('recipient_title') }}" placeholder="Ex. Directrice RSE"></label>
  </div>
  <div class="filters">
    <label style="flex:1 1 260px">Organisation (entreprise, institution)<input name="recipient_org" value="{{ old('recipient_org', $prospect->company ?? '') }}"></label>
    <label style="flex:1 1 260px">E-mail du destinataire *<input type="email" name="recipient_email" value="{{ old('recipient_email', $prospect->contact_email ?? '') }}" required></label>
  </div>
  <div class="filters">
    <label style="flex:1 1 300px">Thème de l’intervention (intervenant(e))<input name="topic" value="{{ old('topic') }}" placeholder="Ex. Au cœur du hardware : électronique et systèmes embarqués"></label>
    <label style="flex:1 1 200px">Montant demandé (financement, sponsoring)<input name="amount" value="{{ old('amount') }}" placeholder="Ex. 1 000 000 FCFA ou 2 000 €"></label>
  </div>
  <p><button class="btn" type="submit">Préparer le courrier</button> <a class="btn ghost" href="{{ route('admin.letters.index') }}">Annuler</a></p>
</form>
<script>
(function () { var k = document.getElementById('lt-kind'), t = document.getElementById('lt-type');
  function s() { t.style.display = k.value === 'demande' ? '' : 'none'; } k.addEventListener('change', s); s(); })();
</script>
@endsection
