<x-mail-layout>
  <h1 style="margin:0 0 16px;color:#14592A;font-size:22px;line-height:1.35">Bonjour à toutes et à tous,</h1>
  <p>Nous avons le plaisir de vous annoncer que vous êtes désormais <b>administratrices et administrateurs complets</b> du site jnuaf.org, au même niveau que le Bureau de Pilotage :</p>
  <ul style="padding-left:18px">@foreach ($members as $m)<li><b>{{ $m['name'] }}</b> · {{ $m['email'] }}</li>@endforeach</ul>
  <p><b>Ce que cela change pour vous, dès maintenant :</b></p>
  <ul style="padding-left:18px">
    <li>vous avez accès à l’ensemble de l’administration : inscriptions, pointage, comité, partenaires, courriers, newsletter, contenus, PHENIXIA, paramètres et journal de sécurité ;</li>
    <li>vous pouvez valider les actions critiques (celles qui demandent l’accord du Bureau de Pilotage) ;</li>
    <li>vous recevez désormais, <b>en temps réel</b>, toutes les alertes du site : nouvelles inscriptions et candidatures, demandes de partenariat et d’intervention, actions sensibles, questions laissées à PHENIXIA, rapport du lundi.</li>
  </ul>
  <p>Un second e-mail vous présente un <b>rapport d’audit</b> de tout ce qui a été fait sur le site avant votre arrivée (comptes, candidatures, cartes de membre, inscriptions, partenaires, journal de sécurité), pour que vous partiez toutes et tous avec la même information. Une documentation technique complète vous sera également remise pour la reprise du développement.</p>
  <p><b>Quelques règles simples</b>, parce qu’un accès complet est aussi une responsabilité :</p>
  <ul style="padding-left:18px">
    <li>activez l’application d’authentification (Mon profil) et gardez vos codes de secours en lieu sûr ;</li>
    <li>l’adresse de l’administration est confidentielle : ne la partagez sur aucun canal public ;</li>
    <li>toute action sensible est journalisée : en cas de doute, demandez avant d’agir ;</li>
    <li>les données des participantes et des candidat(e)s sont personnelles : elles ne sortent pas du site.</li>
  </ul>
  <p>Félicitations à vous ! Nous comptons sur votre professionnalisme, votre esprit d’innovation et votre regard critique pour faire grandir la JNUAF, en Afrique comme en Europe. N’hésitez pas à remettre en question ce qui existe et à proposer mieux : c’est exactement ce qu’on attend de vous.</p>
  <p style="text-align:center;margin:24px 0"><a href="{{ route('admin.dashboard') }}" style="background:#14592A;color:#fff;text-decoration:none;font-weight:bold;padding:13px 22px;border-radius:999px;display:inline-block">Ouvrir le tableau de bord</a></p>
  <p style="margin-bottom:0">Avec toute notre confiance,<br><b>Le Bureau de Pilotage de la JNUAF</b></p>
</x-mail-layout>
