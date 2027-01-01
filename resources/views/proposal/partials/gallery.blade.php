@php
  $folders = $folders ?? ($proposalGallery ?? []);
  $folders = $folders instanceof \Illuminate\Support\Collection ? $folders->all() : (array) $folders;
  $prefix = $prefix ?? 'gallery';

  $cleanGallery = function ($value) {
    $sanitized = str_replace(
      ['#JNUAF.ORG', '#', '2026 – 2027', '2026-2027', '2027'],
      ['JNUAF', '', '2026', '2026', ''],
      (string) $value
    );
    return trim(preg_replace('/\s+/', ' ', $sanitized));
  };

  foreach ($folders as &$folder) {
    foreach (['key', 'name', 'edition'] as $field) {
      if (array_key_exists($field, $folder)) { $folder[$field] = $cleanGallery($folder[$field]); }
    }
    foreach ($folder['photos'] ?? [] as &$photo) {
      if (array_key_exists('title', $photo)) { $photo['title'] = $cleanGallery($photo['title']); }
    }
    unset($photo);
  }
  unset($folder);
@endphp

<div class="gfolders" data-gallery>
  @if ($folders !== [])
    <div class="gfolders__grid">
      @foreach ($folders as $i => $folder)
        @php
          $panelId = $prefix . '-panel-' . $i;
        @endphp
        <button
          class="gfolder"
          type="button"
          data-gallery-open
          aria-label="Ouvrir le dossier {{ $folder['name'] }}, {{ $folder['count'] }}"
          aria-controls="{{ $panelId }}"
          aria-expanded="false"
          data-reveal
          style="--d: {{ $i * 70 }}ms"
        >
          <img src="{{ asset($folder['cover']) }}" alt="Couverture du dossier {{ $folder['name'] }}" loading="lazy">
          <span class="gfolder__meta">
            <b>{{ $folder['name'] }}</b>
            <i aria-hidden="true">Ouvrir le dossier →</i>
          </span>
        </button>
      @endforeach
    </div>

    @foreach ($folders as $i => $folder)
      @php
        $panelId = $prefix . '-panel-' . $i;
        $photos = $folder['photos'] ?? [];
      @endphp
      <section class="gpanel" id="{{ $panelId }}" data-gallery-panel hidden aria-labelledby="{{ $panelId }}-title">
        <header class="gpanel__head">
          <div>
            <p class="eyebrow">{{ $folder['edition'] }}</p>
            <h3 id="{{ $panelId }}-title">{{ $folder['name'] }}</h3>
            <p>{{ count($photos) }} photos · touchez une image pour l’agrandir</p>
          </div>
          <button class="gpanel__close" type="button" data-gallery-close aria-label="Fermer le dossier {{ $folder['name'] }}">Fermer <span aria-hidden="true">×</span></button>
        </header>

        @if ($photos !== [])
          <div class="gshots">
            @foreach ($photos as $j => $photo)
              <button
                class="gshot"
                type="button"
                data-lightbox
                data-lightbox-group="{{ $prefix }}-{{ $folder['key'] }}"
                data-lightbox-index="{{ $j }}"
                data-lightbox-full="{{ asset($photo['full']) }}"
                data-lightbox-caption="{{ $folder['name'] }} · {{ $photo['title'] }} · {{ $j + 1 }}/{{ count($photos) }}"
                aria-label="Agrandir la photo {{ $j + 1 }} sur {{ count($photos) }} : {{ $photo['title'] }}"
              >
                <img src="{{ asset($photo['thumb']) }}" alt="{{ $photo['title'] }}" loading="lazy">
              </button>
            @endforeach
          </div>
        @else
          <p class="gpanel__empty">Les photos de ce dossier seront ajoutées prochainement.</p>
        @endif
      </section>
    @endforeach
  @else
    <p class="gallery-note">Les dossiers photos seront ajoutés prochainement.</p>
  @endif
</div>
