@extends('layouts.admin')
@section('title', 'Coup d’œil')
@section('content')
<div class="top"><div><h1>Coup d’œil</h1><p class="muted" style="margin:0">Voir le site comme un visiteur, un participant ou un partenaire, et chaque e-mail tel qu’il est reçu. Aperçus avec des données fictives : rien n’est créé ni envoyé.</p></div></div>

<div class="pv-layout">
  <aside class="card pv-list">
    <h2>Pages publiques</h2>
    @foreach ($pages as $label => $route)<a href="{{ route($route) }}" data-pv>{{ $label }}</a>@endforeach
    <h2>Espaces participant &amp; partenaire</h2>
    @foreach ($screens as $key => $label)<a href="{{ route('admin.preview.screen', $key) }}" data-pv>{{ $label }}</a>@endforeach
    <h2>E-mails ({{ count($mails) }})</h2>
    @foreach ($mails as $m)<a href="{{ route('admin.preview.mail', $m) }}" data-pv>{{ $m }}</a>@endforeach
    <h2>Courriers partenariats</h2>
    <label class="pv-country">Pays <select id="pvCountry">@foreach (array_keys(config('jnuaf.letters.signatories')) as $c)<option>{{ $c }}</option>@endforeach</select></label>
    @foreach ($letters as $i => $label)<span class="pv-letter"><a href="{{ route('admin.preview.letter', $i) }}" data-pv data-letter>{{ $label }}</a> · <a href="{{ route('admin.preview.letter', $i) }}?format=pdf" data-pv data-letter>PDF</a></span>@endforeach
  </aside>
  <section class="card pv-frame">
    <div class="pv-tools">
      <span id="pvTitle" class="muted">Choisissez un élément à gauche.</span>
      <span class="pv-sizes"><button type="button" class="btn sm ghost" data-w="100%">Ordinateur</button><button type="button" class="btn sm ghost" data-w="768px">Tablette</button><button type="button" class="btn sm ghost" data-w="390px">Téléphone</button>
      <a class="btn sm" id="pvOpen" href="#" target="_blank" rel="noopener">Ouvrir dans un onglet</a></span>
    </div>
    <div class="pv-stage"><iframe id="pvIframe" title="Aperçu" src="about:blank"></iframe></div>
  </section>
</div>
<style>
.pv-layout{display:grid;grid-template-columns:300px 1fr;gap:16px;align-items:start}
.pv-list{max-height:calc(100vh - 160px);overflow:auto;display:grid;gap:2px;position:sticky;top:12px}
.pv-list h2{font-size:.82rem;text-transform:uppercase;letter-spacing:.06em;margin:14px 0 6px;opacity:.75}
.pv-list a{display:block;padding:6px 8px;border-radius:8px;text-decoration:none;font-size:.88rem}
.pv-list a:hover,.pv-list a.on{background:rgba(46,155,59,.15)}
.pv-letter{display:flex;gap:4px;align-items:center}
.pv-letter a:first-child{flex:1}
.pv-country select{margin:4px 0 6px;width:100%}
.pv-tools{display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;margin-bottom:10px}
.pv-sizes{display:flex;gap:6px;flex-wrap:wrap}
.pv-stage{background:#e9eee9;border-radius:12px;padding:10px;display:flex;justify-content:center}
#pvIframe{width:100%;height:calc(100vh - 230px);min-height:520px;border:0;border-radius:10px;background:#fff;transition:width .2s}
@media (max-width:900px){.pv-layout{grid-template-columns:1fr}.pv-list{position:static;max-height:none}}
</style>
<script>
(function () {
  var frame = document.getElementById('pvIframe'), title = document.getElementById('pvTitle'), open = document.getElementById('pvOpen'), country = document.getElementById('pvCountry');
  function url(a) { var u = a.getAttribute('href'); if (a.hasAttribute('data-letter')) { u += (u.indexOf('?') < 0 ? '?' : '&') + 'pays=' + encodeURIComponent(country.value); } return u; }
  document.querySelectorAll('[data-pv]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      e.preventDefault();
      document.querySelectorAll('.pv-list a.on').forEach(function (x) { x.classList.remove('on'); });
      a.classList.add('on');
      var u = url(a); frame.src = u; open.href = u; title.textContent = a.textContent;
    });
  });
  document.querySelectorAll('[data-w]').forEach(function (b) { b.addEventListener('click', function () { frame.style.width = b.dataset.w; }); });
})();
</script>
@endsection
