{{--
  Référencement (lot 32) : robots, titre, description, canonique, Open Graph, Twitter, données structurées (JSON-LD),
  vérifications Search Console / Bing. Une page peut fournir ses propres balises via @section('head') (ex. articles).
--}}
@php
  $routeName = (string) optional(request()->route())->getName();
  $seoPage = ((array) config('seo.pages'))[$routeName] ?? null;
  $indexable = is_array($seoPage) && ! config('jnuaf.noindex') && empty($pageDraft);
  $robots = trim($__env->yieldContent('robots')) ?: ($indexable ? 'index,follow,max-image-preview:large' : 'noindex,nofollow');
  $pageTitle = trim($__env->yieldContent('title'));
  $siteName = str_replace('#', '', (string) (config('seo.site_name') ?: 'JNUAF'));
  $seoTitle = ($seoPage[0] ?? null) ?: ($pageTitle !== '' ? (str_ends_with($pageTitle, 'JNUAF') ? $pageTitle : $pageTitle.' · '.$siteName) : $siteName);
  $seoDesc = trim($__env->yieldContent('description')) ?: (($seoPage[1] ?? null) ?: 'Journée du Numérique au Féminin : le numérique, l’IA et la cybersécurité pour les filles et les femmes, en Afrique et en Europe.');
  $canonical = url()->current();
  $image = asset(config('seo.default_image'));
  $custom = trim($__env->yieldContent('head')) !== '';
  $sameAs = array_values(array_filter(array_merge(array_column((array) config('jnuaf_social.links'), 'url'), (array) config('seo.same_as')), fn ($u) => str_starts_with((string) $u, 'https://') && ! str_contains($u, 'chat.whatsapp.com')));
@endphp
<meta name="robots" content="{{ $robots }}">
<title>{{ $seoTitle }}</title>
@if (! $custom)
<meta name="description" content="{{ $seoDesc }}">
@if ($indexable)<link rel="canonical" href="{{ $canonical }}">@endif
<meta property="og:type" content="website">
<meta property="og:locale" content="fr_FR">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDesc }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $image }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDesc }}">
<meta name="twitter:image" content="{{ $image }}">
@endif
<meta name="theme-color" content="#14592A">
@if (config('jnuaf.seo.google_verification'))<meta name="google-site-verification" content="{{ config('jnuaf.seo.google_verification') }}">@endif
@if (config('jnuaf.seo.bing_verification'))<meta name="msvalidate.01" content="{{ config('jnuaf.seo.bing_verification') }}">@endif
@if ($indexable)
@php
  $org = ['@context' => 'https://schema.org', '@graph' => [
      ['@type' => 'Organization', '@id' => route('home').'#org', 'name' => 'JNUAF – Journée du Numérique au Féminin', 'alternateName' => ['JNUAF', 'JNUAF.ORG'], 'url' => route('home'),
       'logo' => asset('images/logo.jpg'), 'sameAs' => $sameAs,
       'contactPoint' => [['@type' => 'ContactPoint', 'contactType' => 'customer support', 'email' => config('jnuaf.contact_email', 'contact@jnuaf.org'), 'availableLanguage' => ['fr']]]],
      ['@type' => 'WebSite', '@id' => route('home').'#site', 'name' => $siteName, 'url' => route('home'), 'inLanguage' => 'fr', 'publisher' => ['@id' => route('home').'#org']],
  ]];
  if (in_array($routeName, ['home', 'v2.editions', 'v2.register'], true) && config('jnuaf.event_date')) {
      $org['@graph'][] = ['@type' => 'Event', 'name' => 'JNUAF – Journée du Numérique au Féminin',
          'eventStatus' => 'https://schema.org/EventScheduled',
          'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode', 'isAccessibleForFree' => true,
          'description' => 'Conférences, ateliers et mentorat autour du numérique, de l’IA et de la cybersécurité pour les filles et les femmes.',
          'image' => [$image], 'organizer' => ['@id' => route('home').'#org'], 'url' => route('v2.register'),
          'location' => \App\Models\Territory::query()->where('is_active', true)->get(['city', 'country'])->map(fn ($t) => ['@type' => 'Place', 'name' => 'JNUAF '.$t->city, 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $t->city, 'addressCountry' => $t->country]])->values()->all(),
          'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR', 'availability' => 'https://schema.org/InStock', 'url' => route('v2.register')]];
  }
@endphp
<script type="application/ld+json">{!! json_encode($org, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endif
