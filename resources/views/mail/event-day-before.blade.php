<x-mail-layout>
  <p style="margin-top:0">Bonjour {{ $registration->first_name }},</p>
  <p>C’est demain : la <b>{{ $registration->eventTitle() }}</b> vous attend{{ $date->format('H:i') !== '00:00' ? ' à '.$date->format('H\hi') : '' }}{{ $place ? ' · '.$place : '' }}.</p>
  <p><b>À prévoir :</b> votre badge (QR code), sur téléphone ou imprimé · une pièce d’identité · de quoi prendre des notes · votre CV si vous voulez rencontrer les entreprises.</p>
  @if ($mapUrl)<p style="text-align:center;margin:22px 0"><a href="{{ $mapUrl }}" style="background:#14592A;color:#fff;text-decoration:none;font-weight:bold;padding:13px 22px;border-radius:999px;display:inline-block">📍 Voir le lieu sur la carte</a></p>@endif
  <p>Identifiant de badge : <b>{{ $registration->badge_code }}</b>. Le badge est à nouveau dans l’e-mail de confirmation.</p>
  <p style="margin-bottom:0">À demain !<br>L’équipe de la JNUAF</p>
</x-mail-layout>
