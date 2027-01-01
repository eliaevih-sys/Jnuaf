  @if (! empty($done))
    <p class="lede">Merci {{ $name }} ! Votre lien LinkedIn est enregistré : votre nom est maintenant cliquable sur la page Équipe (si vous y apparaissez).</p>
    <p><a class="btn" href="{{ route('v2.team') }}">Voir la page Équipe</a></p>
  @else
    <p class="lede">Bonjour {{ $name }}, collez ci-dessous l’adresse de votre profil LinkedIn. Elle sera reliée à votre nom sur la page Équipe.</p>
    <form method="POST" action="{{ $action }}" data-validate style="display:grid;gap:12px;margin-top:16px">
      @csrf
      <div @class(['field', 'invalid' => $errors->has('linkedin')])>
        <label for="li-url">Lien de votre profil LinkedIn *</label>
        <input id="li-url" name="linkedin" type="url" inputmode="url" required maxlength="255" value="{{ old('linkedin', $current) }}" placeholder="https://www.linkedin.com/in/votre-nom">
        <span class="err">{{ $errors->first('linkedin') }}</span>
      </div>
      <p class="fine">Astuce : sur LinkedIn, ouvrez votre profil, puis « Coordonnées » ; l’adresse commence par linkedin.com/in/.</p>
      <div><button class="btn btn-orange" type="submit">Enregistrer</button></div>
    </form>
  @endif
</div></section>
