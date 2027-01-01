/* PHENIXIA, l'assistant de la JNUAF (lot 32) : parcours guidé, réponses validées uniquement. */
(function () {
  'use strict';
  var script = document.currentScript;
  var base = (script && script.getAttribute('data-base')) || '/chatbot';
  var chatUrl = (script && script.getAttribute('data-chat-url')) || '/chat';
  var homeUrl = (script && script.getAttribute('data-home-url')) || '/';
  var tokenEl = document.querySelector('meta[name=csrf-token]');
  var token = tokenEl ? tokenEl.content : '';
  var store = { get: function (k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } },
                set: function (k, v) { try { sessionStorage.setItem(k, v); } catch (e) {} },
                del: function (k) { try { sessionStorage.removeItem(k); } catch (e) {} } };
  var cfg, panel, log, toggle, bar, input, code = store.get('phx_code') || '';

  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; }
  function api(path, body) {
    var opt = body === undefined ? { headers: { 'Accept': 'application/json' } }
      : { method: 'POST', headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(body) };
    return fetch(base + path, opt).then(function (r) { return r.json().then(function (j) { return { status: r.status, data: j }; }, function () { return { status: r.status, data: {} }; }); });
  }
  function scroll() { log.scrollTop = log.scrollHeight; }
  function richText(node, text) {
    String(text).split(/(https?:\/\/[^\s]+|[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,})/g).forEach(function (part, i) {
      if (i % 2 === 1) {
        var tail = part.match(/[.,;:!?)]+$/), url = tail ? part.slice(0, -tail[0].length) : part;
        var a = el('a', '', url); a.href = url.indexOf('@') > 0 && url.indexOf('http') !== 0 ? 'mailto:' + url : url;
        if (a.href.indexOf('mailto:') !== 0) { a.target = '_blank'; a.rel = 'noopener'; }
        node.appendChild(a); if (tail) node.appendChild(document.createTextNode(tail[0]));
      } else if (part) { node.appendChild(document.createTextNode(part)); }
    });
  }
  /* Lot 40 : petit son à chaque réponse (désactivé par défaut, réglable dans le menu ☰). */
  var audioCtx = null;
  function ding() {
    if (store.get('phx_sound') !== '1') return;
    try {
      audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
      var o = audioCtx.createOscillator(), g = audioCtx.createGain(); o.type = 'sine'; o.frequency.value = 880;
      g.gain.setValueAtTime(0.0001, audioCtx.currentTime); g.gain.exponentialRampToValueAtTime(0.08, audioCtx.currentTime + 0.02); g.gain.exponentialRampToValueAtTime(0.0001, audioCtx.currentTime + 0.25);
      o.connect(g); g.connect(audioCtx.destination); o.start(); o.stop(audioCtx.currentTime + 0.26);
    } catch (e) {}
  }
  function say(text, who) {
    if (who !== 'me') ding();
    var m = el('div', 'phx-msg ' + (who === 'me' ? 'phx-me' : 'phx-bot'));
    if (who === 'me') m.textContent = text; else richText(m, text);
    log.appendChild(m); scroll(); return m;
  }
  function typing(cb) { var t = say('…', 'bot'); t.classList.add('phx-typing'); setTimeout(function () { t.remove(); cb(); }, 450); }
  /* Lot 34 : temps de réflexion de 2 à 3 secondes avant une réponse (points animés). */
  function think(cb) {
    var t = el('div', 'phx-msg phx-bot phx-think'); t.setAttribute('aria-label', cfg.name + ' réfléchit');
    t.appendChild(el('span')); t.appendChild(el('span')); t.appendChild(el('span'));
    log.appendChild(t); scroll();
    setTimeout(function () { t.remove(); cb(); }, 2000 + Math.floor(Math.random() * 1000));
  }
  function personCard(p) {
    var c = el('div', 'phx-person');
    if (p.photo) { var img = el('img'); img.src = p.photo; img.alt = ''; img.width = 56; img.height = 70; img.loading = 'lazy'; c.appendChild(img); }
    var b = el('div'); b.appendChild(el('b', '', p.name)); b.appendChild(el('span', '', p.role)); if (p.scope) b.appendChild(el('small', '', p.scope));
    var act = el('div', 'phx-person-act');
    if (p.linkedin) { var a = el('a', 'phx-primary', 'Voir le profil'); a.href = p.linkedin; a.target = '_blank'; a.rel = 'noopener noreferrer'; act.appendChild(a); }
    var t = el('a', 'phx-link', p.team_label || 'Page Équipe'); t.href = p.team; act.appendChild(t);
    b.appendChild(act); c.appendChild(b); log.appendChild(c); scroll();
  }
  function chips(items, onPick, cls) {
    var box = el('div', 'phx-chips ' + (cls || ''));
    items.forEach(function (it) {
      var b = el('button', 'phx-chip' + (it.ghost ? ' phx-ghost' : ''), it.label); b.type = 'button';
      b.addEventListener('click', function () { box.querySelectorAll('button').forEach(function (x) { x.disabled = true; }); b.classList.add('phx-picked'); onPick(it); });
      box.appendChild(b);
    });
    log.appendChild(box); scroll(); return box;
  }
  function restart() { store.del('phx_code'); code = ''; log.innerHTML = ''; welcome(); }
  function handle(res, ok) {
    if (res.status === 409) { say('Votre conversation a expiré. Recommençons.'); setTimeout(restart, 900); return; }
    if (res.status === 429) { say('Trop de demandes d’un coup : merci de patienter une minute.'); return; }
    if (res.status === 503) { say('L’assistant est momentanément indisponible.'); return; }
    if (res.status !== 200) { say((res.data && res.data.message) || 'Une erreur est survenue. Merci de réessayer.'); return; }
    ok(res.data);
  }

  /* 1. E-mail d'abord. */
  function welcome() {
    bar.hidden = true;
    say(cfg.welcome);
    var f = el('form', 'phx-form'); f.noValidate = true;
    function field(label, name, type, req) {
      var l = el('label', '', label); var i = el('input'); i.type = type; i.name = name; i.id = 'phx-' + name; l.setAttribute('for', i.id);
      if (type === 'email') { i.autocomplete = 'email'; i.inputMode = 'email'; } if (req) i.required = true;
      f.appendChild(l); f.appendChild(i); return i;
    }
    var mail = field('Votre e-mail *', 'email', 'email', true);
    field('Votre prénom', 'first_name', 'text', false);
    function check(name, text, req) { var l = el('label', 'phx-check'); var c = el('input'); c.type = 'checkbox'; c.name = name; if (req) c.required = true; l.appendChild(c); l.appendChild(document.createTextNode(' ' + text)); f.appendChild(l); return c; }
    var consent = check('consent', 'J’accepte que l’équipe JNUAF me recontacte au sujet de ma demande. *', true);
    var nl = check('newsletter', 'Je souhaite aussi recevoir la newsletter de la JNUAF (désinscription en un clic).', false);
    var err = el('p', 'phx-err'); err.setAttribute('role', 'alert'); f.appendChild(err);
    var go = el('button', 'phx-primary', 'Commencer'); go.type = 'submit'; f.appendChild(go);
    var note = el('p', 'phx-fine'); note.appendChild(document.createTextNode(cfg.privacy + ' '));
    var a = el('a', '', 'Confidentialité'); a.href = cfg.legal; a.target = '_blank'; a.rel = 'noopener'; note.appendChild(a); f.appendChild(note);
    f.addEventListener('submit', function (e) {
      e.preventDefault(); err.textContent = '';
      if (!mail.value.trim()) { err.textContent = 'Indiquez votre e-mail.'; mail.focus(); return; }
      if (!consent.checked) { err.textContent = 'Cochez la case pour que l’équipe puisse vous recontacter.'; return; }
      go.disabled = true;
      api('/phenixia/debut', { email: mail.value.trim(), first_name: f.elements.first_name.value.trim(), consent: true, newsletter: nl.checked, page: location.pathname }).then(function (res) {
        go.disabled = false;
        if (res.status === 422) { var er = res.data.errors || {}; var k = Object.keys(er)[0]; err.textContent = k ? er[k][0] : 'Vérifiez le formulaire.'; return; }
        handle(res, function (d) { code = d.code; store.set('phx_code', code); f.remove(); say(d.hello); topics(); });
      }).catch(function () { go.disabled = false; err.textContent = 'Connexion impossible pour le moment.'; });
    });
    log.appendChild(f); scroll(); mail.focus();
  }

  /* 2. Sujets, sous-sujets, questions. */
  function topics() {
    bar.hidden = false;
    chips(cfg.topics.map(function (t) { return { label: t.icon + ' ' + t.label, t: t }; }).concat([{ label: '👤 Parler à l’équipe', ghost: true, human: true }]), function (it) {
      if (it.human) { say('Je souhaite parler à l’équipe', 'me'); human(); return; }
      say(it.t.label, 'me'); typing(function () { subs(it.t); });
    });
  }
  function subs(t) {
    var named = t.subs.filter(function (s) { return s.label; });
    if (named.length > 1) {
      say('Plus précisément ?');
      chips(t.subs.map(function (s) { return { label: s.label || 'Autres questions', s: s }; }).concat([{ label: '← Sujets', ghost: true, back: true }]), function (it) {
        if (it.back) { topics(); return; } say(it.label, 'me'); typing(function () { questions(it.s.questions); });
      });
    } else {
      var all = []; t.subs.forEach(function (s) { all = all.concat(s.questions); }); questions(all);
    }
  }
  function questions(list, intro) {
    say(intro || 'Voici les questions sur ce sujet :');
    chips(list.map(function (q) { return { label: q.q, id: q.id }; }).concat([{ label: '← Sujets', ghost: true, back: true }]), function (it) {
      if (it.back) { topics(); return; } ask(it.id, it.label);
    }, 'phx-list');
  }
  function ask(id, label) {
    say(label, 'me');
    api('/phenixia/question', { code: code, faq_id: id }).then(function (res) {
      handle(res, function (d) { think(function () { say(d.answer); useful(d.id); }); });
    }).catch(function () { say('Connexion impossible pour le moment.'); });
  }

  /* 3. Utile ? Sinon, mise en contact humain. */
  function useful(id) {
    say('Cette réponse vous convient-elle ?');
    chips([{ label: '👍 Oui, merci', yes: true }, { label: '👎 Pas vraiment', yes: false }], function (it) {
      api('/phenixia/avis', { code: code, faq_id: id, helpful: it.yes });
      if (it.yes) { say('Avec plaisir ! Une autre question ?'); topics(); return; }
      say('Désolé. Voulez-vous parler à un membre de l’équipe ?');
      chips([{ label: 'Oui, je veux parler à l’équipe', h: true }, { label: 'Non, voir d’autres sujets', h: false }], function (x) { if (x.h) human(); else topics(); });
    });
  }
  function human() {
    say('Comment préférez-vous être aidé(e) ?');
    chips([{ label: '💬 Écrire sur WhatsApp', ch: 'whatsapp' }, { label: '🔔 Prévenir l’équipe (réponse par e-mail)', ch: 'notify' }, { label: '← Sujets', ghost: true, back: true }], function (it) {
      if (it.back) { topics(); return; }
      say('Quelle zone ?');
      chips(cfg.teams.map(function (t) { return { label: t.label, slug: t.slug }; }), function (team) {
        if (it.ch === 'whatsapp') { send(it.ch, team.slug, ''); return; }
        noteForm(team.slug);
      });
    });
  }
  function noteForm(team) {
    var f = el('form', 'phx-form'); var l = el('label', '', 'Votre message pour l’équipe (facultatif)'); var t = el('textarea'); t.maxLength = 500; t.rows = 3; t.id = 'phx-note'; l.setAttribute('for', t.id);
    var b = el('button', 'phx-primary', 'Prévenir l’équipe'); b.type = 'submit';
    f.appendChild(l); f.appendChild(t); f.appendChild(b); log.appendChild(f); scroll(); t.focus();
    f.addEventListener('submit', function (e) { e.preventDefault(); b.disabled = true; var v = t.value.trim(); f.remove(); if (v) say(v, 'me'); send('notify', team, v); });
  }
  function send(channel, team, note) {
    api('/phenixia/aide', { code: code, channel: channel, team: team, message: note || null }).then(function (res) {
      handle(res, function (d) {
        say(d.text);
        if (d.whatsapp) { var a = el('a', 'phx-primary phx-wa', 'Ouvrir WhatsApp'); a.href = d.whatsapp; a.target = '_blank'; a.rel = 'noopener'; log.appendChild(a); scroll(); window.open(d.whatsapp, '_blank', 'noopener'); }
        chips([{ label: 'Autre question', again: true }], function () { topics(); });
      });
    }).catch(function () { say('Connexion impossible pour le moment.'); });
  }

  /* Texte libre : sert seulement à proposer des questions validées proches. */
  function search(text) {
    say(text, 'me');
    api('/phenixia/recherche', { code: code, text: text }).then(function (res) {
      handle(res, function (d) { think(function () {
        if (d.person) { say(d.text); personCard(d.person); chips([{ label: 'Autre question' }], function () { topics(); }); return; }
        if (d.doc) { say(d.text); chips([{ label: '👍 Utile' }, { label: '👤 Parler à l’équipe', human: true }, { label: 'Autres sujets', ghost: true }], function (it) { if (it.human) human(); else if (it.ghost) topics(); else { say('Avec plaisir !'); topics(); } }); return; }
        if (d.link) { say(d.text); var a = el('a', 'phx-primary', d.link.label); a.href = d.link.url; log.appendChild(a); scroll(); chips([{ label: 'Autre question' }], function () { topics(); }); return; }
        if (d.suggestions && d.suggestions.length) { questions(d.suggestions, d.text); return; }
        say(d.text);
        if (d.refused) { topics(); return; }
        chips([{ label: 'Voir les sujets' }, { label: '👤 Parler à l’équipe', human: true }], function (it) { if (it.human) human(); else topics(); });
      }); });
    }).catch(function () { say('Connexion impossible pour le moment.'); });
  }

  function build(c) {
    cfg = c;
    var pageRoot = document.getElementById('jc-chat-page'), pageMode = !!pageRoot;
    if (pageMode) document.body.classList.add('phx-page-active');
    toggle = el('button', 'phx-toggle'); toggle.type = 'button'; toggle.setAttribute('aria-expanded', 'false'); toggle.setAttribute('aria-label', 'Ouvrir ' + c.name + ', l’assistant de la JNUAF');
    toggle.appendChild(el('span', 'phx-toggle-ico', '💬')); toggle.appendChild(el('span', 'phx-toggle-txt', c.name));
    panel = el('div', 'phx-panel' + (pageMode ? ' phx-page open' : '')); panel.setAttribute('role', 'dialog'); panel.setAttribute('aria-label', c.name + ', assistant de la JNUAF');
    var head = el('div', 'phx-head'); var av = el('span', 'phx-avatar', '🔥'); var tt = el('div', 'phx-title'); tt.appendChild(el('b', '', c.name));
    /* Lot 40 : statut de l'équipe (heures de présence réglées dans l'admin). */
    var st = el('small', 'phx-status ' + (c.online ? 'on' : 'off')); st.appendChild(el('i')); st.appendChild(document.createTextNode(c.online ? ' Équipe en ligne · réponses validées' : ' Équipe absente · laissez un message, on vous répond par e-mail'));
    tt.appendChild(st);
    var rs = el('button', 'phx-icon', '↺'); rs.type = 'button'; rs.title = 'Recommencer'; rs.setAttribute('aria-label', 'Recommencer la conversation');
    var mb = el('button', 'phx-icon', '☰'); mb.type = 'button'; mb.title = 'Options'; mb.setAttribute('aria-label', 'Options'); mb.setAttribute('aria-expanded', 'false');
    var menu = el('div', 'phx-menu'); menu.hidden = true; menu.setAttribute('role', 'menu');
    function item(label, fn) { var b = el('button', '', label); b.type = 'button'; b.setAttribute('role', 'menuitem'); b.addEventListener('click', function () { menu.hidden = true; mb.setAttribute('aria-expanded', 'false'); fn(b); }); menu.appendChild(b); return b; }
    item('📧 Recevoir la transcription par e-mail', function () {
      if (!code) { say('Indiquez d’abord votre e-mail pour recevoir la transcription.'); return; }
      api('/phenixia/transcription', { code: code }).then(function (res) { say(res.data && res.data.text ? res.data.text : 'La transcription n’a pas pu être envoyée. Réessayez dans quelques minutes.'); });
    });
    var snd = item(store.get('phx_sound') === '1' ? '🔔 Son activé' : '🔕 Son désactivé', function (b) {
      var on = store.get('phx_sound') !== '1'; store.set('phx_sound', on ? '1' : '0'); b.textContent = on ? '🔔 Son activé' : '🔕 Son désactivé'; if (on) ding();
    });
    if (!pageMode) item('↗ Ouvrir dans une fenêtre', function () { window.open(chatUrl, 'phenixia', 'width=420,height=680,noopener'); open(false); });
    item('↺ Recommencer la conversation', function () { restart(); });
    mb.addEventListener('click', function (e) { e.stopPropagation(); menu.hidden = !menu.hidden; mb.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true'); });
    document.addEventListener('click', function (e) { if (!menu.contains(e.target) && e.target !== mb) { menu.hidden = true; mb.setAttribute('aria-expanded', 'false'); } });
    var x = el('button', 'phx-icon', '×'); x.type = 'button'; x.setAttribute('aria-label', 'Fermer');
    head.appendChild(av); head.appendChild(tt); head.appendChild(mb); head.appendChild(x); head.appendChild(menu);
    log = el('div', 'phx-log'); log.setAttribute('role', 'log'); log.setAttribute('aria-live', 'polite');
    bar = el('form', 'phx-bar'); input = el('input'); input.type = 'text'; input.maxLength = 300; input.placeholder = 'Ou tapez quelques mots (badge, comité, un nom…)'; input.setAttribute('aria-label', 'Rechercher une question');
    var go = el('button', 'phx-send', '➤'); go.type = 'submit'; go.setAttribute('aria-label', 'Rechercher'); bar.appendChild(input); bar.appendChild(go);
    panel.appendChild(head); panel.appendChild(log); panel.appendChild(bar);
    if (pageMode) pageRoot.appendChild(panel); else { document.body.appendChild(toggle); document.body.appendChild(panel); }
    if (code) { say('Rebonjour ! Sur quel sujet puis-je vous aider ?'); topics(); } else { welcome(); }
    function open(v) { panel.classList.toggle('open', v); toggle.setAttribute('aria-expanded', v ? 'true' : 'false'); if (!v) toggle.focus(); }
    toggle.addEventListener('click', function () { if (window.matchMedia('(max-width: 767px)').matches) { location.href = chatUrl; return; } open(!panel.classList.contains('open')); });
    x.addEventListener('click', function () { if (pageMode) location.href = homeUrl; else open(false); });
    rs.addEventListener('click', restart);
    panel.addEventListener('keydown', function (e) { if (e.key === 'Escape') { if (pageMode) location.href = homeUrl; else open(false); } });
    bar.addEventListener('submit', function (e) { e.preventDefault(); var v = input.value.trim(); input.value = ''; if (!v) return; if (!code) { say('Indiquez d’abord votre e-mail ci-dessus.'); return; } search(v); });
  }

  api('/phenixia').then(function (res) { if (res.status === 200 && !res.data.disabled) build(res.data); }).catch(function () {});
})();
