@extends('layouts.admin')
@section('title', 'Logos des partenaires')
@section('content')
<div class="top"><div><h1>Logos des partenaires</h1><p class="muted" style="margin:0">Logos déposés par les partenaires depuis leur espace. « Publier » les ajoute immédiatement à « Ils nous soutiennent ».</p></div></div>
@if (session('status'))<div class="card"><p>{{ session('status') }}</p></div>@endif
<div class="card tbl"><table class="stack">
  <thead><tr><th>Logo</th><th>Partenaire</th><th>Statut</th><th></th></tr></thead>
  <tbody>
  @forelse ($items as $s)
    <tr>
      <td><img src="{{ route('admin.partner-logos.show', $s) }}" alt="" style="max-height:60px;max-width:160px;background:#fff;padding:4px;border:1px solid #eee;border-radius:8px"></td>
      <td data-label="Partenaire"><b>{{ $s->name }}</b><br><span class="muted">{{ $s->share->email ?? '' }}</span>@if ($s->url)<br><a href="{{ $s->url }}" target="_blank" rel="noopener">{{ $s->url }}</a>@endif</td>
      <td data-label="Statut"><span class="badge">{{ ['pending' => 'À valider', 'published' => 'Publié', 'rejected' => 'Refusé'][$s->status] ?? $s->status }}</span><br><span class="muted">{{ $s->created_at->format('d/m/Y') }}</span></td>
      <td data-label="">@if ($s->status === 'pending')
        <form method="POST" action="{{ route('admin.partner-logos.publish', $s) }}" style="display:inline">@csrf<button class="btn sm" type="submit">Publier</button></form>
        <form method="POST" action="{{ route('admin.partner-logos.reject', $s) }}" style="display:inline">@csrf<button class="btn sm ghost" type="submit">Refuser</button></form>
      @endif</td>
    </tr>
  @empty
    <tr><td colspan="4" class="muted">Aucun logo déposé pour le moment.</td></tr>
  @endforelse
  </tbody>
</table></div>
@endsection
