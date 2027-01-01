{{-- Confidentialité et mentions légales. Les mentions « à compléter » (valeurs des Paramètres non encore renseignées) ne sont jamais affichées. --}}
@php
  $legal = function (string $key): string {
      $v = (string) config('jnuaf.legal.'.$key);
      $v = (string) preg_replace('/\s*[\(\[][^\)\]]*(à compléter|a completer)[^\)\]]*[\)\]]/iu', '', $v);
      $v = trim($v);
      return preg_match('/(à compléter|a completer)/iu', $v) ? '' : $v;
  };
  $contactEmail = config('jnuaf.contact_email', 'contact@jnuaf.org');
  $privacyEmail = $legal('privacy_email') ?: $contactEmail;
@endphp
<section class="pblock" id="confidentialite" style="padding-top:0">
  <div class="wrap">
    <div class="sec-head phead">
      <p class="eyebrow">Vos données</p>
      <h2>Confidentialité <span class="o">et transparence</span></h2>
      <p class="lede">Ce que nous collectons, pourquoi, et ce que vous pouvez demander.</p>
    </div>
    <div class="privacy">
      <div><h3>Ce que nous collectons</h3><p>Identité, coordonnées, territoire et les informations liées à votre profil. Rien de plus.</p></div>
      <div><h3>Pourquoi</h3><p>Gérer votre inscription, vous envoyer confirmation, badge et rappels, mesurer la participation.</p></div>
      <div><h3>Qui y a accès</h3><p>Uniquement les équipes JNUAF qui en ont besoin pour organiser l’événement. Aucune revente, aucun partage commercial.</p></div>
      <div><h3>Vos droits</h3><p>Consultation, rectification et suppression depuis le lien personnel reçu par e-mail. Votre consentement à l'image peut être retiré à tout moment.</p></div>
    </div>
    <div class="faq" style="margin-top:28px">
      <details><summary>Politique de confidentialité</summary>
        @if ($legal('controller'))<p><b>Responsable du traitement :</b> {{ $legal('controller') }}</p>@endif
        <p><b>Base légale :</b> votre consentement, recueilli lors de l'inscription.</p>
        <p><b>Durée de conservation :</b> inscriptions anonymisées {{ config('jnuaf.privacy.retention_months') }} mois après l'événement (seules des statistiques sans nom sont conservées) ; candidatures au comité supprimées, avec leurs pièces jointes, {{ config('jnuaf.privacy.committee_retention_months') }} mois après la décision.</p>
        <p><b>Protection :</b> vos données sont conservées de façon sécurisée et ne sont consultées que par les personnes habilitées.</p>
        <p><b>Cadre :</b> la JNUAF agit en Côte d'Ivoire, au Sénégal, en France et au Maroc, et applique partout les mêmes règles de protection, dans le respect de la législation de chaque pays.</p>
        <p><b>Contact :</b> <a href="mailto:{{ $privacyEmail }}">{{ $privacyEmail }}</a></p>
      </details>
      <details><summary>Mentions légales</summary>
        @if ($legal('publisher'))<p><b>Éditeur :</b> {{ $legal('publisher') }}</p>@endif
        @if ($legal('director'))<p><b>Directeur·rice de la publication :</b> {{ $legal('director') }}</p>@endif
        @if ($legal('host'))<p><b>Hébergeur :</b> {{ $legal('host') }}</p>@endif
        <p><b>Contact :</b> <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a></p>
      </details>
    </div>
  </div>
</section>
