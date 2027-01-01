@php
  $brand = str_replace('#', '', config('jnuaf.organisation.name'));
  $contacts = \App\Support\SiteStats::zoneContacts();
  $cities = \App\Models\Territory::where('is_active', true)->orderBy('position')->pluck('city');
  $visits = \App\Support\SiteStats::visits();

  $defaultSocials = [
    ['label' => 'Facebook', 'url' => 'https://www.facebook.com/jnuaforg', 'tip' => 'Facebook : actualités, photos et annonces de la JNUAF', 'icon' => 'facebook'],
    ['label' => 'Instagram', 'url' => 'https://www.instagram.com/jnuaf/', 'tip' => 'Instagram : coulisses, visuels et stories des événements', 'icon' => 'instagram'],
    ['label' => 'LinkedIn', 'url' => 'https://www.linkedin.com/company/jnuaforg/', 'tip' => 'LinkedIn : partenariats, intervenant(e)s et opportunités professionnelles', 'icon' => 'linkedin'],
    ['label' => 'Chaîne WhatsApp', 'url' => 'https://whatsapp.com/channel/0029VbBT1GUGehETr62UCc0w', 'tip' => 'Chaîne WhatsApp : recevoir les annonces officielles', 'icon' => 'whatsapp'],
    ['label' => 'Communauté WhatsApp', 'url' => 'https://chat.whatsapp.com/K522h400XTdG4SU96FxKXb?s=cl&p=i&mlu=4&ilr=4', 'tip' => 'Communauté WhatsApp : échanger avec les membres et participantes', 'icon' => 'whatsapp-community'],
  ];
  $configuredSocials = config('jnuaf_social.links', []);
  $socials = is_array($configuredSocials) && count($configuredSocials) > 0 ? $configuredSocials : $defaultSocials;
  $iconFor = function (array $link): string {
    if (! empty($link['icon'])) { return (string) $link['icon']; }
    $haystack = mb_strtolower((string) ($link['label'] ?? '') . ' ' . (string) ($link['url'] ?? ''));
    if (str_contains($haystack, 'facebook')) { return 'facebook'; }
    if (str_contains($haystack, 'instagram')) { return 'instagram'; }
    if (str_contains($haystack, 'linkedin')) { return 'linkedin'; }
    if (str_contains($haystack, 'channel') || str_contains($haystack, 'chaîne')) { return 'whatsapp'; }
    if (str_contains($haystack, 'whatsapp')) { return 'whatsapp-community'; }
    return 'facebook';
  };
@endphp

<footer id="pied-de-page" class="site-footer">
  <div class="wrap">
    <div class="footer-grid">
      <div class="footer-brand">
        <h3>{{ $brand }}</h3>
        <p>La Journée du Numérique au Féminin rassemble, forme et met en lumière les femmes du numérique, de l’Afrique à l’Europe.</p>
        <p class="social-title">Nous suivre :</p>
        <div class="socials">
          @foreach ($socials as $link)
            @php
              $label = (string) ($link['label'] ?? 'Réseau social');
              $tip = (string) ($link['tip'] ?? $link['title'] ?? $label);
              $icon = $iconFor($link);
            @endphp
            <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" data-tip="{{ $tip }}" title="{{ $tip }}" aria-label="{{ $label }} (s’ouvre dans un nouvel onglet)">
              @include('proposal.partials.social-icon', ['name' => $icon])
              <span class="visually-hidden">{{ $label }}</span>
            </a>
          @endforeach
        </div>
      </div>

      <div class="footer-col">
        <h4>Découvrir</h4>
        <a href="{{ route('v2.about') }}#qui-sommes-nous">Qui sommes-nous</a>
        <a href="{{ route('v2.team') }}">Équipe</a>
        <a href="{{ route('blog.index') }}">Actualités</a>
      </div>

      <div class="footer-col">
        <h4>Participer</h4>
        <a href="{{ route('v2.register') }}">S’inscrire</a>
        <a href="{{ route('v2.committee') }}">Rejoindre le comité</a>
        <a href="{{ route('v2.partners') }}">Devenir partenaire</a>
        <a href="{{ route('v2.faq') }}">FAQ</a>
      </div>

      <div class="footer-col">
        <h4>Nous contacter</h4>
        @foreach ($contacts as $c)
          @if ($c['phone'])
            <a class="footer-contact" href="https://wa.me/{{ preg_replace('/\D+/', '', $c['phone']) }}?text={{ rawurlencode('Bonjour JNUAF, ') }}" target="_blank" rel="noopener noreferrer">
              @include('proposal.partials.social-icon', ['name' => 'whatsapp-contact'])
              <span>Zone {{ $c['zone'] }} WhatsApp</span>
            </a>
          @endif
        @endforeach
        <a class="footer-contact" href="mailto:{{ config('jnuaf.contact_email', 'contact@jnuaf.org') }}?subject={{ rawurlencode('Contact via le site JNUAF') }}">
          @include('proposal.partials.social-icon', ['name' => 'mail'])
          <span>Nous écrire</span>
        </a>
      </div>
    </div>

    <div class="footer-bottom">
      <span>&copy; {{ now()->year }} Association JNUAF · Journée du Numérique au Féminin · <a href="{{ route('v2.legal') }}">Mentions légales</a> · <a href="{{ route('v2.legal') }}#confidentialite">Confidentialité</a> · <a href="{{ route('cookies') }}">Cookies</a></span>
      <span>
        @if ($cities->isNotEmpty()){{ $cities->implode(' · ') }}@endif
        <span class="flip-counter ft-visits-row" data-url="{{ route('v2.visits') }}" data-value="{{ $visits }}">
          <span class="flip-digits" aria-hidden="true">@foreach (str_split(str_pad((string) $visits, 4, '0', STR_PAD_LEFT)) as $d)<span class="flip-d">{{ $d }}</span>@endforeach</span>
          <span class="flip-label">Visiteurs</span>
          <span class="visually-hidden" data-visits-text>{{ number_format($visits, 0, ',', ' ') }} visiteurs</span>
        </span>
      </span>
    </div>
  </div>
</footer>

<script>
(function () {
  var box = document.querySelector('.flip-counter'); if (!box) return;
  var digits = box.querySelector('.flip-digits'), txt = box.querySelector('[data-visits-text]');
  function render(n, animate) {
    var s = String(n); while (s.length < 4) { s = '0' + s; }
    while (digits.children.length < s.length) {
      var e = document.createElement('span'); e.className = 'flip-d'; e.textContent = '0'; digits.insertBefore(e, digits.firstChild);
    }
    s.split('').forEach(function (ch, i) {
      var d = digits.children[i];
      if (d.textContent !== ch) {
        if (animate) {
          d.classList.remove('flip'); void d.offsetWidth; d.classList.add('flip');
          setTimeout(function () { d.textContent = ch; }, 280);
        } else { d.textContent = ch; }
      }
    });
    txt.textContent = Number(n).toLocaleString('fr-FR') + ' visiteurs';
    box.dataset.value = n;
  }
  Array.prototype.forEach.call(digits.children, function (d, i) { setTimeout(function () { d.classList.add('flip'); }, 150 * i); });
  setInterval(function () {
    fetch(box.dataset.url, { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (j && j.visits && Number(j.visits) !== Number(box.dataset.value)) { render(j.visits, true); } })
      .catch(function () {});
  }, 45000);
})();
</script>
