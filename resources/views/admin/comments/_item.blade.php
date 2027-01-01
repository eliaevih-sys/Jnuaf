{{-- Un message du fil (administration) : auteur, texte avec liens cliquables, actions, réponse et modification. --}}
@php($match = $status === 'all' || $c->status === $status)
<div class="cm-item @if ($c->parent_id) cm-reply @endif @if ($c->is_team) cm-team @endif @if (! $match) cm-dim @endif" id="c{{ $c->id }}">
  <div class="cm-head">
    @if ($c->is_team)
      <b>Bureau de Pilotage</b> <span class="badge">Vous</span>
    @else
      <b>{{ $c->first_name }} {{ $c->last_name }}</b> · <a href="mailto:{{ $c->email }}">{{ $c->email }}</a>
    @endif
    <span class="muted">· {{ $c->created_at->format('d/m/Y H:i') }}@if ($c->edited_at) · modifié @endif</span>
    @if ($c->status !== 'approved')<span class="badge">{{ \App\Models\PostComment::STATUSES[$c->status] ?? $c->status }}</span>@endif
  </div>
  @if ($c->parent_id && $c->reply_to_id && $c->reply_to_id !== $c->parent_id && $c->replyTo)
    <p class="cm-to"><a href="#c{{ $c->reply_to_id }}">↳ en réponse à {{ $c->replyTo->is_team ? 'Bureau de Pilotage' : $c->replyTo->first_name.' '.$c->replyTo->last_name }}</a></p>
  @endif
  <p class="cm-body">{!! $c->bodyHtml() !!}</p>
  @if ($c->flag_reason)<p><span class="badge">Signalé : {{ $c->flag_reason }}</span></p>@endif
  @if ($c->revisions->isNotEmpty())
    <details class="cm-hist"><summary class="muted">Historique ({{ $c->revisions->count() }})</summary>
      @foreach ($c->revisions as $rv)<p><b>{{ $rv->action === 'suppression' ? 'Supprimé' : 'Modifié' }}</b> le {{ $rv->created_at->format('d/m/Y H:i') }} — avant : « {{ \Illuminate\Support\Str::limit($rv->old_body, 300) }} »@if ($rv->new_body)<br>après : « {{ \Illuminate\Support\Str::limit($rv->new_body, 300) }} »@endif</p>@endforeach
    </details>
  @endif
  <div class="cm-actions">
    @if ($c->status === 'approved')
      <details class="cm-pop"><summary class="btn sm">Répondre</summary>
        <form method="POST" action="{{ route('admin.comments.reply', $c) }}">@csrf
          <textarea name="body" rows="3" maxlength="2000" required placeholder="Votre réponse, publiée au nom du Bureau de Pilotage. Les liens (https://…) seront cliquables."></textarea>
          <button class="btn sm" type="submit">Publier la réponse</button></form>
      </details>
    @endif
    @if ($c->is_team)
      <details class="cm-pop"><summary class="btn sm ghost">Modifier</summary>
        <form method="POST" action="{{ route('admin.comments.body', $c) }}">@csrf @method('PATCH')
          <textarea name="body" rows="3" maxlength="2000" required>{{ $c->body }}</textarea>
          <button class="btn sm" type="submit">Enregistrer</button></form>
      </details>
    @endif
    @if ($c->status !== 'approved')<form method="POST" action="{{ route('admin.comments.update', $c) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="approved"><button class="btn sm" type="submit">Publier</button></form>@endif
    @if ($c->status !== 'rejected' && ! $c->is_team)<form method="POST" action="{{ route('admin.comments.update', $c) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="rejected"><button class="btn sm ghost" type="submit">Refuser</button></form>@endif
    <form method="POST" action="{{ route('admin.comments.destroy', $c) }}" data-confirm="Supprimer définitivement ce message{{ $c->parent_id ? '' : ' et toutes ses réponses' }} ?">@csrf @method('DELETE')<button class="btn sm danger" type="submit">Supprimer</button></form>
  </div>
</div>
