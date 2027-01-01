<x-mail-layout>
  <p style="margin-top:0">Bonjour,</p>
  <p>Voici l’activité du site JNUAF sur la semaine du <b>{{ $period }}</b>.</p>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:8px 0 18px">
    @foreach ($figures as $label => $value)
      <tr><td style="padding:7px 10px;border-bottom:1px solid #E1EAE2">{{ $label }}</td><td style="padding:7px 10px;border-bottom:1px solid #E1EAE2;text-align:right;font-weight:bold;color:#14592A">{{ $value }}</td></tr>
    @endforeach
  </table>
  @if ($todo)
    <p><b>À faire</b></p>
    <ul style="padding-left:18px;margin-top:4px">@foreach ($todo as $label => [$n, $url])<li style="margin-bottom:4px"><a href="{{ $url }}" style="color:#14592A;font-weight:bold">{{ $n }} · {{ $label }}</a></li>@endforeach</ul>
  @else
    <p>✅ Rien n’attend d’action cette semaine.</p>
  @endif
  @if ($questions)
    <p><b>Questions posées à PHENIXIA sans réponse validée</b> (à ajouter dans Chatbot → Questions-réponses) :</p>
    <ul style="padding-left:18px;margin-top:4px">@foreach ($questions as $q)<li>{{ $q }}</li>@endforeach</ul>
  @endif
  @if ($prospects)
    <p><b>Prospects à relancer</b> :</p>
    <ul style="padding-left:18px;margin-top:4px">@foreach ($prospects as $p)<li>{{ $p }}</li>@endforeach</ul>
  @endif
  <p style="text-align:center;margin:22px 0"><a href="{{ route('admin.dashboard') }}" style="background:#14592A;color:#fff;text-decoration:none;font-weight:bold;padding:13px 22px;border-radius:999px;display:inline-block">Ouvrir le tableau de bord</a></p>
  <p style="margin-bottom:0">PHENIXIA de la JNUAF</p>
</x-mail-layout>
