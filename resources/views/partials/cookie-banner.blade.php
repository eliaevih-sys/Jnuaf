@php($trackers = array_values(array_filter([config('jnuaf.seo.ga4_id'), config('jnuaf.seo.ads_id')])))
{{-- Lot 37 : bandeau de consentement toujours proposé (Accepter / Refuser). Les outils Google ne se chargent qu'après « Accepter ». --}}
<div id="consent-banner" class="consent-banner" role="dialog" aria-live="polite" aria-label="Votre choix sur les cookies" hidden>
  <div class="consent-ico" aria-hidden="true">🍪</div>
  <div class="consent-txt">
    <b>Vos cookies, votre choix</b>
    <p>Nous utilisons des cookies indispensables au fonctionnement du site.@if ($trackers) Avec votre accord, nous mesurons aussi l’audience et l’efficacité de nos annonces (Google).@else Aucun cookie publicitaire n’est utilisé.@endif <a href="{{ route('cookies') }}">En savoir plus</a></p>
  </div>
  <div class="consent-act">
    <button type="button" class="consent-no" data-consent="denied">Refuser</button>
    <button type="button" class="consent-yes" data-consent="granted">Accepter</button>
  </div>
</div>
<style>
  .consent-banner{position:fixed;left:50%;bottom:16px;transform:translateX(-50%);z-index:70;width:min(640px,calc(100vw - 24px));display:flex;align-items:center;gap:14px;padding:14px 16px;border-radius:18px;background:var(--card,#fff);color:var(--ink,#13281A);border:1px solid var(--line,#DCE6DD);box-shadow:0 24px 60px -24px rgba(0,0,0,.55);animation:consent-in .4s cubic-bezier(.2,.8,.2,1)}
  .consent-banner[hidden]{display:none}
  .consent-ico{font-size:1.8rem}
  .consent-txt{flex:1;min-width:0}.consent-txt b{display:block;margin-bottom:2px}.consent-txt p{margin:0;font-size:.86rem;line-height:1.45}
  .consent-txt a{color:var(--green-deep,#14592A);font-weight:700}
  .consent-act{display:flex;gap:8px;flex-wrap:wrap}
  .consent-act button{border:0;border-radius:999px;padding:9px 16px;font:700 .9rem inherit;cursor:pointer}
  .consent-no{background:transparent;color:var(--ink,#13281A);border:1.5px solid var(--line,#DCE6DD)!important}
  .consent-yes{background:var(--green-deep,#14592A);color:#fff}
  @keyframes consent-in{from{opacity:0;transform:translate(-50%,16px)}to{opacity:1;transform:translateX(-50%)}}
  @media (max-width:560px){.consent-banner{flex-wrap:wrap;bottom:10px}.consent-act{width:100%}.consent-act button{flex:1}}
</style>
<script>
(function () {
  var ids = @json($trackers), KEY = 'jnuaf_consent_v2', b = document.getElementById('consent-banner');
  function get() { try { return localStorage.getItem(KEY); } catch (e) { return null; } }
  function set(v) { try { localStorage.setItem(KEY, v); } catch (e) {} document.cookie = KEY + '=' + v + ';path=/;max-age=' + (60 * 60 * 24 * 180) + ';SameSite=Lax'; }
  window.dataLayer = window.dataLayer || [];
  function gtag() { window.dataLayer.push(arguments); }
  window.gtag = gtag;
  gtag('consent', 'default', { ad_storage: 'denied', analytics_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' });
  function load() {
    if (!ids.length || window.__jnuafTags) return; window.__jnuafTags = true;
    gtag('consent', 'update', { ad_storage: 'granted', analytics_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'denied' });
    var s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(ids[0]); document.head.appendChild(s);
    gtag('js', new Date()); ids.forEach(function (id) { gtag('config', id, { anonymize_ip: true }); });
  }
  var c = get();
  if (c === 'granted') load(); else if (c !== 'denied' && b) b.hidden = false;
  if (b) b.querySelectorAll('[data-consent]').forEach(function (btn) {
    btn.addEventListener('click', function () { set(btn.dataset.consent); b.hidden = true; if (btn.dataset.consent === 'granted') load(); });
  });
  window.jnuafConsentReset = function () { try { localStorage.removeItem(KEY); } catch (e) {} document.cookie = KEY + '=;path=/;max-age=0'; location.reload(); };
})();
</script>
