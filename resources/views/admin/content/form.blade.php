@extends('layouts.admin')
@section('title', ($item->exists ? 'Modifier' : 'Ajouter').' · '.$cfg['label'])

@section('content')
<div class="page-head"><h1>{{ $cfg['icon'] }} {{ $item->exists ? 'Modifier' : 'Ajouter' }} : {{ $cfg['one'] }}</h1><a class="btn ghost" href="{{ route('admin.content.index', $type) }}">← {{ $cfg['label'] }}</a></div>
@if ($errors->any())<div class="errors">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
<div class="card">
<form class="form" method="POST" enctype="multipart/form-data" action="{{ $item->exists ? route('admin.content.update', [$type, $item]) : route('admin.content.store', $type) }}">@csrf
  @if ($item->exists) @method('PUT') @endif
  <label>{{ $type === 'mentor' ? 'Nom de la mentor' : ($type === 'story' ? 'Nom (ou prénom) de la personne' : 'Titre') }}<input name="title" value="{{ old('title', $item->title) }}" required maxlength="200"></label>
  <label>Catégorie<select name="category"><option value="">—</option>@foreach ($cfg['categories'] as $c)<option @selected(old('category', $item->category) === $c)>{{ $c }}</option>@endforeach</select></label>
  <label>Pays<input name="country" value="{{ old('country', $item->country) }}" maxlength="60"></label>
  <label>Ville<input name="city" value="{{ old('city', $item->city) }}" maxlength="80"></label>
  @foreach ($cfg['fields'] as $k => $label)
    @if (in_array($k, ['before', 'meeting', 'click', 'today'], true))
      <label>{{ $label }}<textarea name="meta[{{ $k }}]" rows="2" maxlength="2000">{{ old('meta.'.$k, $item->m($k)) }}</textarea></label>
    @else
      <label>{{ $label }}@if ($k === 'consent') <small class="muted">(obligatoire pour publier)</small>@endif<input name="meta[{{ $k }}]" value="{{ old('meta.'.$k, $item->m($k)) }}" maxlength="255" @if ($k === 'linkedin') type="url" placeholder="https://www.linkedin.com/in/…" @endif></label>
    @endif
  @endforeach
  <label>Résumé (1 à 2 phrases)<textarea name="summary" rows="2" maxlength="500">{{ old('summary', $item->summary) }}</textarea></label>
  @if (in_array($type, ['resource', 'press', 'campus'], true))<label>Texte détaillé (facultatif)<textarea name="body" rows="6">{{ old('body', $item->body) }}</textarea></label>@endif
  <label>Lien externe (facultatif)<input type="url" name="url" value="{{ old('url', $item->url) }}" maxlength="255" placeholder="https://…"></label>
  <label>Image ou photo @if ($item->image_path)<small>(actuelle : <a href="{{ $item->imageUrl() }}" target="_blank">voir</a> · <input type="checkbox" name="remove_image" value="1"> retirer)</small>@endif<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
  @if (in_array($type, ['resource', 'press', 'campus'], true))
  <label>Fichier à télécharger (PDF, DOCX, PPTX, ZIP · 15 Mo) @if ($item->file_path)<small>(fichier présent · <input type="checkbox" name="remove_file" value="1"> retirer)</small>@endif<input type="file" name="file" accept=".pdf,.docx,.pptx,.zip"></label>
  @endif
  <label>Ordre d’affichage<input type="number" name="position" min="0" max="999" value="{{ old('position', $item->position ?? 0) }}"></label>
  <label class="consent"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $item->is_published))> Publier (visible dès que la page est en ligne)</label>
  <button class="btn" type="submit">Enregistrer</button>
</form>
</div>
@endsection
