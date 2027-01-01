<x-mail-layout>
  <p style="margin-top:0">Bonjour {{ $registration->first_name }},</p>
  <p>Merci d’avoir participé à la <b>{{ $registration->eventTitle() }}</b> ! Votre avis nous aide à préparer la prochaine édition : 4 questions, 2 minutes.</p>
  <p style="text-align:center;margin:24px 0"><a href="{{ $url }}" style="background:#F26B1D;color:#fff;text-decoration:none;font-weight:bold;padding:13px 22px;border-radius:999px;display:inline-block">Donner mon avis</a></p>
  <p style="font-size:13px;color:#55685B">Lien personnel, valable 30 jours.</p>
  <p style="margin-bottom:0">Merci,<br>L’équipe de la JNUAF</p>
</x-mail-layout>
