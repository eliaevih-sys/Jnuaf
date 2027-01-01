{{-- Invitation à s'inscrire (toutes les pages publiques) : panneau à droite (ordinateur) qui se replie en bouton après 5 s ; fenêtre en bas d'écran sur téléphone. --}}
@if (config('jnuaf.registrations_open', true))
<aside class="nudge" id="nudge" hidden aria-label="Inscriptions JNUAF {{ config('jnuaf.edition') }}">
  <button type="button" class="nudge-close" aria-label="Fermer">&times;</button>
  <p class="nudge-kicker">JNUAF {{ config('jnuaf.edition') }}</p>
  <p class="nudge-title">Les inscriptions sont ouvertes&nbsp;!</p>
  <p class="nudge-text">Conférences, ateliers, mentorat et réseau : réservez votre place, c’est gratuit et rapide.</p>
  <a class="btn btn-orange cta-glow" href="{{ route('v2.register') }}">Je m’inscris &rarr;</a>
  <span class="nudge-gauge" aria-hidden="true"><span></span></span>
</aside>
<a class="nudge-pill" id="nudgePill" href="{{ route('v2.register') }}" hidden>Je m’inscris</a>
<script>
(function () {
  var box = document.getElementById('nudge'), pill = document.getElementById('nudgePill');
  if (!box) return;
  var store = { get: function (k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } }, set: function (k, v) { try { sessionStorage.setItem(k, v); } catch (e) {} } };
  var mobile = window.matchMedia('(max-width: 760px)').matches;
  function collapse() { box.classList.remove('open'); setTimeout(function () { box.hidden = true; if (!mobile) pill.hidden = false; }, 350); store.set('jnuafNudge', 'seen'); }
  box.querySelector('.nudge-close').addEventListener('click', collapse);
  if (store.get('jnuafNudge')) { if (!mobile) pill.hidden = false; return; }
  setTimeout(function () {
    box.hidden = false; box.classList.toggle('sheet', mobile);
    requestAnimationFrame(function () { box.classList.add('open'); });
    if (!mobile) setTimeout(collapse, 5400); // la jauge se vide en 5 s, puis le panneau se replie en bouton
  }, 1500);
})();
</script>
@endif
