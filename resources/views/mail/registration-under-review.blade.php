<x-mail-layout>
  <p style="margin-top:0">Bonjour {{ $registration->first_name }},</p>
  <p>Merci pour votre candidature à la <b>JNUAF {{ $registration->edition }}</b> en tant que <b>{{ $registration->profile->label() }}</b> sur le territoire <b>{{ $registration->territory->cityWithPreposition() }}</b>.</p>
  <p>Le Bureau de Pilotage étudie chaque candidature. Vous recevrez notre réponse par e-mail ; si elle est retenue, votre badge d’accès vous sera envoyé à ce moment-là.</p>
  <p>Vous pouvez consulter ou modifier votre candidature avec votre lien personnel :</p>
  <p style="text-align:center;margin:24px 0">
    <a href="{{ $manageUrl }}" style="background:#F26B1D;color:#fff;text-decoration:none;font-weight:bold;padding:13px 22px;border-radius:999px;display:inline-block">Voir ma candidature</a>
  </p>
  <p style="margin-bottom:0">Merci de votre engagement,<br>Le Bureau de Pilotage de la JNUAF</p>
</x-mail-layout>
