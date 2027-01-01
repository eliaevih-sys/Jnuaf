@extends('proposal.layout')

@section('title', $cfg['label'] . ' · JNUAF')

@section('content')
@php
  ob_start();
@endphp
<style>.pblock--html .ptext{max-width:none}.st-grid{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(300px,1fr))}.mt-card header{display:flex;align-items:center;gap:12px;margin-bottom:12px}.mt-card header img{width:56px;height:56px;border-radius:50%;object-fit:cover}.mt-card header div{display:grid;gap:3px}.mt-ini{display:grid;place-items:center;width:56px;height:56px;border-radius:50%;background:var(--forest);color:var(--white);font-family:var(--serif);font-size:1.5rem}.mt-ask{margin-top:12px}.mt-ask>summary{cursor:pointer}.mt-card form{margin-top:12px;display:grid;gap:10px}.mt-card form .field{display:grid;gap:4px}.mt-card form input,.mt-card form select,.mt-card form textarea{width:100%;padding:8px 10px;border:1px solid var(--line);border-radius:8px;font:inherit}.mt-card form .hp{position:absolute;left:-9999px}.mt-card form .consent{display:flex;gap:8px;font-size:.78rem}</style>
@if (session('mentor_ok'))<div class="confirm" role="status"><strong>Demande envoyée !</strong><span>L’équipe la transmet à {{ session('mentor_ok') }} et revient vers vous par e-mail.</span></div>@endif
@include('v2.partials.pf-filter', ['categories' => $categories])
<div class="pcards pcards--wide st-grid">
  @forelse ($items as $it)
    <article class="pcard pf-card mt-card" data-c="{{ $it->category }}" data-q="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($it->title.' '.$it->m('job').' '.$it->m('company').' '.$it->country.' '.$it->m('languages'))) }}" data-reveal style="--d: {{ ($loop->index % 6) * 60 }}ms">
      <header>
        @if ($it->imageUrl())<img src="{{ $it->imageUrl() }}" alt="Portrait de {{ $it->title }}" loading="lazy">@else<span class="mt-ini" aria-hidden="true">{{ mb_substr($it->title, 0, 1) }}</span>@endif
        <div>
          <b>@if ($it->m('linkedin') !== '')<a href="{{ $it->m('linkedin') }}" target="_blank" rel="noopener noreferrer">{{ $it->title }}</a>@else{{ $it->title }}@endif</b>
          <small>{{ trim($it->m('job').' · '.$it->m('company'), ' ·') }}</small>
        </div>
      </header>
      <span class="pcard__icon" aria-hidden="true">{{ $cfg['icon'] ?? '🤝' }}</span>
      <span class="pf-tag">{{ $it->category }}</span>
      @if ($it->summary)<p>{{ $it->summary }}</p>@endif
      <small class="muted">📍 {{ trim($it->city.' '.$it->country) ?: 'À distance' }}@if ($it->m('languages') !== '') · 🗣️ {{ $it->m('languages') }}@endif</small>
      <details class="mt-ask"><summary class="btn btn-orange">Demander une mise en relation</summary>
        <form method="POST" action="{{ route('mentor.contact', $it) }}" class="form-card" data-validate>@csrf
          <div class="hp" aria-hidden="true"><label>Site web <input name="website" tabindex="-1" autocomplete="off"></label></div>
          <div class="field"><label>Nom et prénom *</label><input name="name" required maxlength="120"></div>
          <div class="field"><label>E-mail *</label><input type="email" name="email" required maxlength="150"></div>
          <div class="field"><label>Je suis *</label><select name="profile" required>@foreach (['Lycéenne', 'Étudiante', 'Jeune diplômée', 'En reconversion', 'Professionnelle'] as $p)<option>{{ $p }}</option>@endforeach</select></div>
          <div class="field"><label>Ce que j’attends du mentorat *</label><textarea name="message" required minlength="20" maxlength="2000" rows="3"></textarea></div>
          <label class="consent"><input type="checkbox" name="consent" value="1" required> <span>J’accepte que l’équipe JNUAF transmette ma demande à cette mentor.</span></label>
          <button class="btn btn-orange" type="submit">Envoyer</button>
        </form></details>
    </article>
  @empty
    <p class="muted">L’annuaire des mentors ouvre bientôt.</p>
  @endforelse
</div>
@php
  $listingHtml = ob_get_clean();
@endphp

@php
  $page = [
    'eyebrow' => $cfg['label'],
    'title' => ['Trouvez', 'votre mentor'],
    'lead' => 'Des professionnel(le)s du numérique qui ont accepté d’accompagner les filles et les femmes. Votre demande est transmise par l’équipe : aucune coordonnée n’est publiée.',
    'meta' => [$items->count() . ' mentors', $categories->count() . ' domaines', 'Mise en relation par l’équipe'],
    'blocks' => [
      [
        'type' => 'text',
        'text' => ['Choisissez un profil, décrivez ce que vous attendez du mentorat et l’équipe se charge de transmettre votre demande.', 'Aucune adresse e-mail ni coordonnée personnelle n’est rendue publique sur cette page.'],
      ],
      [
        'type' => 'html',
        'eyebrow' => 'L’annuaire',
        'title' => 'Des mentors <em>à votre écoute</em>',
        'html' => $listingHtml,
      ],
    ],
    'cta' => [
      'title' => 'Envie de donner en retour ?',
      'text' => 'Rejoignez le comité d’organisation et contribuez aux programmes de la JNUAF.',
      'label' => 'Rejoindre le comité',
      'href' => route('v2.committee'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'mentors'])
@endsection
