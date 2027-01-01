Bonjour{{ $first !== '' ? ' '.$first : '' }},

La page Équipe du site JNUAF présente les personnes qui font vivre l'événement. Pour y faire figurer votre photo, votre nom et votre pôle, nous avons besoin de votre accord.

Donner ou refuser mon accord : {{ $url }}

Ce lien personnel est valable jusqu'au {{ now()->addDays($days)->timezone('Europe/Paris')->format('d/m/Y') }}.
Sans réponse de votre part, vous n'apparaissez pas sur la page Équipe. Vous pouvez retirer votre accord à tout moment depuis « Mon profil ».

Journée du Numérique au Féminin · {{ config('jnuaf.team_email') }}
