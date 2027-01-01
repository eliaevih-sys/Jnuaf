@extends('proposal.layout')

@section('title', 'Organiser sur mon campus · JNUAF')

@section('content')
@php
  ob_start();
@endphp
<style>.pblock--html .ptext{max-width:none}.pcard{overflow-wrap:anywhere}.pcard details{font-size:.82rem}.pcard details summary{cursor:pointer;color:var(--orange-ink);font-weight:700}.pf-actions{display:flex;flex-wrap:wrap;gap:8px}.pf-body{font-size:.82rem;line-height:1.6}.form-card{display:grid;gap:14px;margin-top:18px}.form-card .row{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr))}.form-card .field{display:grid;gap:6px}.form-card input,.form-card select,.form-card textarea{width:100%;padding:10px 12px;border:1px solid var(--line);border-radius:10px;font:inherit}.form-card .hp{position:absolute;left:-9999px}.form-card .consent{display:flex;gap:8px;font-size:.8rem;line-height:1.5}.form-card .err{color:#b42318;font-size:.74rem}.form-card .invalid input,.form-card .invalid textarea{border-color:#b42318}.confirm,.alert{padding:14px 18px;border-radius:12px;margin-bottom:18px}.confirm{background:rgba(21,92,59,.1);color:var(--forest)}.alert{background:rgba(180,35,24,.1);color:#b42318}</style>
@if ($items->isNotEmpty())
  <div class="pcards pcards--{{ $items->count() > 4 ? 'dense' : 'wide' }}">
    @foreach ($items as $it)
      <article class="pcard" data-reveal style="--d: {{ ($loop->index % 6) * 60 }}ms">
        <span class="pcard__icon" aria-hidden="true">{{ $cfg['icon'] ?? '🎓' }}</span>
        <span class="pf-tag">{{ $it->category ?: 'Kit' }}</span>
        <h3>{{ $it->title }}</h3>
        @if ($it->summary)<p>{{ $it->summary }}</p>@endif
        @if ($it->body)<details><summary>Détails</summary><div class="pf-body">{!! $it->body !!}</div></details>@endif
        <div class="pf-actions">@if ($it->fileUrl())<a class="btn btn-ghost" href="{{ $it->fileUrl() }}">Télécharger</a>@endif @if ($it->url)<a class="btn btn-ghost" href="{{ $it->url }}" target="_blank" rel="noopener">Ouvrir ↗</a>@endif</div>
      </article>
    @endforeach
  </div>
@endif

<h3 id="demande" style="margin:36px 0 0;font-family:var(--serif);font-size:1.7rem;color:var(--forest)">Demander une intervention</h3>
@if (session('intervention_ok'))<div class="confirm" role="status"><strong>Merci, demande reçue pour {{ session('intervention_ok') }} !</strong><span>L’équipe de votre pays vous recontacte rapidement par e-mail.</span></div>@endif
@if ($errors->any())<div class="alert" role="alert">Votre demande n’a pas pu être envoyée. Corrigez les champs signalés.</div>@endif
<form class="form-card" method="POST" action="{{ route('intervention.store') }}" data-validate>@csrf
  <div class="hp" aria-hidden="true"><label>Site web <input name="website" tabindex="-1" autocomplete="off"></label></div>
  <div class="row">
    <div @class(['field', 'invalid' => $errors->has('school')])><label>Établissement *</label><input name="school" value="{{ old('school') }}" required maxlength="160"><span class="err">{{ $errors->first('school') }}</span></div>
    <div class="field"><label>Type *</label><select name="school_type" required>@foreach (\App\Models\InterventionRequest::TYPES as $k => $l)<option value="{{ $k }}" @selected(old('school_type') === $k)>{{ $l }}</option>@endforeach</select></div>
  </div>
  <div class="row">
    <div @class(['field', 'invalid' => $errors->has('city')])><label>Ville *</label><input name="city" value="{{ old('city') }}" required maxlength="80"></div>
    <div @class(['field', 'invalid' => $errors->has('country')])><label>Pays *</label><input name="country" value="{{ old('country') }}" required maxlength="60"></div>
  </div>
  <div class="row">
    <div @class(['field', 'invalid' => $errors->has('contact_name')])><label>Votre nom *</label><input name="contact_name" value="{{ old('contact_name') }}" required maxlength="120"><span class="err">{{ $errors->first('contact_name') }}</span></div>
    <div class="field"><label>Votre fonction</label><input name="contact_role" value="{{ old('contact_role') }}" maxlength="120" placeholder="Professeur(e), CPE, direction…"></div>
  </div>
  <div class="row">
    <div @class(['field', 'invalid' => $errors->has('email')])><label>E-mail *</label><input type="email" name="email" value="{{ old('email') }}" required maxlength="150"><span class="err">{{ $errors->first('email') }}</span></div>
    <div @class(['field', 'invalid' => $errors->has('phone')])><label>Téléphone</label><input type="tel" name="phone" value="{{ old('phone') }}" maxlength="20"></div>
  </div>
  <div class="row">
    <div class="field"><label>Nombre d’élèves concernés</label><input type="number" name="audience_size" value="{{ old('audience_size') }}" min="1" max="5000"></div>
    <div class="field"><label>Période souhaitée</label><input name="wished_period" value="{{ old('wished_period') }}" maxlength="120" placeholder="Ex. un mercredi après-midi"></div>
  </div>
  <div @class(['field', 'invalid' => $errors->has('message')])><label>Votre projet *</label><textarea name="message" rows="4" required minlength="10" maxlength="3000">{{ old('message') }}</textarea><span class="err">{{ $errors->first('message') }}</span></div>
  <label class="consent"><input type="checkbox" name="consent" value="1" required> <span>J’accepte que ces informations soient utilisées par la JNUAF pour répondre à ma demande.</span></label>
  <button class="btn btn-orange" type="submit">Envoyer la demande</button>
</form>
@php
  $campusHtml = ob_get_clean();
@endphp

@php
  $page = [
    'eyebrow' => 'Tournée du Numérique',
    'title' => ['Accueillir la JNUAF', 'dans votre établissement'],
    'lead' => 'Collège, lycée, université, centre de formation : nous venons présenter les métiers du numérique, l’IA et la cybersécurité, avec des femmes qui les exercent.',
    'meta' => [$items->count() . ' ressources', 'Sur demande', 'Afrique · Europe'],
    'blocks' => [
      [
        'type' => 'text',
        'text' => ['La Tournée du Numérique se déroule toute l’année dans les établissements qui souhaitent accueillir une intervention.', 'Téléchargez le kit, puis envoyez votre demande : l’équipe de votre pays vous recontacte.'],
      ],
      [
        'type' => 'html',
        'eyebrow' => 'Kit et formulaires',
        'title' => 'Organiser une intervention <em>sur mon campus</em>',
        'html' => $campusHtml,
      ],
    ],
    'cta' => [
      'title' => 'Voir les prochaines étapes',
      'text' => 'La Tournée du Numérique passe dans plusieurs villes en Afrique et en Europe.',
      'label' => 'Consulter l’agenda',
      'href' => route('v2.agenda'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'campus'])
@endsection
