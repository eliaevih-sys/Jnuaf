@extends('layouts.admin')



@section('title', 'Chatbot')



@section('content')



<div class="page-head">

  <h1>Chatbot</h1>
  <a class="btn btn-green" href="{{ route('admin.chatbot.faqs') }}">Questions-réponses de PHENIXIA</a>
  <a class="btn" href="{{ route('admin.chatbot.sources') }}">Documents et liens appris (PDF, pages, articles)</a>

  <form method="POST" action="{{ route('admin.chatbot.toggle') }}" style="display:inline">@csrf

    @if ($stats['enabled'])<button type="submit" class="btn">D&eacute;sactiver le chatbot</button>@else<button type="submit" class="btn btn-green">Activer le chatbot</button>@endif

  </form>

</div>




@if ($errors->any())<div class="flash">{{ $errors->first() }}</div>@endif



<p>&Eacute;tat : @if ($stats['enabled'])<strong>actif</strong> (visible par les visiteuses)@else<strong>d&eacute;sactiv&eacute;</strong> (la bulle est masqu&eacute;e)@endif &middot; {{ $stats['faqs'] }} questions dans la base de connaissances.</p>



<div style="display:flex;flex-wrap:wrap;gap:12px;margin-bottom:16px">

  <div class="card" style="flex:1 1 150px"><div style="font-size:28px;font-weight:bold">{{ $stats['conv7'] }}</div><div>Conversations (7 jours)</div></div>

  <div class="card" style="flex:1 1 150px"><div style="font-size:28px;font-weight:bold">{{ $stats['conv30'] }}</div><div>Conversations (30 jours)</div></div>

  <div class="card" style="flex:1 1 150px"><div style="font-size:28px;font-weight:bold">{{ $stats['questions30'] }}</div><div>Questions pos&eacute;es (30 jours)</div></div>

  <div class="card" style="flex:1 1 150px"><div style="font-size:28px;font-weight:bold">{{ $stats['rate'] === null ? '-' : $stats['rate'].' %' }}</div><div>Taux de r&eacute;ponse</div></div>

  <div class="card" style="flex:1 1 150px"><div style="font-size:28px;font-weight:bold">{{ $stats['helpful'] === null ? '-' : $stats['helpful'].' %' }}</div><div>R&eacute;ponses jug&eacute;es utiles</div></div>

  <div class="card" style="flex:1 1 150px"><div style="font-size:28px;font-weight:bold">{{ $stats['open'] }}</div><div>Questions sans r&eacute;ponse</div></div>

  <div class="card" style="flex:1 1 150px"><div style="font-size:28px;font-weight:bold">{{ $stats['learned'] }}</div><div>R&eacute;ponses apprises</div></div>

  <div class="card" style="flex:1 1 150px"><div style="font-size:28px;font-weight:bold">{{ $stats['waiting'] }}</div><div>Demandes en attente</div></div>

</div>



<h2>Demandes en attente d'une &eacute;quipe</h2>

<div class="card">

  <table>

    <thead><tr><th>R&eacute;f.</th><th>Pr&eacute;nom</th><th>&Eacute;quipe</th><th>E-mail</th><th>T&eacute;l&eacute;phone</th><th>Depuis</th><th>Action</th></tr></thead>

    <tbody>

    @forelse ($requests as $r)

      <tr>

        <td>{{ $r->code }}</td>

        <td>{{ $r->first_name }}</td>

        <td>{{ $teams[$r->team] ?? $r->team }}</td>

        <td>{{ $r->email ?: '-' }}</td>

        <td>{{ $r->phone ?: '-' }}</td>

        <td>{{ $r->waiting_since ? \Illuminate\Support\Carbon::parse($r->waiting_since)->format('d/m/Y H:i') : '-' }}</td>

        <td><form method="POST" action="{{ route('admin.chatbot.close', $r->id) }}">@csrf<button type="submit" class="btn">Marquer comme trait&eacute;e</button></form></td>

      </tr>

    @empty

      <tr><td colspan="7">Aucune demande en attente.</td></tr>

    @endforelse

    </tbody>

  </table>

</div>



<h2>Questions sans r&eacute;ponse : apprendre au chatbot</h2>

<p class="muted" style="margin-top:-6px">Le chatbot relit aussi chaque heure les pages publiques du site et les articles du blog : beaucoup de questions trouvent désormais leur réponse sans intervention. Les questions trop courtes ou sans sens (« ok », un prénom) peuvent être ignorées.</p>
<div class="cb-grid">
@forelse ($unanswered as $u)
  <div class="card cb-q">
    <p class="cb-q-head"><strong>{{ \Illuminate\Support\Str::limit($u->sample ?: $u->normalized, 90) }}</strong><small>{{ $u->occurrences }} fois · {{ $u->last_seen_at ? \Illuminate\Support\Carbon::parse($u->last_seen_at)->format('d/m H:i') : '-' }}</small></p>
    <details>
      <summary class="btn sm">Répondre</summary>
      <form method="POST" action="{{ route('admin.chatbot.answer', $u->id) }}" class="cb-form">
        @csrf
        <input type="text" name="question" value="{{ $u->sample }}" required maxlength="255" aria-label="Question à enregistrer">
        <textarea name="answer" rows="3" required maxlength="2000" placeholder="Réponse" aria-label="Réponse"></textarea>
        <input type="text" name="keywords" maxlength="500" placeholder="Mots-clés (facultatif)" aria-label="Mots-clés">
        <input type="text" name="category" maxlength="60" placeholder="Catégorie (facultatif)" aria-label="Catégorie">
        <button class="btn sm" type="submit">Répondre et apprendre</button>
      </form>
    </details>
    <form method="POST" action="{{ route('admin.chatbot.ignore', $u->id) }}">@csrf<button class="btn sm ghost" type="submit">Ignorer</button></form>
  </div>
@empty
  <div class="card"><p>Aucune question en attente.</p></div>
@endforelse
</div>
<style>
.cb-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px;align-items:start}
.cb-q{margin:0;display:grid;gap:8px}
.cb-q-head{margin:0;display:grid;gap:2px}
.cb-q-head small{opacity:.7}
.cb-q details[open]{grid-column:1/-1}
.cb-form{display:grid;gap:6px;margin-top:8px}
.cb-q>form,.cb-q details{display:inline-block}
</style>



<h2>Questions les plus consult&eacute;es</h2>

<div class="card">

  <table>

    <thead><tr><th>Question</th><th>Consultations</th><th>Utile</th><th>Pas utile</th></tr></thead>

    <tbody>

    @foreach ($top as $t)

      <tr><td>{{ $t->question }}</td><td>{{ $t->hits }}</td><td>{{ $t->helpful_yes }}</td><td>{{ $t->helpful_no }}</td></tr>

    @endforeach

    </tbody>

  </table>

</div>



@endsection

