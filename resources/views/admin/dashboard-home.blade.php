@extends('layouts.admin')
@section('title', 'Tableau de bord')
@section('content')
<style>
  .dh-head{display:flex;flex-wrap:wrap;align-items:baseline;justify-content:space-between;gap:10px;margin-bottom:18px}
  .dh-head h1{margin:0}.dh-head p{margin:0;color:var(--muted,#55685B)}
  .dh-tiles{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:12px;margin-bottom:24px}
  .dh-tile{display:grid;gap:4px;padding:16px;border-radius:14px;background:var(--card,#fff);border:1px solid var(--line,#DCE6DD);text-decoration:none;color:inherit;transition:transform .2s,border-color .2s,box-shadow .2s}
  .dh-tile:hover{transform:translateY(-3px);border-color:var(--orange,#F26B1D);box-shadow:0 14px 26px -20px rgba(0,0,0,.5)}
  .dh-ico{font-size:1.3rem}.dh-val{font-size:2rem;font-weight:800;line-height:1;color:var(--green-deep,#14592A)}
  .dh-lab{font-weight:700}.dh-sub{font-size:.8rem;color:var(--muted,#55685B)}
  .dh-todo{list-style:none;margin:0;padding:0;display:grid;gap:8px}
  .dh-todo a{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:12px;background:var(--card,#fff);border:1px solid var(--line,#DCE6DD);text-decoration:none;color:inherit}
  .dh-todo a:hover{border-color:var(--orange,#F26B1D)}
  .dh-n{display:grid;place-items:center;min-width:34px;height:34px;padding:0 8px;border-radius:999px;background:var(--orange,#F26B1D);color:#fff;font-weight:800}
  .dh-go{margin-left:auto;color:var(--muted,#55685B)}
  .dh-ok{padding:18px;border-radius:14px;background:var(--green-soft,#E3F1E5);color:var(--green-deep,#14592A);font-weight:700}
  .dh-more{margin-top:22px;display:flex;gap:10px;flex-wrap:wrap}
</style>
<div class="dh-head">
  <h1>Bonjour {{ $first }} 👋</h1>
  @if ($daysLeft > 0)<p>J-{{ $daysLeft }} avant la JNUAF {{ config('jnuaf.edition') }} ({{ \Illuminate\Support\Carbon::parse(config('jnuaf.event_date'))->translatedFormat('j F Y') }})</p>@endif
</div>

<div class="dh-tiles">
  @foreach ($tiles as $t)
    <a class="dh-tile" href="{{ $t['url'] ?? '#' }}">
      <span class="dh-ico" aria-hidden="true">{{ $t['icon'] }}</span>
      <span class="dh-val">{{ number_format((int) $t['value'], 0, ',', ' ') }}</span>
      <span class="dh-lab">{{ $t['label'] }}</span>
      <span class="dh-sub">{{ $t['sub'] }}</span>
    </a>
  @endforeach
</div>

<h2>À faire</h2>
@if ($todo)
  <ul class="dh-todo">
    @foreach ($todo as $t)
      <li><a href="{{ $t['url'] ?? '#' }}"><span class="dh-n">{{ $t['n'] }}</span><span>{{ $t['label'] }}</span><span class="dh-go" aria-hidden="true">&rarr;</span></a></li>
    @endforeach
  </ul>
@else
  <p class="dh-ok">✅ Rien en attente. Tout est à jour.</p>
@endif

<div class="dh-more">
  @if (Route::has('admin.stats'))<a class="btn" href="{{ route('admin.stats') }}">Statistiques détaillées</a>@endif
  @if (Route::has('admin.registrations.index'))<a class="btn" href="{{ route('admin.registrations.index') }}">Toutes les inscriptions</a>@endif
</div>
@endsection
