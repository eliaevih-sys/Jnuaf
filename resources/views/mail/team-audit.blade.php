@php
  $th = 'style="text-align:left;padding:6px 8px;background:#E6F3E8;color:#14592A;font-size:12px"';
  $td = 'style="padding:6px 8px;border-bottom:1px solid #E1EAE2;font-size:13px;vertical-align:top"';
@endphp
<x-mail-layout>
  <h1 style="margin:0 0 12px;color:#14592A;font-size:22px;line-height:1.35">Rapport d’audit du site JNUAF</h1>
  <p style="margin-top:0">Situation au <b>{{ $report['date'] }}</b>, avant votre prise de fonction comme administrateurs complets. Ce rapport reprend les actions et décisions déjà prises sur le site, pour que vous ayez toutes et tous le même niveau d’information.</p>

  @foreach ($report['sections'] as $section)
    <h2 style="margin:26px 0 8px;color:#14592A;font-size:17px">{{ $section['title'] }}</h2>
    @if (! empty($section['intro']))<p style="margin:0 0 8px;color:#55685B;font-size:13px">{{ $section['intro'] }}</p>@endif
    @if (! empty($section['figures']))
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:8px">
        @foreach ($section['figures'] as $label => $value)<tr><td {!! $td !!}>{{ $label }}</td><td {!! $td !!} align="right"><b style="color:#14592A">{{ $value }}</b></td></tr>@endforeach
      </table>
    @endif
    @if (! empty($section['rows']))
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:8px">
        <tr>@foreach ($section['head'] as $h)<th {!! $th !!}>{{ $h }}</th>@endforeach</tr>
        @foreach ($section['rows'] as $row)<tr>@foreach ($row as $cell)<td {!! $td !!}>{{ $cell }}</td>@endforeach</tr>@endforeach
      </table>
    @endif
    @if (! empty($section['empty']) && empty($section['rows']) && empty($section['figures']))<p style="font-size:13px;color:#55685B">{{ $section['empty'] }}</p>@endif
  @endforeach

  <p style="margin-top:24px">Le détail complet reste consultable dans l’administration (Journal de sécurité, Comité, Cartes de membre, Inscriptions, Partenaires). Les prochaines actions vous seront notifiées en temps réel.</p>
  <p style="text-align:center;margin:22px 0"><a href="{{ route('admin.dashboard') }}" style="background:#14592A;color:#fff;text-decoration:none;font-weight:bold;padding:13px 22px;border-radius:999px;display:inline-block">Ouvrir le tableau de bord</a></p>
  <p style="margin-bottom:0">Le Bureau de Pilotage de la JNUAF</p>
</x-mail-layout>
