@extends('layouts.admin')
@section('title', 'Questions-réponses PHENIXIA')
@section('content')
<div class="page-head">
  <h1>Questions-réponses de PHENIXIA</h1>
  <a class="btn" href="{{ route('admin.chatbot.index') }}">&larr; Chatbot</a>
</div>
@if (session('status'))<div class="flash">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="flash">{{ $errors->first() }}</div>@endif
<p class="muted">PHENIXIA ne répond <b>qu’avec ces réponses</b> : sujet → sous-sujet (facultatif) → question. Elles alimentent aussi la page publique <a href="{{ route('v2.faq') }}" target="_blank" rel="noopener">FAQ</a>. Les mots-clés aident à proposer la bonne question quand quelqu’un tape un texte libre.</p>

<datalist id="faq-topics">@foreach ($topics as $t)<option value="{{ $t }}">@endforeach</datalist>
<datalist id="faq-subs">@foreach ($subs as $s)<option value="{{ $s }}">@endforeach</datalist>

<details class="card" @if ($errors->any()) open @endif style="margin-bottom:16px">
  <summary style="cursor:pointer;font-weight:700">+ Ajouter une question</summary>
  <form method="POST" action="{{ route('admin.chatbot.faqs.store') }}" class="form" style="margin-top:12px">@csrf
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
      <label>Sujet *<input name="category" list="faq-topics" required maxlength="60" value="{{ old('category') }}" placeholder="Participer"></label>
      <label>Sous-sujet<input name="subcategory" list="faq-subs" maxlength="60" value="{{ old('subcategory') }}" placeholder="S’inscrire"></label>
    </div>
    <label>Question *<input name="question" required maxlength="255" value="{{ old('question') }}"></label>
    <label>Réponse *<textarea name="answer" required maxlength="2000" rows="4">{{ old('answer') }}</textarea></label>
    <label>Mots-clés<input name="keywords" maxlength="500" value="{{ old('keywords') }}" placeholder="inscription badge qr"></label>
    <button class="btn btn-green" type="submit">Ajouter</button>
  </form>
</details>

@php($current = null)
@foreach ($faqs as $f)
  @if ($current !== ($f->category ?: '—'))
    @php($current = $f->category ?: '—')
    <h2 style="margin-top:22px">{{ $current }}</h2>
  @endif
  <details class="card" style="margin-bottom:8px;{{ $f->active ? '' : 'opacity:.55' }}">
    <summary style="cursor:pointer">@if ($f->subcategory)<span class="badge">{{ $f->subcategory }}</span> @endif<b>{{ $f->question }}</b>
      <span class="muted" style="font-size:.8rem"> · {{ $f->hits }} vue(s) · 👍 {{ $f->helpful_yes }} · 👎 {{ $f->helpful_no }}@unless ($f->active) · masquée @endunless</span></summary>
    <form method="POST" action="{{ route('admin.chatbot.faqs.update', $f->id) }}" class="form" style="margin-top:10px">@csrf @method('PUT')
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
        <label>Sujet *<input name="category" list="faq-topics" required maxlength="60" value="{{ $f->category }}"></label>
        <label>Sous-sujet<input name="subcategory" list="faq-subs" maxlength="60" value="{{ $f->subcategory }}"></label>
      </div>
      <label>Question *<input name="question" required maxlength="255" value="{{ $f->question }}"></label>
      <label>Réponse *<textarea name="answer" required maxlength="2000" rows="4">{{ $f->answer }}</textarea></label>
      <label>Mots-clés<input name="keywords" maxlength="500" value="{{ $f->keywords }}"></label>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button class="btn btn-green" type="submit">Enregistrer</button>
        <button class="btn" type="submit" form="faq-toggle-{{ $f->id }}">{{ $f->active ? 'Masquer' : 'Réactiver' }}</button>
      </div>
    </form>
    <form id="faq-toggle-{{ $f->id }}" method="POST" action="{{ route('admin.chatbot.faqs.toggle', $f->id) }}">@csrf</form>
  </details>
@endforeach
@endsection
