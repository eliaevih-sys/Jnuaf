{{-- Lot 38 : chiffres d'impact vérifiés (affichés seulement s'il y en a de publiés, et si la page Impact n'est pas masquée). --}}
@php($figures = $figures ?? \App\Models\ImpactFigure::published())
@if ($figures->isNotEmpty())
<section class="impact" aria-label="Notre impact"><div class="wrap">
  <div class="sec-head phead"><p class="eyebrow">Notre impact</p><h2>Des chiffres <span class="o">vérifiés</span></h2></div>
  <div class="impact-grid">
    @foreach ($figures as $f)
      <figure class="impact-card"><span class="impact-ico" aria-hidden="true">{{ $f->icon ?: '✨' }}</span>
        <b class="impact-val" data-count="{{ $f->value }}">{{ $f->value }}</b><figcaption>{{ $f->label }}@if ($f->period)<small>{{ $f->period }}</small>@endif<small class="impact-src">Source : {{ $f->source }} · vérifié le {{ $f->verified_at->format('d/m/Y') }}</small></figcaption></figure>
    @endforeach
  </div>
</div></section>
@endif
