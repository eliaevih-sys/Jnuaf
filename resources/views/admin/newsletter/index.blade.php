@extends('layouts.admin')
@section('title', 'Newsletter')
@section('content')
<div class="top"><div><h1>Newsletter</h1><p class="muted">{{ $subscribed }} abonné(s) actif(s). Chaque destinataire reçoit son propre email.</p></div>
<a class="btn" href="{{ route('admin.newsletter.subscribers') }}">Gérer les adresses</a></div>
{{-- Lot 40 : chiffres clés, campagnes d'abord, création dans un volet. --}}
@php($nlCounts = \Illuminate\Support\Facades\DB::table('newsletters')->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'))
<div class="kpi-strip">
  <a href="{{ route('admin.newsletter.subscribers') }}"><b>{{ $nlCounts['subscribed'] ?? 0 }}</b><span>✅ Abonnés actifs</span></a>
  <a href="{{ route('admin.newsletter.subscribers') }}"><b>{{ $nlCounts['unsubscribed'] ?? 0 }}</b><span>🚪 Désinscrits</span></a>
  <a href="{{ route('admin.newsletter.subscribers') }}"><b>{{ $nlCounts['bounced'] ?? 0 }}</b><span>⚠️ Adresses en échec (exclues)</span></a>
  <a href="#campagnes"><b>{{ $campaigns->total() }}</b><span>📨 Campagnes</span></a>
</div>
<details class="card nl-new" @if ($errors->any()) open @endif><summary class="btn">+ Créer une campagne</summary>
<div style="margin-top:12px">
    
    <form class="form" method="POST" action="{{ route('admin.newsletter.store') }}" enctype="multipart/form-data">
        @csrf
        @include('admin.newsletter.fields', ['campaign' => null])
        <button class="btn" type="submit">Enregistrer le brouillon</button>
    </form>
</div>
</details>
<div class="card tbl" id="campagnes">
    <h2>Campagnes</h2>
    <table><thead><tr><th>Campagne</th><th>État</th><th>Destinataires</th><th></th></tr></thead><tbody>
    @forelse($campaigns as $campaign)
    <tr><td>{{ $campaign->title }}<br><span class="muted">{{ $campaign->subject }}</span></td>
    <td>{{ ['draft'=>'Brouillon','scheduled'=>'Programmée','queued'=>'En file','sending'=>'En cours','completed'=>'Traitement terminé','cancelled'=>'Arrêtée'][$campaign->status] ?? $campaign->status }}</td>
    <td>{{ $campaign->deliveries_count }}</td><td><a class="btn sm" href="{{ route('admin.newsletter.show', $campaign) }}">Ouvrir</a></td></tr>
    @empty<tr><td colspan="4">Aucune campagne.</td></tr>@endforelse
    </tbody></table>
    {{ $campaigns->links() }}
</div>
@endsection
