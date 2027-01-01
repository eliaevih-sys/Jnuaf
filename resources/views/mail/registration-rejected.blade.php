<x-mail-layout>
  <p style="margin-top:0">Bonjour {{ $registration->first_name }},</p>
  <p>Merci de l’intérêt que vous portez à la <b>JNUAF {{ $registration->edition }}</b>. Après étude, nous ne pouvons pas retenir votre candidature en tant que <b>{{ $registration->profile->label() }}</b> pour cette édition.</p>
  <p>Vous restez la bienvenue en tant que participante ou participant : l’inscription est ouverte sur notre site, et nous serons heureux de vous accueillir.</p>
  <p style="text-align:center;margin:24px 0">
    <a href="{{ route('v2.register') }}" style="background:#F26B1D;color:#fff;text-decoration:none;font-weight:bold;padding:13px 22px;border-radius:999px;display:inline-block">M’inscrire comme participant·e</a>
  </p>
  <p style="margin-bottom:0">Avec nos remerciements,<br>Le Bureau de Pilotage de la JNUAF</p>
</x-mail-layout>
