@extends('layouts.admin')
@section('title', 'Commentaires')
@section('content')
@include('admin.partials.tabs', ['tabs' => [['admin.posts.index', 'admin.posts.*', 'Articles'], ['admin.comments.index', 'admin.comments.*', 'Commentaires']]])
<style>
  .cm-thread{padding:14px 16px;margin-bottom:14px}
  .cm-post{margin:0 0 10px;font-size:.85rem}
  .cm-item{padding:10px 0}
  .cm-item + .cm-item{border-top:1px dashed var(--line,#dce6dd)}
  .cm-reply{margin-left:26px;padding-left:14px;border-left:3px solid #E3F1E5}
  .cm-team{border-left-color:#F26B1D}
  .cm-dim{opacity:.6}
  .cm-head{font-size:.9rem}
  .cm-to{margin:2px 0 0;font-size:.8rem}.cm-to a{color:inherit}
  .cm-body{margin:6px 0;white-space:normal;overflow-wrap:anywhere}
  .cm-body a{text-decoration:underline}
  .cm-hist p{margin:6px 0;font-size:.85rem}
  .cm-actions{display:flex;flex-wrap:wrap;gap:6px;align-items:flex-start}
  .cm-actions form{display:inline}
  .cm-pop form{display:grid;gap:6px;margin-top:6px;min-width:min(420px,80vw)}
  .cm-item:target{background:rgba(242,107,29,.08);border-radius:8px}
</style>
<div class="top"><div><h1>Commentaires des articles</h1><p class="muted" style="margin:0">Présentés par fil de discussion : chaque réponse est rangée sous le commentaire auquel elle répond. Les commentaires sains sont publiés automatiquement ; ceux signalés attendent votre décision. L’e-mail n’est visible qu’ici.</p></div></div>
@if (session('status'))<div class="card"><p>{{ session('status') }}</p></div>@endif
<p>
  @foreach (['pending' => 'En attente', 'approved' => 'Publiés', 'rejected' => 'Refusés', 'deleted' => 'Supprimés par l’auteur', 'all' => 'Tous'] as $k => $l)
    <a class="btn sm {{ $status === $k ? '' : 'ghost' }}" href="{{ route('admin.comments.index', ['status' => $k]) }}">{{ $l }}@if ($k !== 'all') ({{ $counts[$k] ?? 0 }})@endif</a>
  @endforeach
</p>
@forelse ($threads as $root)
  <div class="card cm-thread">
    <p class="cm-post muted">Article : @if ($root->post)<a href="{{ route('blog.show', $root->post->slug) }}#c{{ $root->id }}" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::limit($root->post->title, 80) }}</a>@else — @endif · {{ 1 + $root->allReplies->count() }} message(s)</p>
    @include('admin.comments._item', ['c' => $root])
    @foreach ($root->allReplies as $c)
      @include('admin.comments._item', ['c' => $c])
    @endforeach
  </div>
@empty
  <div class="card"><p class="muted">Aucun commentaire ici.</p></div>
@endforelse
{{ $pages->links() }}
@endsection
