@extends('layouts.admin')
@section('title', 'Pointage')

@section('content')
<div class="top"><div><h1>Pointage des entrées</h1><p class="muted" style="margin:0">Scannez le QR code du badge avec la caméra, une douchette USB, ou saisissez le code imprimé.</p></div>@if (auth()->user()->isAdmin())<form method="POST" action="{{ route('admin.attestations.send') }}" data-confirm="Envoyer l'attestation de participation par email à toutes les personnes pointées qui ne l'ont pas encore reçue ?">@csrf<button class="btn ghost">Envoyer les attestations</button></form>@endif</div>

<div class="grid g2">
  <div class="card form">
    <form id="checkinForm" class="form" method="POST" action="{{ route('admin.checkin.store') }}">
      @csrf
      <label>Code du badge ou contenu du QR
        <input id="code" name="code" autocomplete="off" autofocus placeholder="JNUAF27-ABJ-XXXXXX" required>
      </label>
      <button class="btn o" type="submit">Valider l'entrée</button>
    </form>
    <div>
      <a class="btn o" href="{{ route('admin.checkin.camera') }}">Mode scanner continu</a> <button class="btn ghost" type="button" id="camBtn">Scanner avec la caméra</button>
      <p class="muted" id="camNote" style="font-size:.85rem"></p>
      <video id="video" playsinline muted hidden></video>
    </div>
  </div>

  <div>
    <div id="result" aria-live="assertive">
      @if (session('checkin'))
        @php($c = session('checkin'))
        <div class="scan-result {{ $c['state'] }}"><strong>{{ $c['message'] }}</strong>@if ($c['name']){{ $c['name'] }} · <code>{{ $c['badge'] }}</code>@endif</div>
      @endif
    </div>
    <div class="card" style="margin-top:16px">
      <h2>Dernières entrées</h2>
      <table><tbody id="recent">
        @forelse ($recent as $r)
          <tr><td>{{ $r->checked_in_at->format('H:i') }}</td><td>{{ $r->fullName() }}</td><td><span class="pill">{{ $r->profile->label() }}</span></td><td>{{ $r->territory->city }}</td></tr>
        @empty
          <tr><td class="muted">Aucune entrée pointée.</td></tr>
        @endforelse
      </tbody></table>
    </div>
  </div>
</div>
{{-- Lot 35 : toutes les personnes attendues, filtrables, avec sélection et actions en masse. --}}
<div class="card" style="margin-top:18px">
  <h2 style="margin-top:0">Liste des inscrit(e)s</h2>
  <form class="filters" method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
    <label style="flex:2 1 200px">Recherche<input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nom ou code badge"></label>
    <label style="flex:1 1 130px">Ville<select name="territory"><option value="">Toutes</option>@foreach ($territories as $t)<option value="{{ $t->id }}" @selected(($filters['territory'] ?? '') == $t->id)>{{ $t->city }}</option>@endforeach</select></label>
    <label style="flex:1 1 130px">Profil<select name="profile"><option value="">Tous</option>@foreach ($profiles as $v => $l)<option value="{{ $v }}" @selected(($filters['profile'] ?? '') === $v)>{{ $l }}</option>@endforeach</select></label>
    <label style="flex:1 1 130px">Présence<select name="presence"><option value="">Tous</option><option value="present" @selected(($filters['presence'] ?? '') === 'present')>Présent(e)s</option><option value="absent" @selected(($filters['presence'] ?? '') === 'absent')>Attendu(e)s</option></select></label>
    <button class="btn" type="submit">Filtrer</button>
    <a class="btn ghost" href="{{ route('admin.checkin.index') }}">Réinitialiser</a>
  </form>
  <form id="bulk-form" method="POST" action="{{ route('admin.checkin.bulk') }}" data-bulk-max="100" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:14px 0">@csrf
    <label style="display:flex;gap:6px;align-items:center;margin:0"><input type="checkbox" id="bulk-all"> Tout</label>
    <span class="muted"><b id="bulk-count">0</b> sélectionné(e)s</span>
    <button class="btn sm" type="submit" name="action" value="checkin" data-bulk-confirm="Pointer {n} personne(s) comme présente(s) ?" disabled>Marquer présent(e)</button>
    <button class="btn sm ghost" type="submit" name="action" value="undo" data-bulk-confirm="Annuler le pointage de {n} personne(s) ?" disabled>Annuler le pointage</button>
    @if (auth()->user()->isAdmin())<button class="btn sm o" type="submit" name="action" value="attestation" data-bulk-confirm="Envoyer l’attestation à {n} personne(s) pointée(s) ?" disabled>Envoyer l’attestation</button>@endif
  </form>
  <div class="tbl"><table class="stack">
    <thead><tr><th style="width:34px"></th><th>Nom</th><th>Profil</th><th>Ville</th><th>Badge</th><th>Présence</th></tr></thead>
    <tbody>
    @forelse ($list as $r)
      <tr>
        <td data-label=""><input type="checkbox" class="bulk-item" name="ids[]" value="{{ $r->id }}" form="bulk-form" aria-label="Sélectionner {{ $r->fullName() }}"></td>
        <td class="lead"><a href="{{ route('admin.registrations.show', $r) }}"><b>{{ $r->fullName() }}</b></a></td>
        <td data-label="Profil"><span class="pill">{{ $r->profile->label() }}</span></td>
        <td data-label="Ville">{{ $r->territory?->city }}</td>
        <td data-label="Badge"><code>{{ $r->badge_code }}</code></td>
        <td data-label="Présence">@if ($r->checked_in_at)<span class="pill g">Présent(e) · {{ $r->checked_in_at->format('d/m H:i') }}</span>@if ($r->attestation_sent_at) <span class="pill">Attestation envoyée</span>@endif @else<span class="pill o">Attendu(e)</span>@endif</td>
      </tr>
    @empty
      <tr><td colspan="6" class="muted">Personne ne correspond à ces filtres.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  {{ $list->links('admin.partials.pager') }}
</div>
<script src="{{ asset('js/admin-bulk.js') }}?v=2" defer></script>
@endsection

@push('scripts')
<script>
(function () {
  const form = document.getElementById('checkinForm'), input = document.getElementById('code'), out = document.getElementById('result');
  const token = document.querySelector('meta[name="csrf-token"]').content;
  const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
  let busy = false, lastCode = '', lastAt = 0;

  async function submit(code) {
    // Évite le double pointage quand la caméra lit le même QR plusieurs fois de suite.
    if (busy || (code === lastCode && Date.now() - lastAt < 4000)) return;
    busy = true; lastCode = code; lastAt = Date.now();
    try {
      const res = await fetch(form.action, {method: 'POST', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token}, body: JSON.stringify({code})});
      const d = await res.json();
      out.innerHTML = '<div class="scan-result ' + esc(d.state) + '"><strong>' + esc(d.message) + '</strong>'
        + (d.name ? esc(d.name) + ' · ' + esc(d.profile) + ' · ' + esc(d.territory) + ' · <code>' + esc(d.badge) + '</code>' : '')
        + (d.accessibility ? '<br><b>Besoin spécifique :</b> ' + esc(d.accessibility) : '') + '</div>';
      if (d.state === 'ok') {
        const row = document.createElement('tr');
        row.innerHTML = '<td>' + new Date().toTimeString().slice(0, 5) + '</td><td>' + esc(d.name) + '</td><td><span class="pill">' + esc(d.profile) + '</span></td><td>' + esc(d.territory) + '</td>';
        document.getElementById('recent').prepend(row);
        if (navigator.vibrate) navigator.vibrate(120);
      }
    } catch (e) {
      out.innerHTML = '<div class="scan-result invalid"><strong>Erreur réseau.</strong>Réessayez.</div>';
    } finally {
      busy = false; input.value = ''; input.focus();
    }
  }
  form.addEventListener('submit', e => { e.preventDefault(); if (input.value.trim()) submit(input.value.trim()); });

  // Lecture caméra via l'API BarcodeDetector (Chrome/Edge Android, Safari récent).
  document.getElementById('camBtn').addEventListener('click', async () => {
    const note = document.getElementById('camNote'), video = document.getElementById('video');
    if (!('BarcodeDetector' in window)) { note.textContent = "Ce navigateur ne lit pas les QR codes : utilisez l'appareil photo du téléphone (le lien ouvre la page de pointage) ou une douchette."; return; }
    try {
      const stream = await navigator.mediaDevices.getUserMedia({video: {facingMode: 'environment'}});
      video.srcObject = stream; video.hidden = false; await video.play();
      const detector = new BarcodeDetector({formats: ['qr_code']});
      note.textContent = 'Caméra active : présentez le QR code.';
      const loop = async () => {
        try { const codes = await detector.detect(video); if (codes[0]) await submit(codes[0].rawValue); } catch (e) {}
        requestAnimationFrame(loop);
      };
      loop();
    } catch (e) { note.textContent = "Accès à la caméra refusé ou indisponible."; }
  });
})();
</script>
@endpush
