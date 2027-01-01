@php($ce = $errors->cvbox)
    <form class="form-card cand" id="cv-form" method="POST" action="{{ route('cvbox.store') }}" enctype="multipart/form-data" data-validate>
      @csrf
      @if (session('cvbox'))
        <div class="confirm" role="status"><strong>CV bien reçu, merci !</strong><span>{{ session('cvbox') === 'vip' ? 'Il est désormais accessible à nos partenaires.' : 'L’équipe JNUAF le consultera.' }} Un nouveau dépôt avec la même adresse remplace le précédent.</span></div>
      @elseif ($ce->any())
        <div class="alert" role="alert">Votre CV n’a pas pu être envoyé. Corrigez les champs signalés.</div>
      @endif
      <div class="hp" aria-hidden="true"><label>Site web <input name="website" tabindex="-1" autocomplete="off"></label></div>
      @php($box = old('box', request('boite') === 'libre' ? 'libre' : 'vip'))
      <fieldset class="cv-box-choice">
        <legend>Où déposer votre CV ?</legend>
        <label><input type="radio" name="box" value="vip" @checked($box === 'vip')> <span><b>Boîte VIP</b><small>J’ai participé à un événement JNUAF</small></span></label>
        <label><input type="radio" name="box" value="libre" @checked($box === 'libre')> <span><b>Dépôt libre</b><small>Je n’ai pas encore participé</small></span></label>
      </fieldset>
      <div @class(['field', 'cv-badge', 'invalid' => $ce->has('badge_code')]) @if ($box === 'libre') hidden @endif><label for="cv-badge">Identifiant de votre badge *</label><input id="cv-badge" name="badge_code" value="{{ old('badge_code') }}" placeholder="Ex. JNUAF2026-PAR-AB12CD" autocomplete="off"><span class="err">{{ $ce->first('badge_code') }}</span><small class="fine">Il figure sur votre badge et dans votre e-mail de confirmation d’inscription. Utilisez la même adresse e-mail que lors de votre inscription.</small></div>
      <div class="row">
        <div @class(['field', 'invalid' => $ce->has('full_name')])><label for="cv-nom">Nom et prénom *</label><input id="cv-nom" name="full_name" value="{{ old('full_name') }}" autocomplete="name" required><span class="err">{{ $ce->first('full_name') }}</span></div>
        <div @class(['field', 'invalid' => $ce->has('email')])><label for="cv-email">Email *</label><input id="cv-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required><span class="err">{{ $ce->first('email') }}</span></div>
      </div>
      <div class="row">
        <div @class(['field', 'invalid' => $ce->has('phone')])><label for="cv-tel">Téléphone / WhatsApp</label><input id="cv-tel" name="phone" type="tel" value="{{ old('phone') }}"><span class="err">{{ $ce->first('phone') }}</span></div>
        <div @class(['field', 'invalid' => $ce->has('country')])><label for="cv-pays">Pays *</label><select id="cv-pays" name="country">@foreach (config('jnuaf.committee.countries') as $c)<option @selected(old('country') === $c)>{{ $c }}</option>@endforeach</select><span class="err">{{ $ce->first('country') }}</span></div>
      </div>
      <div class="row">
        <div @class(['field', 'invalid' => $ce->has('city')])><label for="cv-ville">Ville</label><input id="cv-ville" name="city" value="{{ old('city') }}"><span class="err">{{ $ce->first('city') }}</span></div>
        <div @class(['field', 'invalid' => $ce->has('level')])><label for="cv-niveau">Niveau *</label><select id="cv-niveau" name="level">@foreach (\App\Models\CvSubmission::LEVELS as $l)<option @selected(old('level') === $l)>{{ $l }}</option>@endforeach</select><span class="err">{{ $ce->first('level') }}</span></div>
      </div>
      <div class="row">
        <div @class(['field', 'invalid' => $ce->has('field')])><label for="cv-domaine">Domaine *</label><input id="cv-domaine" name="field" value="{{ old('field') }}" placeholder="Ex. cybersécurité, data, développement web" required><span class="err">{{ $ce->first('field') }}</span></div>
        <div @class(['field', 'invalid' => $ce->has('seeking')])><label for="cv-recherche">Je recherche *</label><select id="cv-recherche" name="seeking">@foreach (\App\Models\CvSubmission::SEEKING as $k => $l)<option value="{{ $k }}" @selected(old('seeking') === $k)>{{ $l }}</option>@endforeach</select><span class="err">{{ $ce->first('seeking') }}</span></div>
      </div>
      <div @class(['field', 'invalid' => $ce->has('linkedin')])><label for="cv-linkedin">Profil LinkedIn (facultatif)</label><input id="cv-linkedin" name="linkedin" type="url" value="{{ old('linkedin') }}" placeholder="https://www.linkedin.com/in/…"><span class="err">{{ $ce->first('linkedin') }}</span></div>
      <div @class(['field', 'invalid' => $ce->has('cv')])><label for="cv-file">CV (PDF, 2 Mo max) *</label><input id="cv-file" name="cv" type="file" accept="application/pdf" required data-max-kb="{{ config('jnuaf.committee.max_file_kb') }}"><span class="err">{{ $ce->first('cv') }}</span></div>
      <label class="consent" for="cv-consent"><input type="checkbox" id="cv-consent" name="consent" value="1" @checked(old('consent')) required> <span>J’accepte que mon CV soit conservé par la JNUAF et partagé avec ses partenaires pour des offres de stage, d’alternance, d’emploi ou de mentorat.</span></label>
      @if ($ce->has('consent'))<span class="err" style="color:var(--orange);font-weight:600;font-size:.8rem">{{ $ce->first('consent') }}</span>@endif
      <button class="btn btn-orange" type="submit">Déposer mon CV</button>
    </form>
<script>
document.querySelectorAll('input[name="box"]').forEach(function (r) {
  r.addEventListener('change', function () {
    var f = document.querySelector('.cv-badge'), vip = document.querySelector('input[name="box"]:checked').value === 'vip';
    if (f) { f.hidden = !vip; f.querySelector('input').required = vip; }
  });
});
</script>
