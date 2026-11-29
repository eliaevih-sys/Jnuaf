@php
  $folders = $folders ?? ($proposalGallery ?? []);
  $prefix = $prefix ?? 'gallery';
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
            <i aria-hidden="true">Voir les {{ $folder['count'] }} →</i>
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
            <p>{{ $folder['count'] }} · touchez une image pour l’agrandir <span class="gpanel__count" data-gallery-progress>1 / {{ count($photos) }}</span></p>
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
