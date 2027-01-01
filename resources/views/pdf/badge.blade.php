<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<style>
  @page { margin: 0; }
  body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #13281A; }
  .orange { height: 5px; background: #E8761B; }
  .head { text-align: center; padding: 2px 16px 6px; }
  .head img { height: 34px; }
  .edition { font-size: 8px; letter-spacing: 2px; color: #55685B; text-transform: uppercase; margin-top: 6px; }
  .body { padding: 6px 18px 0; text-align: center; }
  .profile { display: inline-block; background: #14592A; color: #fff; font-size: 9px; font-weight: bold; padding: 4px 12px; border-radius: 10px; text-transform: uppercase; letter-spacing: 1px; }
  .name { font-size: 19px; font-weight: bold; margin: 10px 0 2px; line-height: 1.2; }
  .terr { font-size: 10.5px; color: #55685B; }
  .qr { margin: 10px auto 4px; width: 150px; height: 150px; border: 1px solid #DCE9DF; border-radius: 8px; padding: 4px; }
  .code { font-family: DejaVu Sans Mono, monospace; font-size: 10px; letter-spacing: 1px; }
  .note { font-size: 7.5px; color: #55685B; margin-top: 8px; line-height: 1.4; }
  .foot { position: absolute; bottom: 0; left: 0; right: 0; background: transparent; color: #fff; text-align: center; font-size: 7.5px; padding: 7px 10px 8px; line-height: 1.5; }
  .foot b { font-size: 8.5px; }
</style>
</head>
<body>
  {{-- Lot 40 : fond à motifs d'inspiration africaine (bandes tissées, losanges), centre laissé clair pour la lecture du QR code. --}}
  @php($bgFile = public_path('images/pdf/badge-fond.png'))
  @if (is_file($bgFile))<img src="data:image/png;base64,{{ base64_encode(file_get_contents($bgFile)) }}" alt="" style="position:fixed;top:0;left:0;width:105mm;height:148mm;z-index:-1;">@endif
  <div style="height:14mm"></div>
  <div class="head">
    @if (! empty($logo))<img src="{{ $logo }}" alt="JNUAF">@else<b style="font-size:22px;color:#14592A">JNUAF</b>@endif
    <div class="edition">Édition {{ config('jnuaf.edition') }} · Journée du Numérique au Féminin</div>
  </div>
  <div class="body">
    <span class="profile">{{ $registration->profile->label() }}</span>
    <div class="name">{{ $registration->fullName() }}</div>
    <div class="terr">{{ $registration->territory->city }} · {{ $registration->territory->country }}</div>
    <img class="qr" src="{{ $qr }}" alt="QR code">
    <div class="code">{{ $registration->badge_code }}</div>
    <div class="note">Présentez ce QR code à l’entrée. Il ne contient aucune donnée personnelle.<br>Badge personnel et non transférable.</div>
  </div>
  <div class="foot"><b>#JNUAF.ORG</b> · jnuaf.org · {{ config('jnuaf.team_email') }}</div>
</body>
</html>
