{{-- Réalisations des éditions passées, présentées comme les cartes des villes. $limit facultatif. --}}
@php($items = array_slice(config('jnuaf.achievements', []), 0, $limit ?? 99))
<div class="ach-grid" style="--n: {{ count($items) }}">
  @foreach ($items as $w)
    <article class="t-card ach-card"><span class="t-code">{{ $w['value'] }}</span><span class="t-city">{{ $w['title'] }}</span><span class="t-country">{{ $w['caption'] }}</span></article>
  @endforeach
</div>
