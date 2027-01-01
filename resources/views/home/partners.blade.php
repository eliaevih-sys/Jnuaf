@php($pe = $errors->partner)
    <form class="form-card cand" id="partner-form" method="POST" action="{{ route('partners.store') }}" data-validate>
      @csrf
      @if (session('partner'))
        <div class="confirm" role="status"><strong>Merci, votre proposition est bien transmise.</strong><span>L'équipe Partenariats &amp; Sponsoring reviendra vers {{ session('partner.organization') }} rapidement. Un email de confirmation vient de vous être envoyé.</span></div>
      @elseif ($pe->any())
        <div class="alert" role="alert">Votre demande n'a pas pu être envoyée. Corrigez les champs signalés.</div>
      @endif
      <div class="hp" aria-hidden="true"><label>Site web <input name="website" tabindex="-1" autocomplete="off"></label></div>
      {{-- Lot 39 : tunnel en 4 étapes (sans JavaScript, tout s'affiche d'un bloc). --}}
      <ol class="pt-steps" aria-hidden="true"><li class="on">Pourquoi</li><li>Organisation</li><li>Contact</li><li>Projet</li></ol>
      <div class="pt-step" data-step="1">
        <fieldset class="field"><legend class="legend">Quelle(s) offre(s) vous intéresse(nt) ?</legend>
          <div class="pt-offers">@foreach (config('jnuaf.partners.offers') as $k => [$l, $d])<label class="pt-offer"><input type="checkbox" name="offers[]" value="{{ $k }}" @checked(in_array($k, old('offers', [])))><span><b>{{ $l }}</b><small>{{ $d }}</small></span></label>@endforeach</div>
        </fieldset>
      <fieldset @class(['field', 'types', 'invalid' => $pe->has('types')])>
          <legend class="legend">Forme(s) de partenariat envisagée(s) *</legend>
          @foreach (config('jnuaf.partners.types') as $value => $label)
            <label class="consent"><input type="checkbox" name="types[]" value="{{ $value }}" @checked(in_array($value, old('types', [])))> <span>{{ $label }}</span></label>
          @endforeach
          <span class="err">{{ $pe->first('types') }}</span>
        </fieldset>
        <div class="pt-nav"><button type="button" class="btn btn-orange pt-next">Suivant →</button></div>
      </div>
      <div class="pt-step" data-step="2">
        <div class="field"><label for="p-otype">Type d’organisation</label><select id="p-otype" name="org_type"><option value="">—</option>@foreach (config('jnuaf.partners.org_types') as $k => $l)<option value="{{ $k }}" @selected(old('org_type') === $k)>{{ $l }}</option>@endforeach</select></div>
      <div class="row">
        <div @class(['field', 'invalid' => $pe->has('organization')])><label for="p-org">Organisation *</label><input id="p-org" name="organization" value="{{ old('organization') }}" autocomplete="organization" required minlength="2"><span class="err">{{ $pe->first('organization') }}</span></div>
        <div @class(['field', 'invalid' => $pe->has('country')])><label for="p-pays">Pays *</label><input id="p-pays" name="country" value="{{ old('country') }}" autocomplete="country-name" required><span class="err">{{ $pe->first('country') }}</span></div>
      </div>
        <div class="pt-nav"><button type="button" class="btn btn-ghost pt-prev">← Précédent</button><button type="button" class="btn btn-orange pt-next">Suivant →</button></div>
      </div>
      <div class="pt-step" data-step="3">
      <div class="row">
        <div @class(['field', 'invalid' => $pe->has('contact_name')])><label for="p-nom">Nom du contact *</label><input id="p-nom" name="contact_name" value="{{ old('contact_name') }}" autocomplete="name" required minlength="3"><span class="err">{{ $pe->first('contact_name') }}</span></div>
        <div @class(['field', 'invalid' => $pe->has('job_title')])><label for="p-fct">Fonction</label><input id="p-fct" name="job_title" value="{{ old('job_title') }}" autocomplete="organization-title"><span class="err">{{ $pe->first('job_title') }}</span></div>
      </div>
      <div class="row">
        <div @class(['field', 'invalid' => $pe->has('email')])><label for="p-email">Email *</label><input id="p-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required><span class="err">{{ $pe->first('email') }}</span></div>
        <div @class(['field', 'invalid' => $pe->has('phone')])><label for="p-tel">Téléphone</label><input id="p-tel" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" pattern="\+?[0-9 ().\-]{8,20}"><span class="err">{{ $pe->first('phone') }}</span></div>
      </div>
        <div class="pt-nav"><button type="button" class="btn btn-ghost pt-prev">← Précédent</button><button type="button" class="btn btn-orange pt-next">Suivant →</button></div>
      </div>
      <div class="pt-step" data-step="4">
      <div @class(['field', 'invalid' => $pe->has('message')])><label for="p-msg">Votre projet *</label><textarea id="p-msg" name="message" required minlength="10" maxlength="3000" placeholder="Objectifs, territoires visés, calendrier…">{{ old('message') }}</textarea><span class="err">{{ $pe->first('message') }}</span></div>
      <label class="consent" for="p-consent"><input type="checkbox" id="p-consent" name="consent" value="1" @checked(old('consent')) required> <span>J'accepte que ces informations soient utilisées par JNUAF pour me recontacter au sujet de ce partenariat.</span></label>
      @if ($pe->has('consent'))<span class="err" style="color:var(--orange);font-weight:600;font-size:.8rem">{{ $pe->first('consent') }}</span>@endif
      <div class="pt-nav"><button type="button" class="btn btn-ghost pt-prev">← Précédent</button><button class="btn btn-orange" type="submit">Proposer un partenariat</button></div>
      </div>
      <script>
      (function () {
        var form = document.getElementById('partner-form'); if (!form) return;
        var steps = form.querySelectorAll('.pt-step'), dots = form.querySelectorAll('.pt-steps li'), cur = 1;
        if (form.querySelector('.invalid')) return; // erreurs du serveur : tout reste affiché
        form.classList.add('pt-on');
        function show(n) { cur = n; steps.forEach(function (s) { s.hidden = +s.dataset.step !== n; }); dots.forEach(function (d, i) { d.classList.toggle('on', i < n); }); form.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
        function ok(n) {
          var s = form.querySelector('.pt-step[data-step="' + n + '"]'), good = true;
          s.querySelectorAll('input[required],select[required],textarea[required]').forEach(function (i) { if (!i.checkValidity()) { good = false; i.reportValidity(); } });
          if (n === 1 && !s.querySelector('input[name="types[]"]:checked')) { good = false; alert('Choisissez au moins une forme de partenariat.'); }
          return good;
        }
        form.addEventListener('click', function (e) {
          if (e.target.classList.contains('pt-next') && ok(cur)) show(cur + 1);
          if (e.target.classList.contains('pt-prev')) show(cur - 1);
        });
        show(1);
      })();
      </script>
    </form>
