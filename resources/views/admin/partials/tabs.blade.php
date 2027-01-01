{{-- Onglets entre pages fusionnées (lot 33). $tabs = [[route, motif(s) actif(s), libellé], …] --}}
<nav class="adm-tabs" aria-label="Sections">
  @foreach ($tabs as [$route, $pattern, $label])
    @if (Route::has($route))<a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>@endif
  @endforeach
</nav>
<style>
  .adm-tabs{display:flex;gap:4px;flex-wrap:wrap;margin:0 0 16px;border-bottom:2px solid var(--line,#DCE6DD)}
  .adm-tabs a{padding:9px 14px;border-radius:10px 10px 0 0;text-decoration:none;color:var(--muted,#55685B);font-weight:700;margin-bottom:-2px;border-bottom:2px solid transparent}
  .adm-tabs a:hover{color:var(--ink,#13281A)}
  .adm-tabs a[aria-current="page"]{color:var(--green-deep,#14592A);border-bottom-color:var(--orange,#F26B1D);background:var(--card,#fff)}
</style>
