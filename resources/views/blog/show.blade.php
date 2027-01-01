@extends('proposal.layout')

@section('title', $post->title)

@php
  $ogDesc = $post->excerpt ?: \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $post->content))), 180);
  $ogImg = $post->cover_path ? url('medias/'.$post->cover_path) : asset('images/logo.jpg');
  $shareUrl = route('blog.show', $post->slug);
@endphp

@section('head')
<link rel="canonical" href="{{ $shareUrl }}">
<meta name="description" content="{{ $ogDesc }}">
<meta property="og:type" content="article">
<meta property="og:site_name" content="JNUAF">
<meta property="og:title" content="{{ $post->title }}">
<meta property="og:description" content="{{ $ogDesc }}">
<meta property="og:url" content="{{ $shareUrl }}">
<meta property="og:image" content="{{ $ogImg }}">
<meta property="og:locale" content="fr_FR">
<meta property="article:published_time" content="{{ $post->published_at?->toIso8601String() }}">
<meta name="twitter:card" content="summary_large_image">
@endsection

@section('content')
@php
  $enc = urlencode($shareUrl);
  // Textes de partage préremplis (lot 31) : accroche, résumé court, lien et mots-clés de la JNUAF.
  $teaser = \Illuminate\Support\Str::limit(trim((string) $ogDesc), 160);
  $tags = 'JNUAF NumériqueAuFéminin WomenInTech';
  $waText = "📢 *{$post->title}*\n\n{$teaser}\n\n👉 À lire sur le blog de la JNUAF : {$shareUrl}\n\n{$tags}";
  $liText = "{$post->title}\n\n{$teaser}\n\nÀ lire sur le blog de la Journée du Numérique au Féminin 👉 {$shareUrl}\n\n{$tags}";
  $xText = \Illuminate\Support\Str::limit($post->title, 180).' 👉 à lire sur le blog de la @JNUAF';
  $mailBody = "Bonjour,\n\nCet article de la JNUAF (Journée du Numérique au Féminin) devrait t'intéresser :\n\n« {$post->title} »\n{$teaser}\n\nLire l'article : {$shareUrl}\n\nBonne lecture !";
  $shares = [
    ['Facebook', 'https://www.facebook.com/sharer/sharer.php?u='.$enc, 'M13.5 22v-8h2.7l.4-3.2h-3.1V8.8c0-.9.3-1.6 1.6-1.6h1.7V4.3c-.3 0-1.3-.1-2.5-.1-2.5 0-4.1 1.5-4.1 4.3v2.3H7.4V14h2.8v8z'],
    ['LinkedIn', 'https://www.linkedin.com/feed/?shareActive=true&text='.rawurlencode($liText), 'M4.5 9h3.6v11H4.5zM6.3 3.5a2.1 2.1 0 110 4.2 2.1 2.1 0 010-4.2zM10.2 9h3.4v1.5h.1c.5-.9 1.7-1.8 3.4-1.8 3.7 0 4.4 2.4 4.4 5.5V20h-3.6v-5.1c0-1.2 0-2.8-1.7-2.8s-2 1.3-2 2.7V20h-3.6z'],
    ['WhatsApp', 'https://wa.me/?text='.rawurlencode($waText), 'M12 3a9 9 0 00-7.8 13.5L3 21l4.6-1.2A9 9 0 1012 3zm-2.8 4.8c.2 0 .5 0 .7.5l.7 1.7c.1.2 0 .4-.1.6l-.5.6c.6 1.1 1.5 2 2.7 2.6l.6-.7c.2-.2.4-.2.6-.1l1.6.8c.3.1.4.3.4.5 0 .6-.4 1.6-1.6 1.7-1.4.2-3.9-.6-5.6-2.7-1.2-1.4-1.5-2.8-1.3-3.7.2-1 .9-1.8 1.8-1.8z'],
    ['X', 'https://twitter.com/intent/tweet?url='.$enc.'&text='.rawurlencode($xText).'&hashtags=JNUAF,WomenInTech', 'M17.8 3h3.1l-6.8 7.8L22 21h-6.2l-4.9-6.3L5.3 21H2.2l7.3-8.3L2 3h6.4l4.4 5.8zm-1.1 16.2h1.7L7.4 4.7H5.6z'],
    ['E-mail', 'mailto:?subject='.rawurlencode('À lire : '.$post->title).'&body='.rawurlencode($mailBody), 'M3 5h18v14H3zm2 2v.5l7 4.5 7-4.5V7zm14 2.9-7 4.5-7-4.5V17h14z'],
  ];
  $cc = $errors->comment;

  ob_start();
@endphp
<style>
  .pblock--html .ptext{max-width:none}
  .read-progress{position:sticky;top:0;z-index:5;height:3px;background:transparent}
  .read-progress span{display:block;height:3px;width:0;background:var(--orange)}
  .post-content .ql-align-center{text-align:center}.post-content .ql-align-right{text-align:right}.post-content .ql-align-justify{text-align:justify}
  .post-content{font-size:1rem;line-height:1.85;color:var(--ink)}
  .post-content h2,.post-content h3{font-family:var(--serif);color:var(--forest);font-weight:400}
  .post-content img{max-width:100%;height:auto;border-radius:14px}
  .post-content a{color:var(--orange-ink);text-decoration:underline}
  .article-bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;margin:20px 0}
  .share-icons{display:flex;flex-wrap:wrap;gap:8px}
  .share-icons a,.share-icons button{display:grid;place-items:center;width:36px;height:36px;border:1px solid var(--line);border-radius:50%;background:var(--white);cursor:pointer;color:var(--forest)}
  .share-icons button.ok{background:var(--forest);color:var(--white)}
  .article-tags{display:flex;flex-wrap:wrap;gap:8px;margin-top:26px}
  .article-tags span{padding:5px 11px;border-radius:999px;background:rgba(232,98,42,.1);color:var(--orange-ink);font-size:.74rem;font-weight:700}
  .comments{margin-top:56px;padding-top:34px;border-top:1px solid var(--line)}
  .comment{padding:16px 18px;margin-bottom:12px;border:1px solid var(--line);border-radius:14px;background:var(--white)}
  .comment.reply{margin-left:26px}
  .comment.team{border-color:rgba(21,92,59,.35)}
  .comment-head{margin:0 0 6px;font-size:.82rem;color:var(--muted)}
  .comment-body{margin:0 0 12px;line-height:1.65}
  .comment-actions{display:flex;flex-wrap:wrap;align-items:center;gap:10px;font-size:.78rem}
  .reacts{display:inline-flex;gap:4px}
  .react-form{display:inline}
  .react{border:1px solid var(--line);border-radius:999px;background:var(--white);padding:4px 9px;cursor:pointer}
  .linkish{border:0;background:none;padding:0;color:var(--orange-ink);text-decoration:underline;cursor:pointer;font:inherit}
  .comment-flash{padding:10px 14px;border-radius:10px;background:rgba(21,92,59,.1);color:var(--forest)}
  .comment-form{display:grid;gap:12px;margin-top:24px;padding:22px;border:1px solid var(--line);border-radius:16px;background:var(--white)}
  .comment-form .row{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr))}
  .comment-form .field{display:grid;gap:5px}
  .comment-form input,.comment-form textarea{width:100%;padding:9px 11px;border:1px solid var(--line);border-radius:9px;font:inherit}
  .comment-form .hp{position:absolute;left:-9999px}
  .comment-form .err{color:#b42318;font-size:.74rem}
  .replying{padding:8px 12px;border-radius:9px;background:rgba(232,98,42,.1)}
  .fine{font-size:.76rem;color:var(--muted)}
  .own-timer{font-size:.72rem;color:var(--muted)}
  .pg-wrap{position:relative}
  .pg-track{display:flex;gap:12px;overflow-x:auto;scroll-snap-type:x mandatory}
  .pg-item{flex:0 0 min(78%,420px);scroll-snap-align:start}
  .pg-item img{width:100%;height:260px;object-fit:cover;border-radius:14px}
  .pg-nav,.pg-close,.pg-lb{position:absolute;z-index:2;border:0;border-radius:50%;background:var(--forest);color:var(--white);cursor:pointer;width:38px;height:38px}
  .pg-nav.prev{left:-12px;top:45%}.pg-nav.next{right:-12px;top:45%}
  .pg-lightbox{position:fixed;inset:0;z-index:50;display:grid;place-items:center;background:rgba(0,0,0,.86)}
  .pg-lightbox img{max-width:88vw;max-height:82vh;border-radius:12px}
  .pg-close{top:18px;right:18px}.pg-lb.prev{left:18px;top:50%}.pg-lb.next{right:18px;top:50%}
</style>
@php
  $articleStyle = ob_get_clean();
@endphp

@php ob_start(); @endphp
<div class="read-progress" aria-hidden="true"><span id="readBar"></span></div>
<div class="article-bar">
  <span class="post-meta">Par l’équipe JNUAF · {{ $post->readingMinutes() }} min de lecture</span>
  <div class="share-icons" aria-label="Partager l’article">
    @foreach ($shares as [$label, $url, $path])
      <a href="{{ $url }}" @if (! str_starts_with($url, 'mailto:')) target="_blank" rel="noopener" @endif title="Partager sur {{ $label }}" aria-label="Partager sur {{ $label }}"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="{{ $path }}"/></svg></a>
    @endforeach
    <button type="button" class="share-copy" data-url="{{ $shareUrl }}" title="Copier le lien" aria-label="Copier le lien"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" d="M10 14a5 5 0 007 0l3-3a5 5 0 00-7-7l-1 1M14 10a5 5 0 00-7 0l-3 3a5 5 0 007 7l1-1"/></svg></button>
  </div>
</div>
<div class="post-content" id="articleBody">{!! $post->content !!}</div>
@if ($post->tags)<p class="article-tags">@foreach (array_filter(array_map('trim', explode(',', $post->tags))) as $t)<span>#{{ $t }}</span>@endforeach</p>@endif
@php
  $articleHtml = ob_get_clean();
@endphp

@php ob_start(); @endphp
@php
  $photos = $post->galleryImages();
@endphp
{{-- Une seule photo → simple image ; carrousel seulement à partir de 2 photos. --}}
@if (count($photos) === 1)
  <figure class="post-single-photo"><img src="{{ $photos[0] }}" alt="Photo de l’article" loading="lazy" style="width:100%;height:auto;border-radius:16px"></figure>
@endif
@if (count($photos) >= 2)
  <section class="post-gallery" aria-label="Photos">
    <h2>En images <span>({{ count($photos) }})</span></h2>
    <div class="pg-wrap">
      <button type="button" class="pg-nav prev" aria-label="Photos précédentes">&lsaquo;</button>
      <div class="pg-track" id="pgTrack">
        @foreach ($photos as $i => $src)<a href="{{ $src }}" class="pg-item" data-index="{{ $i }}"><img src="{{ $src }}" alt="Photo {{ $i + 1 }}" loading="lazy"></a>@endforeach
      </div>
      <button type="button" class="pg-nav next" aria-label="Photos suivantes">&rsaquo;</button>
    </div>
  </section>
  <div class="pg-lightbox" id="pgBox" hidden><button type="button" class="pg-close" aria-label="Fermer">&times;</button><button type="button" class="pg-lb prev" aria-label="Précédente">&lsaquo;</button><img alt=""><button type="button" class="pg-lb next" aria-label="Suivante">&rsaquo;</button></div>
@endif

<section id="commentaires" class="comments">
  <h2>Commentaires <span>({{ $comments->count() + $comments->sum(fn ($c) => $c->replies->count()) }})</span></h2>
  @if (session('comment_status'))<p class="comment-flash" role="status">{{ session('comment_status') }}</p>@endif
  @forelse ($comments as $c)
    @include('blog._comment', ['c' => $c])
  @empty
    <p class="muted">Soyez la première personne à commenter cet article.</p>
  @endforelse
  <form class="comment-form" method="POST" action="{{ route('blog.comment', $post->slug) }}#commentaires" data-validate>
    @csrf
    <div class="hp" aria-hidden="true"><label>Site web <input name="website" tabindex="-1" autocomplete="off"></label></div>
    <input type="hidden" name="parent_id" id="cm-parent" value="{{ old('parent_id') }}">
    <p class="replying" id="cm-replying" hidden>Réponse à <b></b> · <button type="button" class="linkish" id="cm-cancel">annuler</button></p>
    <div class="row">
      <div @class(['field', 'invalid' => $cc->has('first_name')])><label for="cm-fn">Prénom *</label><input id="cm-fn" name="first_name" value="{{ old('first_name') }}" required autocomplete="given-name"><span class="err">{{ $cc->first('first_name') }}</span></div>
      <div @class(['field', 'invalid' => $cc->has('last_name')])><label for="cm-ln">Nom *</label><input id="cm-ln" name="last_name" value="{{ old('last_name') }}" required autocomplete="family-name"><span class="err">{{ $cc->first('last_name') }}</span></div>
    </div>
    <div @class(['field', 'invalid' => $cc->has('email')])><label for="cm-em">E-mail * <small>(jamais publié)</small></label><input id="cm-em" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"><span class="err">{{ $cc->first('email') }}</span></div>
    <div @class(['field', 'invalid' => $cc->has('body')])><label for="cm-body">Votre commentaire *</label><textarea id="cm-body" name="body" rows="4" maxlength="2000" required>{{ old('body') }}</textarea><span class="err">{{ $cc->first('body') }}</span></div>
    <p class="fine">Votre e-mail ne sera jamais publié. Merci de rester courtois.</p>
    <button class="btn btn-orange" type="submit">Publier mon commentaire</button>
  </form>
</section>
@php
  $galleryAndCommentsHtml = ob_get_clean();
@endphp

@php
  $page = [
    'eyebrow' => ($post->category ? $post->category.' · ' : 'Actualités · ').$post->published_at?->translatedFormat('j F Y'),
    'title' => [$post->title, ''],
    'lead' => $post->excerpt ?: \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $post->content))), 180),
    'meta' => [$post->readingMinutes().' min de lecture', 'Par l’équipe JNUAF', $post->published_at?->translatedFormat('j F Y')],
    'blocks' => [
      [
        'type' => 'split',
        'eyebrow' => 'À la une',
        'title' => 'Un article <em>à partager</em>',
        'text' => [
          $post->excerpt ?: \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $post->content))), 180),
          'Retrouvez ci-dessous l’article complet, ses photos et les commentaires de la communauté.',
        ],
        'image' => $post->coverUrl() ?: 'images/logo.jpg',
        'alt' => 'Illustration de l’article '.$post->title,
      ],
      [
        'type' => 'html',
        'eyebrow' => 'La lecture',
        'title' => 'Au cœur <em>de l’article</em>',
        'html' => $articleStyle.$articleHtml,
      ],
      [
        'type' => 'html',
        'eyebrow' => 'Échanges',
        'title' => 'En images et <em>en discussion</em>',
        'html' => $galleryAndCommentsHtml,
      ],
      [
        'type' => 'quote',
        'text' => $post->excerpt ?: $teaser,
        'author' => 'L’équipe JNUAF',
      ],
    ],
    'cta' => [
      'title' => 'Explorer tous les articles',
      'text' => 'Retours d’activité, coulisses des éditions et actualités de la JNUAF.',
      'label' => 'Toutes les actualités',
      'href' => route('blog.index'),
    ],
  ];
  if ($related->isNotEmpty()) {
    $page['blocks'][] = [
      'type' => 'cards',
      'eyebrow' => 'La suite',
      'title' => 'À lire <em>aussi</em>',
      'items' => $related->map(fn ($p) => [
        'icon' => '📰',
        'title' => $p->title,
        'text' => $p->readingMinutes().' min de lecture',
        'href' => route('blog.show', $p->slug),
      ])->all(),
    ];
  }
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'blog-show'])

<script>
(function () {
  var bar = document.getElementById('readBar'), body = document.getElementById('articleBody');
  function upd() {
    if (!bar || !body) return;
    var r = body.getBoundingClientRect(), total = r.height - window.innerHeight * 0.6;
    var done = Math.min(1, Math.max(0, (-r.top + window.innerHeight * 0.2) / Math.max(total, 1)));
    bar.style.width = (done * 100).toFixed(1) + '%';
  }
  window.addEventListener('scroll', upd, { passive: true }); upd();
  // Répondre : le formulaire du bas devient une réponse au commentaire choisi.
  document.querySelectorAll('[data-reply]').forEach(function (b) {
    b.addEventListener('click', function () {
      var id = b.dataset.reply, box = document.getElementById('cm-replying');
      document.getElementById('cm-parent').value = id;
      box.querySelector('b').textContent = document.querySelector('#c' + id + ' .comment-head b').textContent;
      box.hidden = false; document.getElementById('cm-replying').scrollIntoView({ behavior: 'smooth', block: 'center' }); document.getElementById('cm-body').focus({ preventScroll: true });
    });
  });
  // Compte à rebours de modification : à zéro, les boutons Modifier / Supprimer disparaissent.
  document.querySelectorAll('.own-timer').forEach(function (t) {
    var left = parseInt(t.dataset.left, 10) || 0, b = t.querySelector('b');
    var tick = setInterval(function () {
      left -= 1;
      if (left <= 0) { clearInterval(tick); var a = t.closest('.comment-actions'); a.querySelectorAll('.own, form[data-confirm], .own-timer').forEach(function (n) { n.remove(); }); return; }
      b.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
    }, 1000);
  });
  var cancel = document.getElementById('cm-cancel');
  if (cancel) cancel.addEventListener('click', function () { document.getElementById('cm-parent').value = ''; document.getElementById('cm-replying').hidden = true; });
  // Réactions sans recharger la page.
  document.querySelectorAll('.react-form').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      fetch(f.action, { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: new FormData(f), credentials: 'same-origin' })
        .then(function (r) { return r.json(); }).then(function (j) {
          f.closest('.reacts').querySelectorAll('.react').forEach(function (btn) { btn.querySelector('span').textContent = j.counts[btn.dataset.kind] || ''; });
        }).catch(function () { f.submit(); });
    });
  });
  // Carrousel et agrandissement des photos.
  var track = document.getElementById('pgTrack');
  if (track) {
    document.querySelectorAll('.pg-nav').forEach(function (b) { b.addEventListener('click', function () { track.scrollBy({ left: (b.classList.contains('next') ? 1 : -1) * track.clientWidth * 0.8, behavior: 'smooth' }); }); });
    var box = document.getElementById('pgBox'), img = box.querySelector('img'), items = Array.prototype.slice.call(track.querySelectorAll('.pg-item')), cur = 0;
    function show(i) { cur = (i + items.length) % items.length; img.src = items[cur].href; box.hidden = false; }
    items.forEach(function (a, i) { a.addEventListener('click', function (e) { e.preventDefault(); show(i); }); });
    box.querySelector('.pg-close').addEventListener('click', function () { box.hidden = true; });
    box.querySelector('.pg-lb.prev').addEventListener('click', function () { show(cur - 1); });
    box.querySelector('.pg-lb.next').addEventListener('click', function () { show(cur + 1); });
    document.addEventListener('keydown', function (e) { if (box.hidden) return; if (e.key === 'Escape') box.hidden = true; if (e.key === 'ArrowLeft') show(cur - 1); if (e.key === 'ArrowRight') show(cur + 1); });
    box.addEventListener('click', function (e) { if (e.target === box) box.hidden = true; });
  }
  document.querySelectorAll('.share-copy').forEach(function (b) {
    b.addEventListener('click', function () {
      navigator.clipboard && navigator.clipboard.writeText(b.dataset.url).then(function () { b.classList.add('ok'); b.title = 'Lien copié'; setTimeout(function () { b.classList.remove('ok'); }, 1800); });
    });
  });
})();
</script>
@endsection
