/* Lot 37 : sélecteur d'émojis dans la zone de saisie des Discussions. */
(function () {
  var form = document.getElementById('chat-form'), area = document.getElementById('chat-body');
  if (!form || !area) return;
  var list = ['😀','😂','😊','😍','🥳','😎','🤔','😮','😢','🙏','👏','👍','👎','💪','🔥','🎉','❤️','💚','🧡','✅','❌','⭐','🚀','📅','📍','📎','💡','🤝','👀','🙌','✨','💬'];
  var btn = document.createElement('button'); btn.type = 'button'; btn.className = 'chat-emoji-btn'; btn.textContent = '😊'; btn.setAttribute('aria-label', 'Insérer un émoji');
  var pop = document.createElement('div'); pop.className = 'chat-emoji-pop'; pop.hidden = true; pop.setAttribute('role', 'listbox');
  list.forEach(function (e) {
    var b = document.createElement('button'); b.type = 'button'; b.textContent = e; b.setAttribute('aria-label', e);
    b.addEventListener('click', function () {
      var s = area.selectionStart || area.value.length, t = area.selectionEnd || s;
      area.value = area.value.slice(0, s) + e + area.value.slice(t);
      area.focus(); area.selectionStart = area.selectionEnd = s + e.length; pop.hidden = true;
      area.dispatchEvent(new Event('input', { bubbles: true }));
    });
    pop.appendChild(b);
  });
  form.style.position = 'relative';
  form.insertBefore(btn, area); form.appendChild(pop);
  btn.addEventListener('click', function (e) { e.stopPropagation(); pop.hidden = !pop.hidden; });
  document.addEventListener('click', function (e) { if (!pop.contains(e.target) && e.target !== btn) pop.hidden = true; });
})();
