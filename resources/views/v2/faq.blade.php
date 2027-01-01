@extends('proposal.layout')

@section('title', 'FAQ · JNUAF')

@section('content')
@php
  $faqEmail = config('jnuaf.contact_email', 'contact@jnuaf.org');
  $order = ['À propos', 'Participer', 'Éditions', 'Partenaires', 'Pratique', 'Données'];
  try {
      $faqs = \Illuminate\Support\Facades\DB::table('chatbot_faqs')->where('active', 1)->orderBy('id')->get(['id', 'category', 'question', 'answer']);
  } catch (\Throwable $e) {
      $faqs = collect();
  }
  $groups = $faqs->groupBy(fn ($f) => $f->category ?: 'Autres questions')
      ->sortBy(fn ($items, $cat) => ($i = array_search($cat, $order, true)) === false ? 99 : $i);

  $plain = fn ($text) => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $text), ENT_QUOTES, 'UTF-8')));

  $blocks = [];
  ob_start();
@endphp
<span id="faq" aria-hidden="true"></span>
<div class="faq-search">
  <label for="faqQ" class="visually-hidden">Rechercher une question</label>
  <input id="faqQ" type="search" placeholder="Rechercher une question (badge, comité, partenaire…)" autocomplete="off">
</div>
@if ($groups->isNotEmpty())
  <nav class="faq-cats" aria-label="Thèmes">@foreach ($groups as $cat => $items)<a href="#bloc-{{ 1 + $loop->index }}">{{ $cat }} <span>{{ $items->count() }}</span></a>@endforeach</nav>
@endif
<p class="faq-empty muted" id="faqEmpty" hidden>Aucune question ne correspond. Essayez un autre mot, ou demandez à PHENIXIA.</p>
<script>
(function () {
  var q = document.getElementById('faqQ'); if (!q) return;
  var norm = function (s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); };
  q.addEventListener('input', function () {
    var v = norm(q.value.trim()), any = false;
    document.querySelectorAll('.pblock--list').forEach(function (section) {
      var shown = 0;
      section.querySelectorAll('details').forEach(function (d) {
        var ok = !v || norm(d.textContent).indexOf(v) !== -1;
        d.hidden = !ok;
        if (ok) { shown++; any = true; }
        if (v && ok) { d.open = true; }
      });
      var head = section.querySelector('.phead');
      if (head) { head.hidden = shown === 0; }
    });
    var empty = document.getElementById('faqEmpty');
    if (empty) { empty.hidden = any; }
  });
})();
</script>
@php
  $blocks[] = ['type' => 'html', 'html' => ob_get_clean()];

  if ($groups->isNotEmpty()) {
    foreach ($groups as $cat => $items) {
      $blocks[] = [
        'type' => 'list',
        'eyebrow' => 'Questions fréquentes',
        'title' => e((string) $cat),
        'items' => $items->map(fn ($f) => [
          $plain($f->question), $plain($f->answer),
        ])->all(),
      ];
    }
  } else {
    $blocks[] = [
      'type' => 'list',
      'eyebrow' => 'Questions fréquentes',
      'title' => 'Bon à <em>savoir</em>',
      'items' => [
        ['Comment rejoindre le comité d’organisation ?', 'Déposez votre candidature sur la page Comité avec un CV, une lettre de motivation et une photo.'],
        ['L’inscription est-elle payante ?', 'Aucun paiement n’est demandé lors de l’inscription.'],
      ],
    ];
  }

  $page = [
    'eyebrow' => 'Questions fréquentes',
    'title' => ['Bon à savoir,', 'avant de participer'],
    'lead' => 'Vous ne trouvez pas votre réponse ? Posez-la à PHENIXIA, notre assistant, ou écrivez-nous à ' . $faqEmail . '.',
    'meta' => ['Inscription gratuite', 'Comité & bénévolat', 'Partenariats'],
    'blocks' => $blocks,
    'cta' => [
      'title' => 'Vous avez encore une question ?',
      'text' => 'Notre équipe vous répond, et l’assistant PHENIXIA est disponible à toute heure.',
      'label' => 'Poser ma question',
      'href' => route('v2.chat'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'faq'])
@endsection
