@extends('layouts.admin')
@section('title', 'Drive')
@section('content')
<div class="top"><div><h1>Drive</h1><p class="muted" style="margin:0">
  @if ($space === 'perso')Vos fichiers personnels : vous seul·e les voyez.
  @elseif ($space === 'pays')Partagé par les membres du comité de : <b>{{ $country }}</b> (invisible des autres pays).
  @else Partagé par tout le comité JNUAF. @if (! $canWrite)Lecture seule : le Bureau, les responsables et les coordinations y déposent les documents. @endif @endif
  · {{ number_format($used / 1048576, 1, ',', ' ') }} Mo utilisés sur {{ number_format($quota / 1048576, 0, ',', ' ') }} Mo</p></div></div>
<p>@foreach (\App\Models\DriveFile::SPACES as $k => $l)<a class="btn sm {{ $space === $k ? '' : 'ghost' }}" href="{{ route('admin.drive.index', ['espace' => $k] + ($allCountries && $k === 'pays' ? ['pays' => $country] : [])) }}">{{ $l }}</a> @endforeach</p>
@if ($allCountries && $space === 'pays')
<form method="GET" class="card filters"><input type="hidden" name="espace" value="pays"><label style="flex:0 1 220px">Pays<select name="pays" onchange="this.form.submit()">@foreach (config('jnuaf.committee.countries') as $c)<option @selected($c === $country)>{{ $c }}</option>@endforeach</select></label></form>
@endif
@if (session('status'))<div class="card"><p>{{ session('status') }}</p></div>@endif
@if ($errors->any())<div class="card"><p class="alert">{{ $errors->first() }}</p></div>@endif
@if ($canWrite)
<form class="card filters" method="POST" action="{{ route('admin.drive.store') }}" enctype="multipart/form-data">
  @csrf <input type="hidden" name="space" value="{{ $space }}">@if ($allCountries && $space === 'pays')<input type="hidden" name="pays" value="{{ $country }}">@endif
  <label style="flex:1 1 200px">Dossier (facultatif)<input name="folder" maxlength="80" placeholder="Ex. Communication, Budget 2027" list="drive-folders"></label>
  <datalist id="drive-folders">@foreach ($files->keys() as $f)@if ($f !== '')<option value="{{ $f }}">@endif @endforeach</datalist>
  <label style="flex:2 1 260px">Fichiers (20 Mo max. chacun)<input type="file" name="files[]" multiple required></label>
  <button class="btn" type="submit">Ajouter</button>
</form>
@endif
@forelse ($files as $folder => $list)
  <div class="card tbl">
    <h2 style="margin:0 0 8px">{{ $folder !== '' ? $folder : 'Sans dossier' }}</h2>
    <table class="stack"><tbody>
    @foreach ($list as $f)
      <tr>
        <td class="lead"><a href="{{ route('admin.drive.download', $f) }}"><b>{{ $f->name }}</b></a><br><span class="muted">{{ $f->size() }} · ajouté par {{ $f->owner->name ?? '—' }} le {{ $f->created_at->format('d/m/Y') }}</span></td>
        <td data-label="" style="white-space:nowrap;text-align:right">
          <a class="btn sm ghost" href="{{ route('admin.drive.download', $f) }}">Télécharger</a>
          @if ($f->owner_id === auth()->id() || auth()->user()->isAdmin() || ($space !== 'perso' && $canWrite && (\App\Support\PoleAccess::isLead(auth()->user()) || auth()->user()->canCoordinate())))
          <form method="POST" action="{{ route('admin.drive.destroy', $f) }}" data-confirm="Supprimer « {{ $f->name }} » ?" style="display:inline">@csrf @method('DELETE')<button class="btn sm danger" type="submit">Supprimer</button></form>
          @endif
        </td>
      </tr>
    @endforeach
    </tbody></table>
  </div>
@empty
  <div class="card"><p class="muted">Aucun fichier pour le moment.</p></div>
@endforelse
@endsection
