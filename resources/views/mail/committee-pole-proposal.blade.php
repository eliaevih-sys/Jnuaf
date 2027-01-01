<x-mail-layout>
  <h2 style="color:#14592A;margin-top:0;font-size:20px">Votre candidature au comité</h2>
  <p>Bonjour {{ $application->full_name }},</p>
  @if ($proposal->from_pole && $proposal->from_pole !== 'Peu importe')
    <p>Merci pour votre candidature. Le pôle «&nbsp;{{ $proposal->from_pole }}&nbsp;» que vous souhaitiez n'a plus de place disponible. Au vu de votre profil, nous vous proposons le pôle «&nbsp;{{ $proposal->to_pole }}&nbsp;».</p>
  @else
    <p>Merci pour votre candidature. Au vu de votre profil, nous vous proposons le pôle «&nbsp;{{ $proposal->to_pole }}&nbsp;».</p>
  @endif
  <p>Merci de nous dire si vous acceptez cette proposition :</p>
  <p style="text-align:center;margin:24px 0"><a href="{{ $url }}" style="display:inline-block;background:#F26B1D;color:#ffffff;padding:13px 22px;border-radius:999px;text-decoration:none;font-weight:bold">Répondre à la proposition</a></p>
  <p style="font-size:13px;color:#55685B">Ce lien personnel est valable jusqu'au {{ $proposal->expires_at->format('d/m/Y') }}. Si vous ne répondez pas ou si vous refusez, notre équipe reviendra vers vous pour trouver une autre solution.</p>
</x-mail-layout>
