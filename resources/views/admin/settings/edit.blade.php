@extends('layouts.admin')
@section('title', 'Paramètres')

@section('content')
<div class="top"><div><h1>Paramètres</h1><p class="muted" style="margin:0">Ces réglages s'appliquent immédiatement au site, sans modifier le code.</p></div></div>

<form class="grid g2" method="POST" action="{{ route('admin.settings.update') }}">
  @csrf @method('PUT')

  <div class="grid" style="align-content:start">
    <div class="card form">
      <h2>Événement et inscriptions</h2>
      <label>Date de l'événement
        <input type="date" name="event_date" value="{{ old('event_date', $values['event_date']) }}" required>
      </label>
      <p class="muted" style="margin:0;font-size:.85rem">Sert aux rappels (envoyés à partir de J-{{ config('jnuaf.reminder_days_before') }}), aux emails et au calcul de la durée de conservation.</p>
      <label class="check"><input type="checkbox" name="registrations_open" value="1" @checked(old('registrations_open', $values['registrations_open']))> Inscriptions ouvertes</label>
      <p class="muted" style="margin:0;font-size:.85rem">Décochée : le formulaire d'inscription est remplacé par « Les inscriptions sont fermées ».</p>
    </div>

    <div class="card form">
      <h2>Notifications</h2>
      <label>Adresse supplémentaire à prévenir
        <input type="email" name="notify_email" value="{{ old('notify_email', $values['notify_email']) }}" placeholder="bureau@jnuaf.org">
      </label>
      <p class="muted" style="margin:0;font-size:.85rem">Reçoit, comme les comptes administrateurs, une alerte à chaque candidature au comité et à chaque demande de partenariat.</p>
    </div>

    <div class="card form">
      <h2>Conservation des données</h2>
      <div class="row">
        <label>Inscriptions : anonymisées après (mois)
          <input type="number" name="retention_months" min="1" max="60" value="{{ old('retention_months', $values['retention_months']) }}" required>
        </label>
        <label>Candidatures comité : supprimées après décision (mois)
          <input type="number" name="committee_retention_months" min="1" max="60" value="{{ old('committee_retention_months', $values['committee_retention_months']) }}" required>
        </label>
      </div>
      <p class="muted" style="margin:0;font-size:.85rem">Appliqué chaque nuit automatiquement. Ces durées sont affichées dans la politique de confidentialité du site.</p>
    </div>
  </div>

  <div class="card form" style="align-content:start">
    <h2>Mentions légales et confidentialité</h2>
    <p class="muted" style="margin:0;font-size:.85rem">Affichées dans la section « Vos données » du site. Un champ vide (ou une mention « à compléter ») n'est pas affiché sur le site.</p>
    <label>Responsable du traitement (structure, adresse)
      <textarea name="legal_controller" maxlength="500">{{ old('legal_controller', $values['legal_controller']) }}</textarea>
    </label>
    <label>Email dédié à la protection des données
      <input type="email" name="legal_privacy_email" value="{{ old('legal_privacy_email', $values['legal_privacy_email']) }}" placeholder="donnees@jnuaf.org">
    </label>
    <label>Éditeur du site (forme juridique, siège, n° d'enregistrement)
      <textarea name="legal_publisher" maxlength="500">{{ old('legal_publisher', $values['legal_publisher']) }}</textarea>
    </label>
    <label>Directeur·rice de la publication
      <input name="legal_director" value="{{ old('legal_director', $values['legal_director']) }}" maxlength="150">
    </label>
    <label>Hébergeur (nom, adresse, contact)
      <textarea name="legal_host" maxlength="500" placeholder="Ex. LWS : raison sociale, adresse, téléphone">{{ old('legal_host', $values['legal_host']) }}</textarea>
    </label>
    <button class="btn" type="submit">Enregistrer les paramètres</button>
  </div>

  <div class="card form" style="align-content:start">
    <h2>Alertes locales</h2>
    <label>Prévenir aussi les responsables pays et ville des nouvelles candidatures de leur localité (bénévoles, mentors, intervenant(e)s, comité)
      <select name="notify_local_leads"><option value="1" @selected(old('notify_local_leads', $values['notify_local_leads']) === '1')>Oui</option><option value="0" @selected(old('notify_local_leads', $values['notify_local_leads']) === '0')>Non (Gmail central uniquement)</option></select>
    </label>
    <h2 style="margin-top:14px">PHENIXIA : heures de présence de l’équipe</h2>
    <p class="muted" style="margin:0;font-size:.85rem">Pendant ces heures (du lundi au vendredi, heure locale), PHENIXIA affiche « Équipe en ligne ». Format : 09:00-19:00.</p>
    <label>Europe (heure de Paris)<input name="phx_hours_europe" value="{{ old('phx_hours_europe', $values['phx_hours_europe']) }}" maxlength="11" pattern="[0-9]{2}:[0-9]{2}-[0-9]{2}:[0-9]{2}"></label>
    <label>Afrique (heure d’Abidjan)<input name="phx_hours_africa" value="{{ old('phx_hours_africa', $values['phx_hours_africa']) }}" maxlength="11" pattern="[0-9]{2}:[0-9]{2}-[0-9]{2}:[0-9]{2}"></label>
    <h2 style="margin-top:14px">Automatisations</h2>
    @foreach (['auto_day_before' => 'E-mail pratique la veille de l’événement (10 h)', 'auto_attestations' => 'Attestations envoyées le lendemain aux personnes pointées (9 h)', 'auto_survey' => 'Questionnaire de satisfaction 2 jours après (11 h)', 'auto_weekly' => 'Rapport de la semaine au Gmail central (lundi 8 h)'] as $k => $l)
      <label>{{ $l }}<select name="{{ $k }}"><option value="1" @selected(old($k, $values[$k]) === '1')>Activé</option><option value="0" @selected(old($k, $values[$k]) === '0')>Désactivé</option></select></label>
    @endforeach
    <h2 style="margin-top:14px">Référencement et annonces Google</h2>
    <p class="muted" style="margin:0;font-size:.85rem">Codes fournis par Google Search Console, Bing Webmaster Tools, Google Analytics 4 et Google Ads. Si un identifiant Analytics ou Ads est saisi, le site demande d’abord l’accord des visiteurs (Accepter / Refuser).</p>
    <label>Google Search Console (code de vérification « content »)<input name="seo_google_verification" value="{{ old('seo_google_verification', $values['seo_google_verification']) }}" maxlength="100" placeholder="ex. AbC123…"></label>
    <label>Bing Webmaster Tools (code « msvalidate.01 »)<input name="seo_bing_verification" value="{{ old('seo_bing_verification', $values['seo_bing_verification']) }}" maxlength="100"></label>
    <label>Google Analytics 4 (G-XXXXXXX)<input name="seo_ga4_id" value="{{ old('seo_ga4_id', $values['seo_ga4_id']) }}" maxlength="20" placeholder="G-XXXXXXXXXX"></label>
    <label>Google Ads (AW-XXXXXXXXX)<input name="seo_ads_id" value="{{ old('seo_ads_id', $values['seo_ads_id']) }}" maxlength="20" placeholder="AW-123456789"></label>
    <button class="btn" type="submit">Enregistrer les paramètres</button>
  </div>

  <div class="card form" style="align-content:start">
    <h2>Signataires des courriers</h2>
    <p class="muted" style="margin:0;font-size:.85rem">Bas des lettres et e-mails de partenariat : « Le Président JNUAF &lt;Pays&gt; » ou « La Présidente JNUAF &lt;Pays&gt; », puis le nom.</p>
    @foreach (\App\Models\Setting::SIGNATORY_COUNTRIES as $code => $country)
      <fieldset style="border:1px solid var(--line,#DCE6DD);border-radius:10px;padding:10px 12px;display:grid;gap:8px">
        <legend style="font-weight:700;padding:0 6px">{{ $country }}</legend>
        <label>Fonction
          <select name="sign_{{ $code }}_gender">
            <option value="m" @selected(old("sign_{$code}_gender", $values["sign_{$code}_gender"]) === 'm')>Le Président JNUAF {{ $country }}</option>
            <option value="f" @selected(old("sign_{$code}_gender", $values["sign_{$code}_gender"]) === 'f')>La Présidente JNUAF {{ $country }}</option>
          </select>
        </label>
        <label>Nom affiché
          <input name="sign_{{ $code }}_name" value="{{ old("sign_{$code}_name", $values["sign_{$code}_name"]) }}" maxlength="120" required>
        </label>
      </fieldset>
    @endforeach
    <button class="btn" type="submit">Enregistrer les paramètres</button>
  </div>
</form>
@endsection
