<x-mail-layout :reply-address="config('jnuaf.team_email')">

    <h1 style="margin:0 0 16px;color:#14592A;font-size:22px;line-height:1.35">Bonjour{{ $first !== '' ? ' '.$first : '' }},</h1>

    <p style="margin:0 0 12px">La page <strong>Équipe</strong> du site JNUAF présente les personnes qui font vivre l’événement. Pour y faire figurer votre <strong>photo, votre nom et votre pôle</strong>, nous avons besoin de votre accord.</p>

    <p style="text-align:center;margin:24px 0"><a href="{{ $url }}" style="background:#14592A;color:#ffffff;text-decoration:none;padding:13px 22px;border-radius:10px;font-weight:bold;display:inline-block">Donner ou refuser mon accord</a></p>

    <p style="margin:0 0 8px;font-size:13px;color:#55685B">Ce lien personnel est valable jusqu’au {{ now()->addDays($days)->timezone('Europe/Paris')->format('d/m/Y') }}. S’il ne fonctionne pas, copiez cette adresse dans votre navigateur :<br><a href="{{ $url }}" style="color:#14592A;overflow-wrap:anywhere">{{ $url }}</a></p>

    <p style="margin:12px 0 0;font-size:13px;color:#55685B">Sans réponse de votre part, vous n’apparaissez pas sur la page Équipe. Vous pouvez retirer votre accord à tout moment depuis « Mon profil » ou en répondant à ce message.</p>

</x-mail-layout>
