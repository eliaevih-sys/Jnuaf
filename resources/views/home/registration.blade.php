@php
  $profile = old('profile', 'participante');
  $branch = \App\Enums\Profile::tryFrom($profile)?->branch() ?? 'participante';
  $f = fn (string $name) => ['field', 'invalid' => $errors->has($name)];
@endphp
    @if (! $registrationsOpen)
      <div class="closed"><h3>Les inscriptions sont fermées.</h3><p>Suivez nos annonces pour la prochaine édition.</p></div>
    @elseif (session('registration'))
      <div class="form-card">
        <div class="confirm" role="status">
          @if (session('registration.parent'))
            <strong>Merci {{ session('registration.first_name') }} ! Il reste une étape.</strong>
            <span>Comme tu as moins de 15 ans, ton parent vient de recevoir un e-mail pour donner son accord. Dès qu’il l’aura validé, ton badge t’arrive par e-mail à <b>{{ session('registration.email') }}</b>.</span>
          @elseif (session('registration.pending'))
            <strong>Merci {{ session('registration.first_name') }}, votre candidature est bien reçue.</strong>
            <span>Le Bureau de Pilotage l’étudie : vous recevrez la réponse par e-mail à <b>{{ session('registration.email') }}</b>, avec votre badge si elle est retenue.</span>
          @elseif (session('registration.waitlisted'))
            <strong>Merci {{ session('registration.first_name') }}, vous êtes sur liste d'attente.</strong>
            <span>Toutes les places de {{ session('registration.city') }} sont prises pour le moment. Dès qu'une place se libère, elle vous est attribuée automatiquement et votre badge arrive par email à <b>{{ session('registration.email') }}</b>.</span>
          @else
            <strong>Inscription confirmée, merci {{ session('registration.first_name') }} !</strong>
            <span>Un email de confirmation vient d'être envoyé à <b>{{ session('registration.email') }}</b> avec votre badge PDF et votre lien personnel pour modifier ou annuler votre inscription.</span>
            <span>Identifiant de badge : <code>{{ session('registration.badge_code') }}</code></span>
          @endif
        </div>
        <a class="btn btn-orange" href="{{ route('v2.register') }}">Inscrire une autre personne</a>
      </div>
    @else
      <form class="form-card" id="regForm" method="POST" enctype="multipart/form-data" action="{{ route('registration.store') }}" novalidate data-validate>
        @csrf
        @if ($errors->any())
          <div class="alert" role="alert">
            @if ($errors->has('email') && str_contains($errors->first('email'), 'existe déjà'))
              <strong>{{ $errors->first('email') }}</strong>
            @else
              Votre inscription n'a pas pu être envoyée. Corrigez les champs signalés.
            @endif
          </div>
        @endif
        {{-- Lot 34 : progression du formulaire (se remplit au fil de la saisie). --}}
        <div class="reg-progress" aria-hidden="true">
          <ol><li data-step="1" class="on">Profil</li><li data-step="2">Coordonnées</li><li data-step="3">Validation</li></ol>
          <div class="reg-bar"><span id="regBar"></span></div>
        </div>
        <div class="hp" aria-hidden="true"><label>Site web <input name="website" tabindex="-1" autocomplete="off"></label></div>

        <div class="field">
          <span class="legend">Je m'inscris en tant que *</span>
          @php($profileInfo = ['participante' => ['🙋', 'Je viens apprendre et rencontrer'], 'benevole' => ['🤝', 'J’aide à l’organisation'], 'mentor' => ['🧭', 'J’accompagne des participantes'], 'intervenante' => ['🎤', 'Je prends la parole']])
          <div class="seg reg-profiles" role="radiogroup">
            @foreach ($profiles as $p)
              <input type="radio" name="profile" id="pr-{{ $p->value }}" value="{{ $p->value }}" data-branch="{{ $p->branch() }}" @checked($profile === $p->value)><label for="pr-{{ $p->value }}"><span class="rp-ico" aria-hidden="true">{{ $profileInfo[$p->value][0] ?? '✨' }}</span><b>{{ $p->label() }}</b><small>{{ $profileInfo[$p->value][1] ?? '' }}</small></label>
            @endforeach
          </div>
        </div>
        {{-- Civilité facultative : sert à accorder l'attestation (participante / participant). --}}
        <div class="field"><span class="legend">Civilité (facultatif)</span>
          <div class="seg" role="radiogroup" aria-label="Civilité">
            <input type="radio" name="civility" id="civ-f" value="f" @checked(old('civility') === 'f')><label for="civ-f">Madame</label>
            <input type="radio" name="civility" id="civ-m" value="m" @checked(old('civility') === 'm')><label for="civ-m">Monsieur</label>
            <input type="radio" name="civility" id="civ-x" value="" @checked(old('civility', '') === '')><label for="civ-x">Ne pas préciser</label>
          </div>
        </div>
        <div class="row">
          <div @class($f('last_name'))><label for="f-nom">Nom *</label><input id="f-nom" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" required minlength="2"><span class="err">@error('last_name'){{ $message }}@enderror</span></div>
          <div @class($f('first_name'))><label for="f-prenom">Prénom *</label><input id="f-prenom" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" required minlength="2"><span class="err">@error('first_name'){{ $message }}@enderror</span></div>
        </div>
        <div class="row">
          <div @class($f('email'))><label for="f-email">Email *</label><input id="f-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" placeholder="nom@domaine.ci" required><span class="err">@error('email'){{ $message }}@enderror</span></div>
          <div @class($f('phone'))><label for="f-tel">Téléphone *</label><input id="f-tel" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" placeholder="+225 07 …" required pattern="\+?[0-9 ().\-]{8,20}"><span class="err">@error('phone'){{ $message }}@enderror</span></div>
        </div>
        <div class="row">
          <div @class($f('territory_id'))><label for="f-terr">Territoire *</label>
            <select id="f-terr" name="territory_id" required>
              @foreach ($territories as $t)<option value="{{ $t->id }}" @selected(old('territory_id') !== null ? (int) old('territory_id') === $t->id : strtoupper((string) request('territoire')) === $t->code)>{{ $t->city }} ({{ $t->country }}){{ in_array($t->id, $fullTerritoryIds) ? ' · complet, liste d\'attente' : '' }}</option>@endforeach
            </select><span class="err">@error('territory_id'){{ $message }}@enderror</span></div>
          <div @class($f('city'))><label for="f-ville">Ville *</label><input id="f-ville" name="city" value="{{ old('city') }}" required minlength="2"><span class="err">@error('city'){{ $message }}@enderror</span></div>
        </div>

        <div class="branch" data-branch="participante" @if ($branch !== 'participante') hidden @endif>
          <span class="legend">Participant(e)</span>
          <div @class($f('organization'))><label for="f-univ">Université / structure</label><input id="f-univ" name="organization" value="{{ old('organization') }}"><span class="err">@error('organization'){{ $message }}@enderror</span></div>
          <div @class($f('motivation'))><label for="f-motiv">Motivation et attentes</label><textarea id="f-motiv" name="motivation" maxlength="1500">{{ old('motivation') }}</textarea><span class="err">@error('motivation'){{ $message }}@enderror</span></div>
        </div>
        <div class="branch" data-branch="benevole" @if ($branch !== 'benevole') hidden @endif>
          <span class="legend">Bénévole</span>
          <div @class($f('skills'))><label for="f-comp">Compétences</label><input id="f-comp" name="skills" value="{{ old('skills') }}" placeholder="Accueil, logistique, communication…"><span class="err">@error('skills'){{ $message }}@enderror</span></div>
          <div @class($f('availability'))><label for="f-dispo">Disponibilités</label><input id="f-dispo" name="availability" value="{{ old('availability') }}" placeholder="Jours et créneaux"><span class="err">@error('availability'){{ $message }}@enderror</span></div>
          <div @class($f('experience'))><label for="f-exp">Expérience</label><textarea id="f-exp" name="experience" maxlength="1500" placeholder="Événements auxquels vous avez déjà contribué">{{ old('experience') }}</textarea><span class="err">@error('experience'){{ $message }}@enderror</span></div>
        </div>
        <div class="branch" data-branch="speaker" @if ($branch !== 'speaker') hidden @endif>
          <span class="legend">Mentor / Intervenant(e)</span>
          <div @class($f('expertise'))><label for="f-dom">Domaine d'expertise *</label><input id="f-dom" name="expertise" value="{{ old('expertise') }}" placeholder="Ex. cybersécurité, data, développement web"><span class="err">@error('expertise'){{ $message }}@enderror</span></div>
          <div @class($f('bio'))><label for="f-bio">Biographie courte *</label><textarea id="f-bio" name="bio" maxlength="1500" placeholder="3 à 5 lignes">{{ old('bio') }}</textarea><span class="err">@error('bio'){{ $message }}@enderror</span></div>
          <div @class($f('topic'))><label for="f-theme">Thématique proposée <span data-only="intervenante">*</span></label><input id="f-theme" name="topic" value="{{ old('topic') }}" placeholder="Titre de la session"><span class="err">@error('topic'){{ $message }}@enderror</span></div>

          <div @class($f('photo'))><label for="f-photo">Photo (portrait, JPG, PNG ou WebP, 8 Mo max, facultatif)</label><input id="f-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"><span class="note">Utilis&eacute;e uniquement par l&#39;organisation pour pr&eacute;parer votre pr&eacute;sentation et votre badge.</span><span class="err">@error('photo'){{ $message }}@enderror</span></div>

          <div @class($f('cv'))><label for="f-cv">CV (PDF, 4 Mo max, facultatif)</label><input id="f-cv" name="cv" type="file" accept="application/pdf"><span class="err">@error('cv'){{ $message }}@enderror</span></div>
        </div>

        <div @class($f('accessibility_needs'))><label for="f-access">Besoins spécifiques (accessibilité, facultatif)</label><input id="f-access" name="accessibility_needs" value="{{ old('accessibility_needs') }}" placeholder="Ex. accès en fauteuil, interprète LSF…"></div>
        <label class="consent" for="f-consent"><input type="checkbox" id="f-consent" name="consent_data" value="1" @checked(old('consent_data')) required> <span>J'accepte que mes données soient utilisées pour l'organisation de la JNUAF (<a href="{{ route('v2.legal') }}">politique de confidentialité</a>). Je peux demander leur consultation ou leur suppression à tout moment. *</span></label>
        @error('consent_data')<span class="err" style="color:var(--orange);font-weight:600;font-size:.8rem">{{ $message }}</span>@enderror
        {{-- Lot 39 : moins de 15 ans → accord d'un parent demandé par e-mail. --}}
        <label class="consent" for="f-u15"><input type="checkbox" id="f-u15" name="under15" value="1" @checked(old('under15'))> <span>J’ai moins de 15 ans (un parent devra donner son accord)</span></label>
        <div class="row u15-box" id="u15-box" @if (! old('under15')) hidden @endif>
          <div @class(['field', 'invalid' => $errors->has('parent_name')])><label for="f-pname">Nom d’un parent *</label><input id="f-pname" name="parent_name" value="{{ old('parent_name') }}" maxlength="120"><span class="err">{{ $errors->first('parent_name') }}</span></div>
          <div @class(['field', 'invalid' => $errors->has('parent_email')])><label for="f-pmail">E-mail du parent *</label><input id="f-pmail" type="email" name="parent_email" value="{{ old('parent_email') }}" maxlength="150"><span class="err">{{ $errors->first('parent_email') }}</span></div>
        </div>
        @if ($errors->has('under15'))<span class="err" style="color:var(--orange);font-weight:600;font-size:.8rem">{{ $errors->first('under15') }}</span>@endif
        <script>(function () { var c = document.getElementById('f-u15'), b = document.getElementById('u15-box'); if (!c || !b) return; function t() { b.hidden = !c.checked; b.querySelectorAll('input').forEach(function (i) { i.required = c.checked; }); } c.addEventListener('change', t); t(); })();</script>
        <label class="consent" for="f-image"><input type="checkbox" id="f-image" name="consent_image" value="1" @checked(old('consent_image'))> <span>J'autorise la JNUAF à publier des photos et vidéos sur lesquelles j'apparais (site, galerie, réseaux sociaux). Facultatif.</span></label>
        <button class="btn btn-orange cta-glow reg-submit" type="submit">Envoyer mon inscription <span aria-hidden="true">&rarr;</span></button>
      </form>
      <script>
      (function () {
        var form = document.getElementById('regForm'); if (!form) return;
        var bar = document.getElementById('regBar'), steps = form.querySelectorAll('.reg-progress li');
        function visibleRequired() {
          return Array.prototype.filter.call(form.querySelectorAll('[required]'), function (el) { return el.offsetParent !== null && el.type !== 'checkbox'; });
        }
        function update() {
          var req = visibleRequired(), filled = req.filter(function (el) { return el.value && el.value.trim() !== '' && (!el.checkValidity || el.checkValidity()); }).length;
          var consent = form.querySelector('#f-consent');
          var pct = Math.round(((filled + (consent && consent.checked ? 1 : 0)) / (req.length + 1)) * 100);
          bar.style.width = Math.max(8, pct) + '%';
          steps.forEach(function (s) { var n = +s.dataset.step; s.classList.toggle('on', n === 1 || (n === 2 && pct > 15) || (n === 3 && pct >= 90)); });
        }
        form.addEventListener('input', update); form.addEventListener('change', update); update();
        form.addEventListener('submit', function () { var b = form.querySelector('.reg-submit'); if (b && !form.querySelector('.invalid')) { b.classList.add('is-sending'); } });
      })();
      </script>
      <script>
      (function () {
        var img = document.getElementById('regPhoto');
        if (!img) return;
        function sync() {
          var p = document.querySelector('input[name="profile"]:checked');
          img.src = p && p.value === 'intervenante' ? img.dataset.intervenante : img.dataset.default;
        }
        document.addEventListener('change', function (e) { if (e.target && e.target.name === 'profile') sync(); });
        sync();
      })();
      </script>
    @endif
