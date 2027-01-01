<x-mail-layout>
  <p style="margin-top:0">Bonjour{{ $registration->parent_name ? ' '.$registration->parent_name : '' }},</p>
  <p><b>{{ $registration->first_name }} {{ $registration->last_name }}</b> s’est inscrit(e) à la <b>{{ $registration->eventTitle() }}</b>, la Journée du Numérique au Féminin, à {{ $registration->territory?->city }} le {{ $registration->eventDate()->locale('fr')->translatedFormat('j F Y') }}. L’inscription est gratuite.</p>
  <p>Comme {{ $registration->first_name }} a moins de 15 ans, nous avons besoin de votre accord pour enregistrer son inscription et lui envoyer son badge d’accès.</p>
  <p style="text-align:center;margin:24px 0"><a href="{{ $url }}" style="background:#14592A;color:#fff;text-decoration:none;font-weight:bold;padding:13px 22px;border-radius:999px;display:inline-block">Donner mon accord</a></p>
  <p style="font-size:13px;color:#55685B">Données utilisées : nom, prénom, e-mail et ville, uniquement pour l’organisation de l’événement. Sans votre accord, l’inscription est supprimée après l’événement. Si vous n’êtes pas concerné(e), ignorez cet e-mail.</p>
  <p style="margin-bottom:0">Merci,<br>L’équipe de la JNUAF</p>
</x-mail-layout>
