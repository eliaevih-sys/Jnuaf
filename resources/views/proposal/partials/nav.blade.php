{{-- Navigation du design proposal, alimentée par les routes réelles de jnuaf-complete. --}}
@php
  $menus = [
    [
      'label' => 'La JNUAF',
      'id' => 'menu-jnuaf',
      'href' => route('v2.about'),
      'items' => [
        ['icon' => '🎯', 'label' => 'À propos', 'desc' => 'Notre mission et nos valeurs', 'route' => 'v2.about'],
        ['icon' => '👥', 'label' => 'Équipe', 'desc' => 'Les visages du comité', 'route' => 'v2.team'],
        ['icon' => '📚', 'label' => 'Éditions', 'desc' => 'Notre histoire depuis 2021', 'route' => 'v2.editions'],
        ['icon' => '📈', 'label' => 'Impact', 'desc' => 'Bientôt', 'route' => 'v2.impact'],
        ['icon' => '📰', 'label' => 'Presse', 'desc' => 'Bientôt', 'route' => 'v2.press'],
        ['icon' => '❓', 'label' => 'FAQ', 'desc' => 'Vos questions fréquentes', 'route' => 'v2.faq'],
      ],
    ],
    [
      'label' => 'Nos actions',
      'id' => 'menu-actions',
      'href' => route('v2.programmes'),
      'items' => [
        ['icon' => '🎓', 'label' => 'Programmes', 'desc' => 'Toute l’année, pas seulement un jour', 'route' => 'v2.programmes'],
        ['icon' => '🗓️', 'label' => 'Agenda', 'desc' => 'Bientôt', 'route' => 'v2.agenda'],
        ['icon' => '🎤', 'label' => 'Intervenant(e)s', 'desc' => 'Celles et ceux qui prennent la parole', 'route' => 'v2.speakers'],
        ['icon' => '📎', 'label' => 'Ressources', 'desc' => 'Bientôt', 'route' => 'v2.resources'],
        ['icon' => '💬', 'label' => 'Témoignages', 'desc' => 'Bientôt', 'route' => 'v2.stories'],
      ],
    ],
    [
      'label' => 'Rejoindre',
      'id' => 'menu-join',
      'href' => route('v2.committee'),
      'items' => [
        ['icon' => '🙌', 'label' => 'Comité d’organisation', 'desc' => 'Organiser la JNUAF avec nous', 'route' => 'v2.committee'],
        ['icon' => '🧭', 'label' => 'Ma route JNUAF', 'desc' => 'Bientôt', 'route' => 'v2.route'],
        ['icon' => '🌱', 'label' => 'Mentorat', 'desc' => 'Bientôt', 'route' => 'v2.mentors'],
        ['icon' => '💼', 'label' => 'Boîte à CV VIP', 'desc' => 'Stages, alternances, emplois', 'route' => 'v2.cvbox'],
        ['icon' => '🏫', 'label' => 'Organiser sur mon campus', 'desc' => 'Le kit pour accueillir la JNUAF', 'route' => 'v2.campus'],
      ],
    ],
    [
      'label' => 'Partenaires',
      'id' => 'menu-partners',
      'href' => route('v2.partners'),
      'items' => [
        ['icon' => '🤝', 'label' => 'Nos partenaires', 'desc' => 'Ils nous soutiennent', 'route' => 'v2.partners'],
        ['icon' => '💼', 'label' => 'Devenir partenaire', 'desc' => 'Soutenir, recruter, être visible', 'route' => 'v2.partners', 'anchor' => '#formulaire'],
      ],
    ],
  ];
@endphp

<a class="nav-link" href="{{ route('home') }}">Accueil</a>

@foreach ($menus as $menu)
  <div class="nav-item{{ $loop->index >= 2 ? ' nav-item--end' : '' }}{{ count($menu['items']) <= 2 ? ' nav-item--compact' : '' }}" id="item-{{ $menu['id'] }}">
    <a class="nav-link" href="{{ $menu['href'] }}" aria-haspopup="true" aria-expanded="false" aria-controls="{{ $menu['id'] }}">{{ $menu['label'] }}</a>
    <div class="mega" id="{{ $menu['id'] }}">
      <div class="mega__inner">
        <a class="mega__title" href="{{ $menu['href'] }}">{{ $menu['label'] }} <span aria-hidden="true">→</span></a>
        @foreach ($menu['items'] as $item)
          @php
            $href = \Illuminate\Support\Facades\Route::has($item['route'])
              ? route($item['route']) . ($item['anchor'] ?? '')
              : $menu['href'];
          @endphp
          <a href="{{ $href }}">
            <span class="mega__icon" aria-hidden="true">{{ $item['icon'] }}</span>
            <span class="mega__text"><b>{{ $item['label'] }}</b><small>{{ $item['desc'] }}</small></span>
          </a>
        @endforeach
      </div>
    </div>
  </div>
@endforeach

<a class="nav-link" href="{{ route('blog.index') }}">Actualités</a>
