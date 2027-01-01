{{-- Réseaux sociaux : mêmes SVG que le design validé. Structure fonctionnelle inchangée. --}}
@php
  $defaultLinks = [
    ['label' => 'Facebook', 'url' => 'https://www.facebook.com/jnuaforg', 'tip' => 'Facebook : actualités, photos et annonces de la JNUAF', 'icon' => 'facebook'],
    ['label' => 'Instagram', 'url' => 'https://www.instagram.com/jnuaf/', 'tip' => 'Instagram : coulisses, visuels et stories des événements', 'icon' => 'instagram'],
    ['label' => 'LinkedIn', 'url' => 'https://www.linkedin.com/company/jnuaforg/', 'tip' => 'LinkedIn : partenariats, intervenant(e)s et opportunités professionnelles', 'icon' => 'linkedin'],
    ['label' => 'Chaîne WhatsApp', 'url' => 'https://whatsapp.com/channel/0029VbBT1GUGehETr62UCc0w', 'tip' => 'Chaîne WhatsApp : recevoir les annonces officielles', 'icon' => 'whatsapp'],
    ['label' => 'Communauté WhatsApp', 'url' => 'https://chat.whatsapp.com/K522h400XTdG4SU96FxKXb?s=cl&p=i&mlu=4&ilr=4', 'tip' => 'Communauté WhatsApp : échanger avec les membres et participantes', 'icon' => 'whatsapp-community'],
  ];
  $configured = config('jnuaf_social.links', []);
  $links = is_array($configured) && count($configured) > 0 ? $configured : $defaultLinks;
  $iconFor = function (array $link): string {
    if (! empty($link['icon'])) { return (string) $link['icon']; }
    $haystack = mb_strtolower((string) ($link['label'] ?? '') . ' ' . (string) ($link['url'] ?? ''));
    if (str_contains($haystack, 'facebook')) { return 'facebook'; }
    if (str_contains($haystack, 'instagram')) { return 'instagram'; }
    if (str_contains($haystack, 'linkedin')) { return 'linkedin'; }
    if (str_contains($haystack, 'channel') || str_contains($haystack, 'chaîne')) { return 'whatsapp'; }
    if (str_contains($haystack, 'whatsapp') || str_contains($haystack, 'chat.whatsapp')) { return 'whatsapp-community'; }
    return 'facebook';
  };
@endphp

@if (count($links) > 0)
  <nav class="social-links social-icons" aria-label="Nos réseaux et communautés">
    <p class="social-title">Nous suivre :</p>
    <ul>
      @foreach ($links as $link)
        @php
          $label = (string) ($link['label'] ?? 'Réseau social');
          $tip = (string) ($link['tip'] ?? $link['title'] ?? $label);
          $icon = $iconFor($link);
        @endphp
        <li>
          <a href="{{ $link['url'] }}"
             target="_blank"
             rel="noopener noreferrer"
             data-tip="{{ $tip }}"
             title="{{ $tip }}"
             aria-label="{{ $label }} (s’ouvre dans un nouvel onglet)">
            @switch($icon)
              @case('facebook')
                <svg class="social-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M13.5 22v-8h2.7l.4-3.2h-3.1V8.8c0-.9.3-1.6 1.6-1.6h1.7V4.3c-.3 0-1.3-.1-2.5-.1-2.5 0-4.1 1.5-4.1 4.3v2.3H7.4V14h2.8v8z"/></svg>
                @break
              @case('instagram')
                <svg class="social-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2" d="M7 3h10a4 4 0 014 4v10a4 4 0 01-4 4H7a4 4 0 01-4-4V7a4 4 0 014-4z"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1.2" fill="currentColor"/></svg>
                @break
              @case('linkedin')
                <svg class="social-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M4.5 9h3.6v11H4.5zM6.3 3.5a2.1 2.1 0 110 4.2 2.1 2.1 0 010-4.2zM10.2 9h3.4v1.5h.1c.5-.9 1.7-1.8 3.4-1.8 3.7 0 4.4 2.4 4.4 5.5V20h-3.6v-5.1c0-1.2 0-2.8-1.7-2.8s-2 1.3-2 2.7V20h-3.6z"/></svg>
                @break
              @case('whatsapp')
                <svg class="social-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="M12 3a9 9 0 00-7.8 13.5L3 21l4.6-1.2A9 9 0 1012 3z"/><path fill="currentColor" d="M9.2 7.8c.2 0 .5 0 .7.5l.7 1.7c.1.2 0 .4-.1.6l-.5.6c.6 1.1 1.5 2 2.7 2.6l.6-.7c.2-.2.4-.2.6-.1l1.6.8c.3.1.4.3.4.5 0 .6-.4 1.6-1.6 1.7-1.4.2-3.9-.6-5.6-2.7-1.2-1.4-1.5-2.8-1.3-3.7.2-1 .9-1.8 1.8-1.8z"/></svg>
                @break
              @case('whatsapp-community')
                <svg class="social-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="M12 3a9 9 0 00-7.8 13.5L3 21l4.6-1.2A9 9 0 1012 3z"/><circle cx="9.5" cy="11" r="1.4" fill="currentColor"/><circle cx="14.5" cy="11" r="1.4" fill="currentColor"/><path fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" d="M7.8 15.2c.9-1 2.4-1.5 4.2-1.5s3.3.5 4.2 1.5"/></svg>
                @break
            @endswitch
            <span class="visually-hidden">{{ $label }}</span>
          </a>
        </li>
      @endforeach
    </ul>
  </nav>
@endif
