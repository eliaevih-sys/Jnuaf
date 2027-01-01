  @if (session('parent_ok') || $done)
    <div class="confirm" role="status"><strong>Merci, votre accord est enregistré.</strong><span>{{ $registration->first_name }} reçoit son badge d’accès par e-mail.</span></div>
  @else
  <form class="form-card" method="POST" action="{{ route('parent.consent.store', $token) }}">@csrf
    <p><b>{{ $registration->first_name }} {{ $registration->last_name }}</b> souhaite participer à la <b>{{ $registration->eventTitle() }}</b> ({{ $registration->territory?->city }}, {{ $registration->eventDate()->locale('fr')->translatedFormat('j F Y') }}). L’événement est gratuit.</p>
    <div class="field"><label>Votre nom (parent ou responsable légal) *</label><input name="parent_name" value="{{ old('parent_name', $registration->parent_name) }}" required maxlength="120"><span class="err">{{ $errors->first('parent_name') }}</span></div>
    <label class="consent"><input type="checkbox" name="agree" value="1" required> <span>J’autorise l’inscription de {{ $registration->first_name }} et le traitement de ses données (nom, prénom, e-mail, ville) pour l’organisation de l’événement.</span></label>
    <button class="btn btn-orange" type="submit">Je donne mon accord</button>
  </form>
  @endif
</div></section>
