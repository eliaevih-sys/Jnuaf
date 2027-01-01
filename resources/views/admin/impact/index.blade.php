@extends('layouts.admin')
@section('title', 'Chiffres d’impact')

@section('content')
<div class="page-head"><div><h1>📊 Chiffres d’impact</h1><p class="muted" style="margin:0">Affichés sur l’accueil et la page Impact. Règle : <b>aucun chiffre sans source ni date de vérification</b>. Rien n’est public tant que « Publier » n’est pas coché.</p></div>
  <a class="btn ghost" href="{{ route('admin.pages.index') }}">Page « Impact » : afficher / masquer</a></div>

<div class="card" style="margin-bottom:16px">
  <h2 style="margin-top:0">Ajouter un chiffre</h2>
  <form class="form" method="POST" action="{{ route('admin.impact.store') }}">@csrf
    @include('admin.impact._fields', ['f' => null])
    <button class="btn" type="submit">Ajouter</button>
  </form>
</div>

<div class="card tbl"><table class="stack">
  <thead><tr><th></th><th>Chiffre</th><th>Période</th><th>Source</th><th>Vérifié le</th><th>État</th><th></th></tr></thead>
  <tbody>
  @forelse ($figures as $f)
    <tr>
      <td>{{ $f->icon }}</td>
      <td class="lead"><b style="font-size:1.2rem">{{ $f->value }}</b> {{ $f->label }}</td>
      <td data-label="Période">{{ $f->period }}</td>
      <td data-label="Source">{{ $f->source }}</td>
      <td data-label="Vérifié le">{{ $f->verified_at?->format('d/m/Y') }}@if ($f->verified_at && $f->verified_at->lt(now()->subMonths(12))) <span class="pill o" title="Plus d’un an : à revérifier">ancien</span>@endif</td>
      <td data-label="État">@if ($f->is_published)<span class="pill g">Publié</span>@else<span class="pill">Brouillon</span>@endif</td>
      <td><details><summary class="btn sm ghost">Modifier</summary>
        <form class="form" method="POST" action="{{ route('admin.impact.update', $f) }}" style="margin-top:8px">@csrf @method('PUT')
          @include('admin.impact._fields', ['f' => $f])
          <button class="btn sm" type="submit">Enregistrer</button>
        </form>
        <form method="POST" action="{{ route('admin.impact.destroy', $f) }}" data-confirm="Supprimer ce chiffre ?" style="margin-top:6px">@csrf @method('DELETE')<button class="btn sm danger" type="submit">Supprimer</button></form>
      </details></td>
    </tr>
  @empty
    <tr><td colspan="7" class="muted">Aucun chiffre. Ajoutez seulement des chiffres vérifiés (ex. « 300+ participantes · Paris-Vélizy 2026 · source : pointage des badges »).</td></tr>
  @endforelse
  </tbody>
</table></div>
@endsection
