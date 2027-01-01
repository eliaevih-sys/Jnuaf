/*
 * Actions sensibles : le code de l'application d'authentification est demandé dans une fenêtre,
 * sans quitter la page. Si le serveur n'exige pas de code, le formulaire part normalement.
 * Le contrôle reste fait par le serveur : cette fenêtre prépare seulement la validation.
 */
(function () {
  var token = (document.querySelector('meta[name="csrf-token"]') || {}).content;
  var base = document.documentElement.dataset.sensitiveBase;
  if (!token || !base) return;

  function fields(form, submitter) {
    var out = {}, fd = new FormData(form);
    if (submitter && submitter.name) fd.append(submitter.name, submitter.value || '');
    fd.forEach(function (v, k) {
      if (v instanceof File || k === '_token') return;
      if (k.slice(-2) === '[]') { k = k.slice(0, -2); (out[k] = out[k] || []).push(v); }
      else out[k] = v;
    });
    return out;
  }
  function post(url, body) {
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { j._status = r.status; return j; }); });
  }

  var css = document.createElement('style');
  css.textContent = '.sx-modal{position:fixed;inset:0;z-index:1000;background:rgba(10,30,15,.55);display:grid;place-items:center;padding:16px}' +
    '.sx-modal[hidden]{display:none}.sx-box{background:#fff;border-radius:16px;max-width:380px;width:100%;padding:22px;box-shadow:0 24px 60px rgba(0,0,0,.35);display:grid;gap:10px}' +
    '.sx-kicker{margin:0;font-size:.72rem;letter-spacing:.08em;text-transform:uppercase;color:#E8761B;font-weight:700}.sx-box h2{margin:0;font-size:1.2rem;color:#14592A}' +
    '.sx-label{margin:0;color:#555;font-size:.9rem}.sx-code{font-size:1.6rem;letter-spacing:.35em;text-align:center;padding:10px;border:2px solid #cfe3d3;border-radius:10px;width:100%;box-sizing:border-box}' +
    '.sx-code:focus{outline:none;border-color:#14592A}.sx-err{margin:0;color:#C2410C;font-size:.85rem;min-height:1em}.sx-actions{display:flex;gap:8px;justify-content:flex-end}';
  document.head.appendChild(css);
  var modal = document.createElement('div');
  modal.className = 'sx-modal'; modal.hidden = true;
  modal.innerHTML = '<div class="sx-box" role="dialog" aria-modal="true" aria-labelledby="sxTitle">' +
    '<p class="sx-kicker">Confirmation de sécurité</p><h2 id="sxTitle">Saisissez votre code</h2>' +
    '<p class="sx-label"></p>' +
    '<input class="sx-code" inputmode="numeric" autocomplete="one-time-code" maxlength="8" placeholder="123456" aria-label="Code à 6 chiffres">' +
    '<p class="sx-err" role="alert"></p>' +
    '<div class="sx-actions"><button type="button" class="btn ghost sx-cancel">Annuler</button><button type="button" class="btn sx-ok">Valider</button></div></div>';
  document.body.appendChild(modal);
  var input = modal.querySelector('.sx-code'), err = modal.querySelector('.sx-err'), ok = modal.querySelector('.sx-ok');
  var pending = null;

  function send(form, submitter) {
    form.dataset.sxOk = '1';
    if (form.requestSubmit) { form.requestSubmit(submitter && submitter.form === form ? submitter : undefined); return; }
    if (submitter && submitter.name) { var h = document.createElement('input'); h.type = 'hidden'; h.name = submitter.name; h.value = submitter.value || ''; form.appendChild(h); }
    HTMLFormElement.prototype.submit.call(form);
  }
  function open(form, payload, info, submitter) {
    pending = { form: form, payload: payload, submitter: submitter };
    modal.querySelector('.sx-label').textContent = (info.critical ? 'Action critique : ' : 'Action : ') + (info.label || '');
    err.textContent = ''; input.value = ''; modal.hidden = false; setTimeout(function () { input.focus(); }, 30);
  }
  function close() { modal.hidden = true; pending = null; }
  modal.querySelector('.sx-cancel').addEventListener('click', close);
  modal.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); if (e.key === 'Enter') ok.click(); });
  ok.addEventListener('click', function () {
    if (!pending || ok.disabled) return;
    var code = input.value.replace(/\s+/g, '');
    if (!/^\d{6,8}$/.test(code)) { err.textContent = 'Le code comporte 6 chiffres.'; return; }
    ok.disabled = true; ok.textContent = 'Vérification…';
    var p = pending;
    post(base + '/valider', Object.assign({ code: code }, p.payload)).then(function (j) {
      ok.disabled = false; ok.textContent = 'Valider';
      if (j.ok) { close(); send(p.form, p.submitter); }
      else err.textContent = j.message || 'Code incorrect.';
    }).catch(function () { ok.disabled = false; ok.textContent = 'Valider'; err.textContent = 'Connexion impossible, réessayez.'; });
  });

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!(form instanceof HTMLFormElement) || form.dataset.sxOk === '1' || e.defaultPrevented) return;
    var method = (form.getAttribute('method') || 'GET').toUpperCase();
    if (method === 'GET' || form.target === '_blank') return;
    var spoof = form.querySelector('input[name="_method"]');
    var submitter = e.submitter || null;
    var payload = { url: form.action, method: spoof ? spoof.value.toUpperCase() : method, fields: fields(form, submitter) };
    e.preventDefault();
    post(base + '/verifier', payload).then(function (j) {
      if (j.need) open(form, payload, j, submitter); else send(form, submitter);
    }).catch(function () { send(form, submitter); });
  }, false);
})();
