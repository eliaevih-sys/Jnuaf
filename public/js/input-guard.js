/* Lot 34 : chaque champ n'accepte que ce qui est attendu, dès la saisie (le serveur revérifie toujours). */
(function () {
  'use strict';
  var rules = [
    { sel: 'input[type=tel], input[name=phone], input[name=whatsapp]', bad: /[^0-9+ ().\-]/g, max: 20, mode: 'tel' },
    { sel: 'input[data-only=digits], input[autocomplete=one-time-code][inputmode=numeric]', bad: /[^0-9]/g, max: 8, mode: 'numeric' },
    { sel: 'input[data-only=code]', bad: /[^A-Za-z0-9\-]/g, max: 20 },
    { sel: 'input[name=first_name], input[name=last_name], input[name=full_name], input[name=contact_name]', bad: /[0-9<>{}\[\]\\\/@#$%^*=+_|~`";:!?]/g, max: 80 },
    { sel: 'input[type=email], input[name=email]', bad: /\s/g, max: 190, mode: 'email' },
    { sel: 'input[type=url]', bad: /\s/g, max: 255, mode: 'url' }
  ];
  function apply(el, r) {
    if (el.dataset.guarded) return; el.dataset.guarded = '1';
    if (r.mode && !el.getAttribute('inputmode')) el.setAttribute('inputmode', r.mode);
    var max = parseInt(el.getAttribute('maxlength') || '0', 10);
    if (!max || max > r.max) el.setAttribute('maxlength', String(r.max));
    el.addEventListener('input', function () {
      var v = el.value, c = v.replace(r.bad, '');
      if (c !== v) {
        var pos = el.selectionStart - (v.length - c.length);
        el.value = c;
        try { el.setSelectionRange(pos, pos); } catch (e) {}
        el.classList.add('guard-flash'); setTimeout(function () { el.classList.remove('guard-flash'); }, 350);
      }
    });
  }
  /* Lot 35 : mots de passe masqués, avec un bouton « Afficher » / « Masquer ». */
  function eye(el) {
    if (el.dataset.eye) return; el.dataset.eye = '1';
    var wrap = document.createElement('span'); wrap.className = 'pw-wrap';
    el.parentNode.insertBefore(wrap, el); wrap.appendChild(el);
    var b = document.createElement('button'); b.type = 'button'; b.className = 'pw-eye'; b.textContent = 'Afficher';
    b.setAttribute('aria-label', 'Afficher le mot de passe'); b.setAttribute('aria-pressed', 'false');
    b.addEventListener('click', function () {
      var show = el.type === 'password'; el.type = show ? 'text' : 'password';
      b.textContent = show ? 'Masquer' : 'Afficher'; b.setAttribute('aria-pressed', show ? 'true' : 'false');
      b.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe'); el.focus();
    });
    wrap.appendChild(b);
    el.form && el.form.addEventListener('submit', function () { el.type = 'password'; });
  }
  function scan(root) {
    rules.forEach(function (r) { (root || document).querySelectorAll(r.sel).forEach(function (el) { apply(el, r); }); });
    (root || document).querySelectorAll('input[type=password]').forEach(eye);
  }
  document.addEventListener('DOMContentLoaded', function () { scan(); });
  if (document.readyState !== 'loading') scan();
  new MutationObserver(function (m) { m.forEach(function (x) { x.addedNodes.forEach(function (n) { if (n.querySelectorAll) scan(n); }); }); }).observe(document.documentElement, { childList: true, subtree: true });
  var st = document.createElement('style');
  st.textContent = '.guard-flash{animation:guard-shake .3s}@keyframes guard-shake{25%{transform:translateX(-3px)}75%{transform:translateX(3px)}}'
    + '.pw-wrap{position:relative;display:block}.pw-wrap input{width:100%;padding-right:86px!important;box-sizing:border-box}'
    + '.pw-eye{position:absolute;right:6px;top:50%;transform:translateY(-50%);border:0;background:transparent;color:#14592A;font:700 .8rem system-ui,sans-serif;padding:6px 8px;border-radius:8px;cursor:pointer}'
    + '.pw-eye:hover{background:rgba(30,123,53,.1)}';
  document.head.appendChild(st);
})();
