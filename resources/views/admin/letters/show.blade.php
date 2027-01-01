@extends('layouts.admin')
@section('title', 'Courrier')
@section('content')
<div class="top"><div><h1>{{ $letter->subject }}</h1><p class="muted" style="margin:0">{{ \App\Models\Letter::KINDS[$letter->kind] }}@if ($letter->request_type) · {{ \App\Models\Letter::REQUEST_TYPES[$letter->request_type] }}@endif · {{ $letter->country }} · à {{ $letter->recipient_email }} · <span class="badge">{{ \App\Models\Letter::STATUSES[$letter->status] }}</span></p></div>
  <a class="btn ghost" href="{{ route('admin.letters.index') }}">&larr; Courriers</a></div>
@if (session('status'))<div class="card"><p>{{ session('status') }}</p></div>@endif
@if ($errors->any())<div class="card"><p class="alert">{{ $errors->first() }}</p></div>@endif
@if ($letter->review_note)<div class="card"><p><b>Remarque du responsable :</b> {{ $letter->review_note }}</p></div>@endif
@if ($letter->status === 'failed' && $letter->error)<div class="card"><p><b>Dernier échec :</b> {{ $letter->error }}</p></div>@endif

<div class="letter-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:16px;align-items:start">
  <form class="card" method="POST" action="{{ route('admin.letters.update', $letter) }}" enctype="multipart/form-data" style="display:grid;gap:12px">
    @csrf @method('PUT')
    <h2 style="margin:0">Texte</h2>
    <label>Objet<input name="subject" value="{{ old('subject', $letter->subject) }}" @disabled(! $canEdit) required></label>
    <label>Formule d’appel (ex. Monsieur le Maire, Madame la Directrice)<input name="salutation" value="{{ old('salutation', $letter->salutation()) }}" @disabled(! $canEdit) required></label>
    <label>Mention « Pièce(s) jointe(s) » dans la lettre<input name="attachments_note" value="{{ old('attachments_note', $letter->attachments_note) }}" @disabled(! $canEdit) placeholder="Ex. Fiche du projet, Plan de communication"></label>
    <label>E-mail (corps)<textarea name="mail_body" rows="7" @disabled(! $canEdit) required>{{ old('mail_body', $letter->mail_body) }}</textarea></label>
    <label>Lettre PDF (paragraphes séparés par une ligne vide)<textarea name="letter_body" rows="14" @disabled(! $canEdit) required>{{ old('letter_body', $letter->letter_body) }}</textarea></label>
    <div>
      <p style="margin:0 0 6px"><b>Fichiers joints à l’e-mail</b> (PDF, 3 au maximum, 5 Mo chacun) — en plus de la lettre :</p>
      @forelse ((array) ($letter->files ?? []) as $stored => $name)
        <label style="display:flex;gap:8px;align-items:center">@if ($canEdit)<input type="checkbox" name="remove[]" value="{{ $stored }}"> Retirer —@endif {{ $name }}</label>
      @empty
        <p class="muted" style="margin:0">Aucun fichier joint (par exemple : fiche du projet, plan de communication, budget).</p>
      @endforelse
      @if ($canEdit)<input type="file" name="uploads[]" accept="application/pdf" multiple style="margin-top:8px">@endif
    </div>
    @if ($canEdit)<p><button class="btn" type="submit">Enregistrer</button></p>@endif
  </form>
  <div class="card" style="display:grid;gap:12px">
    <h2 style="margin:0">Aperçu</h2>
    <div style="background:var(--bg,#f6f8f6);border-radius:10px;padding:12px;font-size:.9rem;white-space:pre-line"><b>Objet : {{ $letter->subject }}</b>

{{ $letter->salutation() }},

{{ $letter->mail_body }}

Bien cordialement,
{{ $sign['author'] }} — {{ $sign['role'] }}
<span class="muted">Pièces jointes : lettre PDF @foreach ((array) ($letter->files ?? []) as $name) · {{ $name }} @endforeach</span></div>
    <iframe src="{{ route('admin.letters.preview', $letter) }}" title="Aperçu de la lettre PDF" style="width:100%;height:520px;border:1px solid #ddd;border-radius:10px"></iframe>
    <p><a href="{{ route('admin.letters.preview', $letter) }}" target="_blank" rel="noopener">Ouvrir le PDF dans un nouvel onglet</a></p>
    <div style="display:flex;flex-wrap:wrap;gap:8px">
      @if ($canEdit && ! $isLead)
        <form method="POST" action="{{ route('admin.letters.submit', $letter) }}">@csrf<button class="btn" type="submit">Soumettre pour validation</button></form>
      @endif
      @if ($isLead && in_array($letter->status, ['draft', 'pending', 'failed'], true))
        <form method="POST" action="{{ route('admin.letters.send', $letter) }}" data-confirm="Envoyer ce courrier à {{ $letter->recipient_email }} ?">@csrf<button class="btn" type="submit">Valider et envoyer</button></form>
      @endif
      @if ($canEdit)
        <form method="POST" action="{{ route('admin.letters.destroy', $letter) }}" data-confirm="Supprimer ce brouillon ?">@csrf @method('DELETE')<button class="btn ghost" type="submit">Supprimer le brouillon</button></form>
      @endif
    </div>
    @if ($isLead && $letter->status === 'pending')
      <form method="POST" action="{{ route('admin.letters.reject', $letter) }}" style="display:grid;gap:8px">@csrf
        <label>Renvoyer à l’auteur avec une remarque<input name="review_note" maxlength="500" required placeholder="Ex. préciser le montant demandé"></label>
        <button class="btn ghost" type="submit">Renvoyer pour correction</button></form>
    @endif
  </div>
</div>
@endsection
