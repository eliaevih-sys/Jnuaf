  @if (session('survey_ok') || $done)
    <div class="confirm" role="status"><strong>Merci {{ $registration->first_name }} !</strong><span>Votre avis est bien enregistré. Il aide l’équipe à préparer la prochaine édition.</span></div>
  @else
  <form class="form-card" method="POST" action="{{ request()->fullUrl() }}">@csrf
    <fieldset class="field"><legend class="legend">Recommanderiez-vous la JNUAF à une amie ? (0 = pas du tout, 10 = absolument) *</legend>
      <div class="sv-scale">@for ($i = 0; $i <= 10; $i++)<label><input type="radio" name="score" value="{{ $i }}" required><span>{{ $i }}</span></label>@endfor</div></fieldset>
    <fieldset class="field"><legend class="legend">Reviendrez-vous à la prochaine édition ?</legend>
      <div class="seg"><input type="radio" id="sv-y" name="would_return" value="1"><label for="sv-y">Oui</label><input type="radio" id="sv-n" name="would_return" value="0"><label for="sv-n">Non</label></div></fieldset>
    <div class="field"><label>Ce qui vous a le plus plu</label><textarea name="liked" rows="3" maxlength="2000"></textarea></div>
    <div class="field"><label>Ce qu’on peut améliorer</label><textarea name="improve" rows="3" maxlength="2000"></textarea></div>
    <button class="btn btn-orange" type="submit">Envoyer mon avis</button>
  </form>
  @endif
</div></section>
