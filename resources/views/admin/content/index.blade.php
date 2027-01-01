@extends('layouts.admin')
@section('title', $cfg['label'])

@section('content')
@php($pageKey = $cfg['page'])
@php($pageOn = (\Illuminate\Support\Facades\DB::table('public_pages')->where('page_key', $pageKey)->value('status') ?? 'draft') === 'published')
<div class="page-head">
  <div><h1>{{ $cfg['icon'] }} {{ $cfg['label'] }}</h1>
    <p class="muted" style="margin:0">Page publique : @if ($pageOn)<span class="pill g">en ligne</span> <a href="{{ route($cfg['route']) }}" target="_blank" rel="noopener">voir</a>@else<span class="pill">masquée (« Bientôt » dans le menu)</span> · à publier dans <a href="{{ route('admin.pages.index') }}">Pages publiques</a>@endif</p></div>
  <a class="btn" href="{{ route('admin.content.create', $type) }}">+ Ajouter</a>
</div>
<nav class="adm-tabs" aria-label="Types de contenus">
  @foreach (config('jnuaf_content') as $k => $c)<a href="{{ route('admin.content.index', $k) }}" @if ($k === $type) aria-current="page" @endif>{{ $c['icon'] }} {{ $c['label'] }}</a>@endforeach
  <a href="{{ route('admin.interventions.index') }}">🎒 Demandes d’intervention</a>
  <a href="{{ route('admin.surveys.index') }}">⭐ Satisfaction</a>
</nav>
<form class="card filters" method="GET" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
  <label style="flex:1 1 220px">Recherche<input type="search" name="q" value="{{ request('q') }}" placeholder="Titre"></label>
  <button class="btn ghost" type="submit">Filtrer</button>
</form>
<div class="card tbl"><table class="stack">
  <thead><tr><th>Titre</th><th>Catégorie</th><th>Lieu</th><th>État</th><th></th></tr></thead>
  <tbody>
  @forelse ($items as $it)
    <tr>
      <td class="lead"><a href="{{ route('admin.content.edit', [$type, $it]) }}"><b>{{ $it->title }}</b></a>@if ($it->summary)<br><small class="muted">{{ \Illuminate\Support\Str::limit($it->summary, 90) }}</small>@endif</td>
      <td data-label="Catégorie">{{ $it->category }}</td>
      <td data-label="Lieu">{{ trim($it->city.' '.$it->country) }}</td>
      <td data-label="État">@if ($it->is_published)<span class="pill g">Publié</span>@else<span class="pill">Brouillon</span>@endif</td>
      <td style="white-space:nowrap"><a class="btn sm ghost" href="{{ route('admin.content.edit', [$type, $it]) }}">Modifier</a>
        <form method="POST" action="{{ route('admin.content.destroy', [$type, $it]) }}" data-confirm="Supprimer « {{ $it->title }} » ?" style="display:inline">@csrf @method('DELETE')<button class="btn sm danger" type="submit">Supprimer</button></form></td>
    </tr>
  @empty
    <tr><td colspan="5" class="muted">Rien pour l’instant. Cliquez sur « + Ajouter ».</td></tr>
  @endforelse
  </tbody>
</table></div>
{{ $items->links('admin.partials.pager') }}

@if ($type === 'mentor')
<div class="card" style="margin-top:16px"><h2 style="margin-top:0">Demandes de mise en relation</h2>
  <p class="muted">Les e-mails des mentors ne sont jamais montrés au public : l’équipe transmet chaque demande après vérification.</p>
  <div class="tbl"><table class="stack"><thead><tr><th>Date</th><th>Mentor</th><th>Demandeur</th><th>Message</th></tr></thead><tbody>
  @forelse ($extra as $r)
    <tr><td>{{ $r->created_at->format('d/m H:i') }}</td><td>{{ $r->mentor?->title }}</td><td><b>{{ $r->name }}</b><br><a href="mailto:{{ $r->email }}">{{ $r->email }}</a> · {{ $r->profile }}</td><td>{{ \Illuminate\Support\Str::limit($r->message, 160) }}</td></tr>
  @empty
    <tr><td colspan="4" class="muted">Aucune demande.</td></tr>
  @endforelse
  </tbody></table></div>
</div>
@endif
@endsection
