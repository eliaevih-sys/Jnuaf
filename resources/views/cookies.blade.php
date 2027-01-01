@extends('proposal.layout')

@section('title', 'Utilisation des cookies · JNUAF')

@section('content')
@php
  $sessionCookie = $sessionCookie ?? (string) config('session.cookie');
  $sessionMinutes = $sessionMinutes ?? (int) config('session.lifetime');
  $rememberDays = $rememberDays ?? null;
  $teamEmail = config('jnuaf.team_email') ?: config('jnuaf.contact_email', 'contact@jnuaf.org');
  $consentLink = '<button type="button" class="text-link" onclick="window.jnuafConsentReset && window.jnuafConsentReset();">modifier mon choix</button>';

  ob_start();
@endphp
<p>Dernière mise à jour : 27 octobre 2026.</p>
@if (config('jnuaf.seo.ga4_id') || config('jnuaf.seo.ads_id'))
  <p>Le site utilise des cookies techniques, indispensables à son fonctionnement. <strong>Avec votre accord uniquement</strong>, il utilise aussi Google Analytics (mesure d'audience) et Google Ads (mesure de l'efficacité de nos annonces). Sans accord, aucun de ces services n'est chargé. Vous pouvez changer d'avis à tout moment : {!! $consentLink !!}.</p>
@else
  <p>Le site de la JNUAF n'utilise que des cookies techniques, c'est-à-dire indispensables à son fonctionnement. Nous n'utilisons aucun cookie publicitaire, aucun outil de mesure d'audience et aucun contenu intégré d'un réseau social ou d'un service tiers. Nos polices de caractères et nos images sont hébergées sur le site lui-même. {!! $consentLink !!}.</p>
@endif
@php
  $introHtml = ob_get_clean();

  ob_start();
@endphp
<div class="cookie-scroll">
  <table class="cookie-table">
    <thead><tr><th>Nom</th><th>À quoi il sert</th><th>Durée</th></tr></thead>
    <tbody>
      <tr>
        <td><code>{{ str_replace('2027_', '', $sessionCookie) }}</code></td>
        <td>Garde votre navigation cohérente d'une page à l'autre, par exemple pendant le remplissage d'un formulaire ou dans l'espace équipe.</td>
        <td>{{ $sessionMinutes }} minutes</td>
      </tr>
      <tr>
        <td><code>XSRF-TOKEN</code></td>
        <td>Protège les formulaires contre les envois frauduleux faits à votre insu.</td>
        <td>{{ $sessionMinutes }} minutes</td>
      </tr>
      <tr>
        <td><code>remember_web_…</code></td>
        <td>Vous évite de vous reconnecter à l'espace équipe. Il n'est déposé que si vous cochez « Rester connectée » lors de la connexion.</td>
        <td>{{ $rememberDays ? $rememberDays . ' jours' : 'Durée limitée' }}</td>
      </tr>
      <tr>
        <td><code>jnuaf_cookie_notice</code></td>
        <td>Mémorise que vous avez pris connaissance du bandeau d'information, pour ne pas vous le réafficher à chaque page.</td>
        <td>6 mois</td>
      </tr>
    </tbody>
  </table>
</div>
@php
  $tableHtml = ob_get_clean();

  ob_start();
@endphp
<p>Écrivez-nous à <a href="mailto:{{ $teamEmail }}">{{ $teamEmail }}</a>. Retrouvez aussi notre <a href="{{ route('v2.legal') }}">politique de confidentialité</a>.</p>
@php
  $contactHtml = ob_get_clean();

  $page = [
    'eyebrow' => 'Vos données',
    'title' => ['Utilisation des', 'cookies'],
    'lead' => 'Ce que le site dépose, pourquoi, et comment garder la main sur vos choix.',
    'meta' => ['Cookies techniques', 'Aucun traceur publicitaire', 'Choix modifiable'],
    'blocks' => [
      ['type' => 'html', 'eyebrow' => 'En bref', 'title' => 'Ce que le site <em>dépose</em>', 'html' => $introHtml],
      ['type' => 'html', 'eyebrow' => 'Transparence', 'title' => 'Les cookies <em>du site</em>', 'html' => $tableHtml],
      [
        'type' => 'text',
        'eyebrow' => 'Votre accord',
        'title' => 'Faut-il <em>votre accord</em> ?',
        'text' => ["Non. Ces cookies sont strictement nécessaires au fonctionnement du site ou à un service que vous demandez vous-même. Ils ne servent ni à vous suivre d'un site à l'autre, ni à établir un profil, ni à faire de la publicité. C'est pourquoi le bandeau se contente de vous informer."],
      ],
      [
        'type' => 'text',
        'eyebrow' => 'Gestion',
        'title' => 'Les gérer ou <em>les supprimer</em>',
        'text' => ["Vous pouvez à tout moment effacer les cookies depuis les réglages de votre navigateur (rubrique « Confidentialité » ou « Cookies »). Si vous le faites, vous serez déconnectée de l'espace équipe et le bandeau d'information s'affichera de nouveau. Bloquer totalement les cookies techniques peut empêcher le bon fonctionnement des formulaires."],
      ],
      [
        'type' => 'text',
        'eyebrow' => 'Évolution',
        'title' => 'Si cela <em>change</em>',
        'text' => ["Si nous ajoutons un jour un service qui dépose d'autres cookies, par exemple une mesure d'audience ou une vidéo intégrée, nous vous demanderons votre accord avant tout dépôt, avec un choix « Accepter » et « Refuser » aussi simple l'un que l'autre, et nous mettrons cette page à jour."],
      ],
      ['type' => 'html', 'eyebrow' => 'Contact', 'title' => 'Une <em>question</em> ?', 'html' => $contactHtml],
    ],
    'cta' => [
      'title' => 'En savoir plus sur vos données',
      'text' => 'Notre politique de confidentialité détaille ce que nous collectons et vos droits.',
      'label' => 'Voir les mentions légales',
      'href' => route('v2.legal'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'cookies'])
@endsection
