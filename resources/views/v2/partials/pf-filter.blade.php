@if ($categories->count() > 1)
<div class="pf-filters" role="group" aria-label="Filtrer">
  <button type="button" class="on" data-f="">Tout</button>
  @foreach ($categories as $c)<button type="button" data-f="{{ $c }}">{{ $c }}</button>@endforeach
  <input type="search" class="pf-q" placeholder="Rechercher…" aria-label="Rechercher">
</div>
<script>
(function () {
  var btns = document.querySelectorAll('.pf-filters button'), q = document.querySelector('.pf-q'), c = '';
  function apply() {
    var t = (q && q.value || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    document.querySelectorAll('.pf-card').forEach(function (a) { a.hidden = !((!c || a.dataset.c === c) && (!t || (a.dataset.q || '').indexOf(t) !== -1)); });
  }
  btns.forEach(function (b) { b.addEventListener('click', function () { btns.forEach(function (x) { x.classList.toggle('on', x === b); }); c = b.dataset.f; apply(); }); });
  if (q) q.addEventListener('input', apply);
})();
</script>
@endif
