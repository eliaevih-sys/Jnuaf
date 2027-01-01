<section class="partner-band" aria-labelledby="partner-band-title">
  <div class="wrap">
    <div class="pb-main">
      <div class="pb-text">
        <p class="pb-eyebrow">Partenaires &amp; sponsors</p>
        <h2 id="partner-band-title">Soutenez l’édition {{ config('jnuaf.edition') }}</h2>
        <p>Depuis 2021, la JNUAF inspire, forme et connecte les femmes du numérique, d’Abidjan à Paris. Devenez partenaire de l’édition {{ config('jnuaf.edition') }} et de la Tournée du Numérique :</p>
        <ul class="pb-points">
          <li><b>Recrutez</b> des talents féminins grâce à la Boîte à CV VIP</li>
          <li><b>Valorisez</b> votre engagement RSE et vos role models</li>
          <li><b>Gagnez en visibilité</b> en Afrique et en Europe</li>
        </ul>
      </div>
      <figure class="pb-visual">
        <img src="{{ asset('images/site/bandeau-partenaires.jpeg') }}" alt="Participantes de la JNUAF à Abidjan" width="720" height="720" loading="lazy">
        <a class="btn pb-cta cta-glow" href="{{ route('v2.partners') }}#partner-form">Devenir partenaire <span aria-hidden="true">&rarr;</span></a>
      </figure>
    </div>
    @include('partials.achievements', ['limit' => 4])
  </div>
</section>
