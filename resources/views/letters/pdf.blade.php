<!doctype html>
<html lang="fr"><head><meta charset="utf-8">
<style>
@page{margin:0}
body{font-family:DejaVu Sans,sans-serif;font-size:{{ $fs ?? 10.5 }}pt;color:#1d2b21;margin:0}
.top{height:4px;background:#E8761B}
.logo{text-align:center;padding:12px 0 0}.logo img{height:48px}
.wrap{padding:0 56px 70px}
.date{text-align:right;margin:10px 0 10px}
.to{margin-left:52%;text-align:center;line-height:1.35;margin-bottom:12px}
.to .a{display:block;margin-bottom:4px}
.lbl{font-weight:bold;text-decoration:underline}
.obj{margin:0 0 4px}
.pj{margin:0 0 10px}
.sal{margin:8px 0 {{ ($gap ?? 9) - 2 }}px}
p.par{margin:0 0 {{ $gap ?? 9 }}px;line-height:{{ $lh ?? 1.5 }};text-align:justify;text-indent:26px}
.close{margin-top:6px}
.sign{margin-left:58%;text-align:center;margin-top:14px;line-height:1.4;page-break-inside:avoid}
.sign .t{font-weight:bold;text-decoration:underline;font-size:11.5pt}
.foot{position:fixed;bottom:0;left:0;right:0;background:#2E9B3B;color:#fff;text-align:center;padding:8px 20px 10px;font-size:8.5pt;line-height:1.5}
.foot b{font-size:9.5pt}
</style></head><body>
<div class="top"></div>
<div class="logo">@if ($logo)<img src="{{ $logo }}" alt="JNUAF">@else<b style="color:#14592A;font-size:18pt">JNUAF</b>@endif</div>
<div class="wrap">
  <p class="date">Fait à {{ $sign['city'] }}, le {{ $today }}</p>
  <div class="to"><span class="a">À</span><b>@if ($letter->civility){{ $letter->civility }} @endif{{ $letter->recipient_name }}</b>@if ($letter->recipient_title)<br>{{ $letter->recipient_title }}@endif @if ($letter->recipient_org)<br>{{ $letter->recipient_org }}@endif</div>
  <p class="obj"><span class="lbl">Objet :</span> {{ $letter->subject }}</p>
  @if ($letter->attachments_note)<p class="pj"><span class="lbl">Pièce(s) jointe(s) :</span> {{ $letter->attachments_note }}</p>@endif
  <p class="sal">{{ $letter->salutation() }},</p>
  @foreach (preg_split('/\n\s*\n/', trim($letter->letter_body)) as $para)
  <p class="par">{!! nl2br(e($para)) !!}</p>
  @endforeach
  <p class="par close">Dans l’attente d’une suite favorable, nous vous prions d’agréer, {{ $letter->salutation() }}, l’expression de nos salutations distinguées.</p>
  <div class="sign"><span class="t">{{ $sign['title'] }}</span><br>{{ $sign['name'] }}</div>
</div>
<div class="foot"><b>Journée du Numérique au Féminin (#JNUAF.ORG)</b><br>E-mail : {{ $sign['email'] }}@if ($sign['phone']) &nbsp;–&nbsp; Contact : {{ $sign['phone'] }}@endif &nbsp;–&nbsp; jnuaf.org</div>
</body></html>
