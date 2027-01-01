{{-- FAQ publique : les questions-réponses validées dans Admin → Chatbot PHENIXIA (les mêmes que celles du chatbot). --}}
@php
  $order = ['À propos', 'Participer', 'Éditions', 'Partenaires', 'Pratique', 'Données'];
  try {
      $faqs = \Illuminate\Support\Facades\DB::table('chatbot_faqs')->where('active', 1)->orderBy('id')->get(['id', 'category', 'question', 'answer']);
  } catch (\Throwable $e) {
      $faqs = collect();
  }
  $groups = $faqs->groupBy(fn ($f) => $f->category ?: 'Autres questions')
      ->sortBy(fn ($items, $cat) => ($i = array_search($cat, $order, true)) === false ? 99 : $i);
@endphp
<section class="pblock" id="faq" style="padding-top:0">
  <div class="wrap">
    <div class="sec-head phead">
      <p class="eyebrow">Questions fréquentes</p>
      <h2>Bon <span class="o">à savoir</span></h2>
      <p class="lede">Vous ne trouvez pas votre réponse ? Posez-la à PHENIXIA, notre assistant, ou écrivez-nous à <a href="mailto:{{ config('jnuaf.contact_email', 'contact@jnuaf.org') }}">{{ config('jnuaf.contact_email', 'contact@jnuaf.org') }}</a>.</p>
    </div>
    @if ($groups->isNotEmpty())
      <div class="faq-search"><label for="faqQ" class="visually-hidden">Rechercher une question</label><input id="faqQ" type="search" placeholder="Rechercher une question (badge, comité, partenaire…)" autocomplete="off"></div>
      <nav class="faq-cats" aria-label="Thèmes">@foreach ($groups as $cat => $items)<a href="#faq-{{ \Illuminate\Support\Str::slug($cat) }}">{{ $cat }} <span>{{ $items->count() }}</span></a>@endforeach</nav>
      @foreach ($groups as $cat => $items)
        <h3 class="faq-cat" id="faq-{{ \Illuminate\Support\Str::slug($cat) }}">{{ $cat }}</h3>
        <div class="faq">
          @foreach ($items as $f)
            <details><summary>{{ $f->question }}</summary><p>{!! \App\Models\PostComment::linkify($f->answer) !!}</p></details>
          @endforeach
        </div>
      @endforeach
      <p class="faq-empty muted" id="faqEmpty" hidden>Aucune question ne correspond. Essayez un autre mot, ou demandez à PHENIXIA.</p>
      <script>
      (function () {
        var q = document.getElementById('faqQ'); if (!q) return;
        var norm = function (s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); };
        q.addEventListener('input', function () {
          var v = norm(q.value.trim()), any = false;
          document.querySelectorAll('#faq details').forEach(function (d) { var ok = !v || norm(d.textContent).indexOf(v) !== -1; d.hidden = !ok; if (ok) any = true; if (v && ok) d.open = true; });
          document.querySelectorAll('#faq .faq-cat').forEach(function (h) { var box = h.nextElementSibling; h.hidden = box && !box.querySelector('details:not([hidden])'); });
          document.getElementById('faqEmpty').hidden = any;
        });
      })();
      </script>
    @else
      <div class="faq">
        <details open><summary>Comment rejoindre le comité d'organisation ?</summary><p>Déposez votre candidature sur la page <a href="{{ route('v2.committee') }}">Comité</a> avec un CV, une lettre de motivation et une photo.</p></details>
        <details><summary>L'inscription est-elle payante ?</summary><p>Aucun paiement n'est demandé lors de l'inscription.</p></details>
      </div>
    @endif
  </div>
</section>
