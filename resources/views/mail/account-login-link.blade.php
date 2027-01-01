<x-mail-layout>
  <h2 style="color:#14592A;margin-top:0;font-size:20px">Votre lien de connexion</h2>
  <p>Bonjour {{ $user->name }},</p>
  <p>Vous avez demandé à vous connecter à votre espace. Cliquez sur le bouton ci-dessous pour continuer :</p>
  <p style="text-align:center;margin:24px 0"><a href="{{ $url }}" style="display:inline-block;background:#F26B1D;color:#ffffff;padding:13px 22px;border-radius:999px;text-decoration:none;font-weight:bold">Me connecter</a></p>
  <p style="font-size:13px;color:#55685B">Ce lien est personnel, valable {{ $minutes }} minutes et utilisable une seule fois. Vous devrez ensuite saisir votre mot de passe. Si vous n'êtes pas à l'origine de cette demande, ignorez simplement ce message.</p>
</x-mail-layout>
