<x-mail-layout>
  <p style="margin-top:0">Bonjour {{ $registration->first_name }},</p>
  <p>Vous avez demandé l’accès à votre espace. Vous y retrouvez votre badge, votre attestation après l’événement, vos informations et vos choix (photos, désinscription).</p>
  <p style="text-align:center;margin:24px 0">
    <a href="{{ $url }}" style="background:#F26B1D;color:#fff;text-decoration:none;font-weight:bold;padding:13px 22px;border-radius:999px;display:inline-block">Ouvrir mon espace</a>
  </p>
  <p style="font-size:13px;color:#55685B">Ce lien est personnel : ne le transmettez pas. Il remplace les liens envoyés précédemment, qui ne fonctionnent plus. Si vous n’êtes pas à l’origine de cette demande, ignorez ce message.</p>
  <p style="margin-bottom:0">À très bientôt,<br>Le Bureau de Pilotage de la JNUAF</p>
</x-mail-layout>
