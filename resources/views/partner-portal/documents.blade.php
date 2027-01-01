@extends('partner-portal.layout')
@section('content')
<h1>Mes documents de partenariat</h1>
<p>Bienvenue {{ $share->name }}.</p>
@if (session('status'))<div class="card"><p>{{ session('status') }}</p></div>@endif
@php($logoSub = \App\Models\PartnerLogoSubmission::where('partner_share_id', $share->id)->latest()->first())
<div class="card"><h2>Votre logo sur le site JNUAF</h2>
  @if ($logoSub && $logoSub->status === 'published')<p>Votre logo est publié dans « Ils nous soutiennent ». Merci pour votre soutien !</p>
  @elseif ($logoSub && $logoSub->status === 'pending')<p>Votre logo a bien été reçu et sera publié très prochainement.</p>
  @else<p>Déposez votre logo (PNG, JPG ou WebP, fond transparent ou blanc de préférence) : il apparaîtra dans la rubrique « Ils nous soutiennent » du site.</p>@endif
  @if (! $logoSub || $logoSub->status !== 'published')
  <form method="POST" action="{{ route('partner-portal.logo', $token) }}" enctype="multipart/form-data" style="display:grid;gap:8px;max-width:420px">@csrf
    @if ($errors->any())<p style="color:#C2410C">{{ $errors->first() }}</p>@endif
    <label>Logo<br><input type="file" name="logo" accept="image/png,image/jpeg,image/webp" required></label>
    <label>Site web (facultatif)<br><input type="url" name="url" placeholder="https://"></label>
    <div class="actions"><button class="btn" type="submit">Envoyer mon logo</button></div>
  </form>
  @endif
</div>
@if (\App\Models\PartnerCvAccess::where('partner_share_id', $share->id)->exists())
<div class="card"><h2>Boîte à CV VIP</h2><p>Consultez les CV des participantes et participants des événements JNUAF : stages, alternances, premiers emplois.</p><div class="actions"><a class="btn" href="{{ route('partner-portal.cvs', $token) }}">Voir les CV</a></div></div>
@endif
@forelse($documents as $document)
<div class="card">
    <h2>{{ $document->title }}</h2>
    @if($document->description)<p style="white-space:pre-line">{{ $document->description }}</p>@endif
    <p class="muted">PDF · {{ number_format($document->bytes / 1024 / 1024, 2, ',', ' ') }} Mo</p>
    <div class="actions">
        <a class="btn" target="_blank" rel="noopener noreferrer" href="{{ route('partner-portal.file', [$token, $document->id, 'lire']) }}">Lire le PDF</a>
        <a class="btn" href="{{ route('partner-portal.file', [$token, $document->id, 'telecharger']) }}">Télécharger</a>
    </div>
</div>
@empty
<div class="card">Aucun document n'est actuellement disponible dans cet espace.</div>
@endforelse
<div class="card">
    <p>Pour les documents à compléter, téléchargez-les puis retournez-les au comité par email, selon les instructions du document.</p>
    <form method="POST" action="{{ route('partner-portal.logout', $token) }}">@csrf<button type="submit">Me déconnecter</button></form>
</div>
@endsection
