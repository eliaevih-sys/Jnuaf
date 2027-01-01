  @if (! empty($done))
    <p class="lede">{{ $accepted ? 'Merci ! Votre photo, votre nom et votre pôle peuvent maintenant apparaître sur la page Équipe.' : 'C’est noté : vous n’apparaissez pas sur la page Équipe.' }}</p>
    <p><a class="btn" href="{{ route('v2.team') }}">Voir la page Équipe</a></p>
  @else
    <p class="lede">Bonjour {{ $name }}, acceptez-vous que votre <strong>photo</strong>, votre <strong>nom</strong> et votre <strong>pôle</strong> soient affichés publiquement sur la page Équipe du site ?</p>
    <p class="muted">Situation actuelle : {{ $given ? 'accord donné' : 'pas d’accord' }}. Vous pourrez changer d’avis à tout moment.</p>
    <form method="POST" action="{{ $action }}" style="display:flex;gap:12px;flex-wrap:wrap;margin-top:16px">
      @csrf
      <button class="btn" type="submit" name="choice" value="yes">J’accepte</button>
      <button class="btn ghost" type="submit" name="choice" value="no">Je refuse</button>
    </form>
  @endif
</div></section>
