{{-- Lot 38 : menu déroulant (icône, titre, description) ; page masquée = « Bientôt » grisé (visible par les admins). --}}
@php
  $navStatus = \Illuminate\Support\Facades\Cache::remember('public_pages_map', 60, fn () => \Illuminate\Support\Facades\DB::table('public_pages')->pluck('status', 'page_key')->all());
  $isAdminViewer = optional(auth()->user())->isAdmin();
@endphp
<ul>
  <li><a class="nav-link" href="{{ route('home') }}">Accueil</a></li>
  @foreach (config('jnuaf_nav') as $menu)
    <li class="has-sub nav-item"><button type="button" class="sub-toggle nav-link" aria-expanded="false">{{ $menu['label'] }}</button>
      <ul class="sub">
        <li class="sub-head" aria-hidden="true">{{ $menu['label'] }}</li>
        @foreach ($menu['items'] as $it)
          @php
            $routeName = $it['route'];
            if ($routeName === 'v2.programs' && \Illuminate\Support\Facades\Route::has('v2.programmes')) {
              $routeName = 'v2.programmes';
            }
            $exists = \Illuminate\Support\Facades\Route::has($routeName);
            $published = $exists && (! isset($it['page']) || ($navStatus[$it['page']] ?? 'published') === 'published');
          @endphp
          <li>
            @if ($published || ($exists && $isAdminViewer))
              <a href="{{ route($routeName) }}{{ $it['anchor'] ?? '' }}"><span class="sub-ico" aria-hidden="true">{{ $it['icon'] }}</span><span class="sub-txt">{{ $it['label'] }}@unless ($published)<em class="soon">Masquée</em>@endunless<small>{{ $it['sub'] }}</small></span></a>
            @else
              <span class="nav-soon" aria-disabled="true"><span class="sub-ico" aria-hidden="true">{{ $it['icon'] }}</span><span class="sub-txt">{{ $it['label'] }}<em class="soon">Bientôt</em><small>Bientôt disponible</small></span></span>
            @endif
          </li>
        @endforeach
      </ul></li>
  @endforeach
  <li><a class="nav-link" href="{{ route('blog.index') }}">Actualités</a></li>
  @if (($navStatus['en'] ?? 'draft') === 'published' && \Illuminate\Support\Facades\Route::has('v2.en'))<li><a class="nav-link" href="{{ route('v2.en') }}" lang="en" hreflang="en" title="English">EN</a></li>@endif
</ul>
