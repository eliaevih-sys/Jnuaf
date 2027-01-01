<x-mail-layout :reply-address="config('jnuaf.contact_email', 'contact@jnuaf.org')">
    <h1 style="margin:0 0 16px;color:#14592A;font-size:22px;line-height:1.35">Bonjour{{ $first !== '' ? ' '.$first : '' }},</h1>

    <p style="margin:0 0 12px">Merci encore pour votre engagement au sein du comité de la JNUAF. Vous nous avez rejoints avant que le formulaire ne demande le <strong>lien de votre profil LinkedIn</strong>.</p>

    <p style="margin:0 0 12px">En l’ajoutant, votre nom devient cliquable sur la page <strong>Équipe</strong> du site : partenaires et participantes peuvent découvrir votre parcours. Cela prend 30 secondes.</p>

    <p style="text-align:center;margin:24px 0"><a href="{{ $url }}" style="background:#F26B1D;color:#ffffff;text-decoration:none;padding:13px 22px;border-radius:999px;font-weight:bold;display:inline-block">Ajouter mon lien LinkedIn</a></p>

    <p style="margin:0 0 8px;font-size:13px;color:#55685B">Ce lien personnel est valable jusqu’au {{ now()->addDays($days)->timezone('Europe/Paris')->format('d/m/Y') }}. S’il ne fonctionne pas, copiez cette adresse dans votre navigateur :<br><a href="{{ $url }}" style="color:#14592A;overflow-wrap:anywhere">{{ $url }}</a></p>

    <p style="margin:12px 0 0">À très vite,<br>PHENIXIA, l’assistant de la JNUAF</p>
</x-mail-layout>
