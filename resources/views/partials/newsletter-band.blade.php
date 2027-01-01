<section id="newsletter" class="newsletter-band" aria-labelledby="newsletter-title">
  <div class="wrap">
    <form class="nl-form" method="POST" action="{{ route('newsletter.subscribe') }}#newsletter">
      @csrf
      <p class="nl-text"><strong id="newsletter-title">Newsletter JNUAF</strong> <span>Éditions, événements et opportunités, directement dans votre boîte mail.</span></p>
      <label class="visually-hidden" for="nl-email">Votre adresse e-mail</label>
      <input id="nl-email" type="email" name="email" placeholder="votre@email.com" autocomplete="email" required value="{{ old('email') }}">
      <input type="text" name="website" tabindex="-1" autocomplete="off" class="ft-hp" aria-hidden="true">
      <label class="nl-consent"><input type="checkbox" name="consent" value="1" required> J’accepte de la recevoir</label>
      <button class="btn" type="submit">S’inscrire</button>
    </form>
    @if (session('newsletter_status'))<p class="nl-msg nl-ok" role="status">{{ session('newsletter_status') }}</p>@endif
    @if ($errors->has('email') || $errors->has('consent'))<p class="nl-msg nl-err" role="alert">{{ $errors->first('email') ?: $errors->first('consent') }}</p>@endif
  </div>
</section>
