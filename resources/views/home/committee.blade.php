@php($ce = $errors->committee)
      <form class="form-card cand" id="candidature" method="POST" action="{{ route('committee.store') }}" enctype="multipart/form-data" data-validate>
        @csrf
        @if (session('committee'))
          <div class="confirm" role="status">
            <strong>Candidature envoyée, merci !</strong>
            <span>Pôle souhaité : {{ session('committee.pole') }}. Un email de confirmation vient de vous être envoyé ; le Bureau de Pilotage reviendra vers vous.</span>
          </div>
        @elseif ($ce->any())
          <div class="alert" role="alert">Votre candidature n'a pas pu être envoyée. Corrigez les champs signalés.</div>
        @endif

        <div class="hp" aria-hidden="true"><label>Site web <input name="website" tabindex="-1" autocomplete="off"></label></div>
        <div class="row">
          <div @class(['field', 'invalid' => $ce->has('full_name')])><label for="c-nom">Nom et prénom *</label><input id="c-nom" name="full_name" value="{{ old('full_name') }}" autocomplete="name" placeholder="Ex. Aya Kouassi" required minlength="3"><span class="err">{{ $ce->first('full_name') }}</span></div>
          <div @class(['field', 'invalid' => $ce->has('email')])><label for="c-email">Email *</label><input id="c-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" placeholder="nom@domaine.ci" required><span class="err">{{ $ce->first('email') }}</span></div>
        </div>
        <div class="row">
          <div @class(['field', 'invalid' => $ce->has('phone')])><label for="c-tel">WhatsApp *</label><input id="c-tel" name="phone" type="tel" value="{{ old('phone') }}" placeholder="+225 07 …" required pattern="\+?[0-9 ().\-]{8,20}"><span class="err">{{ $ce->first('phone') }}</span></div>
          <div @class(['field', 'invalid' => $ce->has('linkedin')])><label for="c-linkedin">Profil LinkedIn *</label><input id="c-linkedin" name="linkedin" type="url" value="{{ old('linkedin') }}" placeholder="https://www.linkedin.com/in/votre-profil" required data-linkedin><span class="err">{{ $ce->first('linkedin') }}</span></div>
          <div @class(['field', 'invalid' => $ce->has('country')])><label for="c-pays">Pays *</label>
            <select id="c-pays" name="country">@foreach (config('jnuaf.committee.countries') as $country)<option @selected(old('country') === $country)>{{ $country }}</option>@endforeach</select><span class="err">{{ $ce->first('country') }}</span></div>
          {{-- Ville : seules les villes où la JNUAF est présente dans le pays choisi (gérées dans Admin → Territoires). --}}
          @php($cityList = \App\Models\Territory::active()->get(['id', 'city', 'country']))
          <div @class(['field', 'invalid' => $ce->has('territory_id')])><label for="c-ville">Ville de candidature *</label>
            <select id="c-ville" name="territory_id" required><option value="">Choisissez d’abord le pays…</option>@foreach ($cityList as $t)<option value="{{ $t->id }}" data-country="{{ $t->country }}" @selected((int) old('territory_id') === (int) $t->id)>{{ $t->city }}</option>@endforeach</select><span class="err">{{ $ce->first('territory_id') }}</span></div>
          <script>
          (function () {
            var c = document.getElementById('c-pays'), v = document.getElementById('c-ville'); if (!c || !v) return;
            var all = Array.prototype.slice.call(v.querySelectorAll('option[data-country]'));
            function sync() {
              var kept = 0;
              all.forEach(function (o) { var ok = o.dataset.country === c.value; o.hidden = !ok; o.disabled = !ok; if (ok) kept++; if (!ok && o.selected) v.value = ''; });
              v.options[0].textContent = kept ? 'Choisissez votre ville…' : 'Aucune ville ouverte dans ce pays pour le moment';
              if (kept === 1 && !v.value) { all.forEach(function (o) { if (!o.disabled) v.value = o.value; }); }
            }
            c.addEventListener('change', sync); sync();
          })();
          </script>
        </div>
        <div @class(['field', 'invalid' => $ce->has('pole')])><label for="c-pole">Pôle souhaité *</label>
          <select id="c-pole" name="pole">@foreach (config('jnuaf.committee.poles') as $pole)<option @selected(old('pole') === $pole)>{{ $pole }}</option>@endforeach</select><span class="err">{{ $ce->first('pole') }}</span></div>
        <div class="row">
          <div @class(['field', 'invalid' => $ce->has('cv')])><label for="c-cv">CV (PDF, 2 Mo max) *</label><input id="c-cv" name="cv" type="file" accept="application/pdf" required data-max-kb="{{ config('jnuaf.committee.max_file_kb') }}"><span class="err">{{ $ce->first('cv') }}</span></div>
          <div @class(['field', 'invalid' => $ce->has('letter')])><label for="c-lm">Lettre de motivation (PDF, 2 Mo max) *</label><input id="c-lm" name="letter" type="file" accept="application/pdf" required data-max-kb="{{ config('jnuaf.committee.max_file_kb') }}"><span class="err">{{ $ce->first('letter') }}</span></div>
        </div>
        
<div @class(['field', 'invalid' => $ce->has('photo')])>

          <label for="c-photo">Photo de profil (portrait, JPG, PNG ou WebP, 8 Mo max) *</label>

          <input id="c-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" data-max-kb="8192" required>

          <span class="note">Elle servira &agrave; votre carte de membre et &agrave; votre profil si vous &ecirc;tes retenu(e).</span>

          <span class="err">{{ $ce->first('photo') }}</span>

        </div> 
<label class="consent" for="c-photo-public"><input type="checkbox" id="c-photo-public" name="photo_public" value="1" @checked(old('photo_public'))> <span>(Facultatif) J'accepte que ma photo, mon nom et mon p&ocirc;le soient affich&eacute;s publiquement sur la page &Eacute;quipe du site si ma candidature est retenue. Je peux retirer cet accord &agrave; tout moment.</span></label>

        <label class="consent" for="c-consent"><input type="checkbox" id="c-consent" name="consent" value="1" @checked(old('consent')) required> <span>J'accepte que ma candidature soit conservée par le Bureau de Pilotage pendant la durée du recrutement.</span></label>
        @if ($ce->has('consent'))<span class="err" style="color:var(--orange);font-weight:600;font-size:.8rem">{{ $ce->first('consent') }}</span>@endif
        <button class="btn btn-green" type="submit">Envoyer ma candidature</button>
      </form>
      <div class="cond"><p><b>Conditions :</b> un CV et une lettre de motivation. Déposez-les ci-dessous : votre candidature arrive directement au Bureau de Pilotage.</p></div>
    <div class="rg-contact">
      <p class="note-dark">Vous préférez WhatsApp ? Les numéros restent disponibles :</p>
      <div class="contact-strip">
        @foreach (config('jnuaf.contacts') as $key => $c)
          <div class="contact"><small>{{ $c['label'] }}</small><span class="num" id="num-{{ $key }}">{{ $c['phone'] }}</span><button type="button" data-copy="num-{{ $key }}">Copier le numéro</button><a href="https://wa.me/{{ $c['whatsapp'] }}" rel="noopener" target="_blank">Ouvrir WhatsApp ↗</a></div>
        @endforeach
      </div>
      <p class="script" style="font-size:1.6rem">Intéressé(e) ? <span class="o">Faites partie de l'aventure !</span></p>
    </div>
    <div class="pf-top">
    <div class="sec-head phead"><p class="eyebrow">Tournée du Numérique</p><h2>Devenez <span class="o">Point focal</span> dans votre ville</h2>
      <p class="lede">Représentant(e) officiel(le) de JNUAF dans sa ville, le Point focal coordonne les activités locales de la Tournée du Numérique, sous la supervision du Bureau de Pilotage. Mandat bénévole d’un an, renouvelable.</p></div>
    <figure class="pf-photo"><img src="{{ asset('images/site/points-focaux.jpeg') }}" alt="Équipe de la JNUAF Paris 2026" width="480" height="320" loading="lazy"></figure>
    </div>
    <div class="pf-grid">
      <article class="pf-card"><h3>Missions</h3><ul><li>Organiser conférences, ateliers et visites d’établissements</li><li>Mobiliser collégiennes, lycéennes et étudiantes</li><li>Nouer les partenariats locaux (écoles, mairies, entreprises)</li><li>Animer l’équipe de bénévoles et transmettre les bilans</li></ul></article>
      <article class="pf-card"><h3>Profil</h3><ul><li>Étudiant(e) en fin de cycle ou jeune professionnel(le)</li><li>Au moins 1 an d’expérience associative ou de projet</li><li>Bonne connaissance de l’écosystème de sa ville</li><li>Leadership, organisation, aisance à l’oral et à l’écrit</li></ul></article>
      <article class="pf-card"><h3>Villes recherchées</h3><p class="pf-cities">Dijon · Angers · Brest · Casablanca · Bouaké · Dakar</p><p class="pf-note">Candidatures féminines vivement encouragées.</p>
        <a class="btn btn-orange cta-glow" href="#candidature" data-pole="Point focal / délégation territoriale">Candidater comme Point focal &rarr;</a></article>
    </div>
<script>
document.addEventListener('click', function (e) {
  var a = e.target.closest('[data-pole]');
  if (!a) return;
  var sel = document.getElementById('c-pole');
  if (sel) { sel.value = a.getAttribute('data-pole'); sel.dispatchEvent(new Event('change')); }
});
</script>
