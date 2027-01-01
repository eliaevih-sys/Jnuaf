{{-- Un commentaire (ou une réponse) : réactions, répondre à n'importe quel message du fil, modifier/supprimer pendant 2 minutes par son auteur. --}}
@php($mine = $c->editableBy(request()))
@php($counts = $c->reactions->countBy('kind'))
<div class="comment @if ($c->parent_id) reply @endif @if ($c->is_team) team @endif" id="c{{ $c->id }}">
  <p class="comment-head"><b>{{ $c->publicName() }}</b> · {{ $c->created_at->translatedFormat('j F Y à H:i') }}@if ($c->edited_at) · <i>modifié</i>@endif</p>
  @if ($c->parent_id && $c->reply_to_id && $c->reply_to_id !== $c->parent_id && $c->replyTo)
    <p class="comment-to"><a href="#c{{ $c->reply_to_id }}">↳ en réponse à {{ $c->replyTo->publicName() }}</a></p>
  @endif
  <p class="comment-body">{!! $c->bodyHtml() !!}</p>
  <div class="comment-actions">
    <span class="reacts">
      @foreach (\App\Models\PostComment::REACTIONS as $k => $emoji)
        <form method="POST" action="{{ route('blog.comment.react', [$post->slug, $c->id]) }}" class="react-form">@csrf<input type="hidden" name="kind" value="{{ $k }}"><button type="submit" class="react" data-kind="{{ $k }}" aria-label="Réagir {{ $k }}">{{ $emoji }} <span>{{ $counts[$k] ?? '' }}</span></button></form>
      @endforeach
    </span>
    <button type="button" class="linkish" data-reply="{{ $c->id }}">Répondre</button>
    @if ($mine)
      <details class="own"><summary class="linkish">Modifier</summary>
        <form method="POST" action="{{ route('blog.comment.update', [$post->slug, $c->id]) }}" class="comment-edit">@csrf @method('PUT')
          <textarea name="body" rows="3" maxlength="2000" required>{{ $c->body }}</textarea><button class="btn btn-ghost" type="submit">Enregistrer</button></form>
      </details>
      <form method="POST" action="{{ route('blog.comment.destroy', [$post->slug, $c->id]) }}" data-confirm="Supprimer votre commentaire ?" style="display:inline">@csrf @method('DELETE')<button type="submit" class="linkish">Supprimer</button></form>
      <span class="fine own-timer" data-left="{{ $c->editSecondsLeft() }}">(encore <b>{{ intdiv($c->editSecondsLeft(), 60) }}:{{ str_pad((string) ($c->editSecondsLeft() % 60), 2, '0', STR_PAD_LEFT) }}</b> pour modifier)</span>
    @endif
  </div>
  @if (! $c->parent_id)
    @foreach ($c->replies as $r)
      @include('blog._comment', ['c' => $r])
    @endforeach
  @endif
</div>
