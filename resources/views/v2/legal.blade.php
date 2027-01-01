@extends('proposal.layout')

@section('title', 'Légal · JNUAF')

@section('content')
@php
  $legal = function (string $key): string {
      $v = (string) config('jnuaf.legal.' . $key);
      $v = (string) preg_replace('/\s*[\(\[][^\)\]]*(à compléter|a completer)[^\)\]]*[\)\]]/iu', '', $v);
      $v = trim($v);
      return preg_match('/(à compléter|a completer)/iu', $v) ? '' : $v;
  };
  $contactEmail = config('jnuaf.contact_email', 'contact@jnuaf.org');
  $privacyEmail = $legal('privacy_email') ?: $contactEmail;

  $page = [
    'eyebrow' => 'Légal',
    'title' => ['Confidentialité', 'et mentions légales'],
    'lead' => 'Ce que nous collectons, pourquoi, et ce que vous pouvez demander.',
    'meta' => ['Vos données', 'Transparence', 'Cookies'],
    'blocks' => [
      [
        'type' => 'text',
        'eyebrow' => 'Vos données',
        'title' => 'Confidentialité <em>et transparence</em>',
        'text' => [
          'Ce que nous collectons : identité, coordonnées, territoire et les informations liées à votre profil. Rien de plus.',
          'Pourquoi : gérer votre inscription, vous envoyer confirmation, badge et rappels, mesurer la participation.',
          'Qui y a accès : uniquement les équipes JNUAF qui en ont besoin pour organiser l’événement. Aucune revente, aucun partage commercial.',
          'Vos droits : consultation, rectification et suppression depuis le lien personnel reçu par e-mail. Votre consentement à l’image peut être retiré à tout moment.',
        ],
      ],
      [
        'type' => 'text',
        'eyebrow' => 'Politique de confidentialité',
        'title' => 'Le cadre de <em>vos données</em>',
        'text' => array_values(array_filter([
          $legal('controller') ? 'Responsable du traitement : ' . $legal('controller') : null,
          'Base légale : votre consentement, recueilli lors de l’inscription.',
          'Durée de conservation : inscriptions anonymisées ' . config('jnuaf.privacy.retention_months') . ' mois après l’événement (seules des statistiques sans nom sont conservées) ; candidatures au comité supprimées, avec leurs pièces jointes, ' . config('jnuaf.privacy.committee_retention_months') . ' mois après la décision.',
          'Protection : vos données sont conservées de façon sécurisée et ne sont consultées que par les personnes habilitées.',
          'Cadre : la JNUAF agit en Côte d’Ivoire, au Sénégal, en France et au Maroc, et applique partout les mêmes règles de protection, dans le respect de la législation de chaque pays.',
          'Contact : ' . $privacyEmail,
        ])),
      ],
      [
        'type' => 'text',
        'eyebrow' => 'Mentions légales',
        'title' => 'Éditeur, direction <em>et hébergement</em>',
        'text' => array_values(array_filter([
          $legal('publisher') ? 'Éditeur : ' . $legal('publisher') : null,
          $legal('director') ? 'Directeur·rice de la publication : ' . $legal('director') : null,
          $legal('host') ? 'Hébergeur : ' . $legal('host') : null,
          'Contact : ' . $contactEmail,
        ])),
      ],
      [
        'type' => 'text',
        'eyebrow' => 'Cookies',
        'title' => 'Les cookies du <em>site</em>',
        'text' => [
          'Le site utilise des cookies strictement nécessaires à son fonctionnement. Les détails, leur durée et la manière de les gérer sont décrits sur la page dédiée aux cookies.',
        ],
      ],
    ],
    'cta' => [
      'title' => 'Une question sur vos données ?',
      'text' => 'Écrivez-nous : notre équipe vous répondra dans les plus brefs délais.',
      'label' => 'Voir la page cookies',
      'href' => route('cookies'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'legal'])
@endsection
