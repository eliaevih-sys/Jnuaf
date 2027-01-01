@extends('proposal.layout')

@section('title', 'Intervenant(e)s · JNUAF')

@section('content')
@php
  $speakers = $speakers ?? collect();
  $short = fn ($bio) => mb_strlen(trim((string) $bio)) > 140
    ? mb_substr(trim((string) $bio), 0, 139) . '…'
    : trim((string) $bio);
  $role = fn ($s) => trim(($s->session ?: 'Intervenant(e)') . ($s->territory ? ' · ' . $s->territory->city : ''));

  $portraits = '';
  ob_start();
@endphp
@if ($speakers->isNotEmpty())
  <div class="pcards">
    @foreach ($speakers as $s)
      <article class="pcard">
        <span class="pcard__icon" aria-hidden="true">
          @if ($s->photoUrl())<img src="{{ $s->photoUrl() }}" alt="Portrait de {{ $s->name }}" width="56" height="56" loading="lazy" style="width:56px;height:56px;border-radius:50%;object-fit:cover;display:block">@else{{ $s->initials() }}@endif
        </span>
        <h3>
          @if ($s->linkedin)<a href="{{ $s->linkedin }}" target="_blank" rel="noopener noreferrer">{{ $s->name }}</a>@else{{ $s->name }}@endif
        </h3>
        <p><b>{{ $role($s) }}</b>@if ($s->bio)<br>{{ $short($s->bio) }}@endif</p>
        @if ($s->hasLongBio())<button type="button" class="spk-more" data-dialog="spk-{{ $s->id }}" aria-haspopup="dialog">Lire la bio <span aria-hidden="true">→</span></button>@endif
        @if ($s->linkedin)<a class="pcard__link" href="{{ $s->linkedin }}" target="_blank" rel="noopener noreferrer" aria-label="Profil LinkedIn de {{ $s->name }}">in</a>@endif
      </article>
    @endforeach
  </div>
@else
  <div class="pcards">
    @foreach ([['Intervenant(e) à annoncer', 'Panel d’ouverture'], ['Intervenant(e) à annoncer', 'Atelier data'], ['Mentor à annoncer', 'Mentorat carrière'], ['Mentor à annoncer', 'Entrepreneuriat']] as [$who, $session])
      <article class="pcard"><span class="pcard__icon" aria-hidden="true">?</span><h3>{{ $who }}</h3><p>{{ $session }}</p></article>
    @endforeach
  </div>
@endif
<p><a class="spk spk-cta" href="{{ route('v2.register') }}" data-profile="intervenante"><b>Votre profil ici ?</b> <span>Proposer une intervention →</span></a></p>
@php
  $portraitsHtml = ob_get_clean();

  $dialogs = '';
  ob_start();
@endphp
@foreach ($speakers->filter(fn ($s) => $s->hasLongBio()) as $s)
  <dialog class="spk-dialog" id="spk-{{ $s->id }}" aria-labelledby="spk-{{ $s->id }}-name">
    <div class="spk-dialog-inner">
      <div @class(['spk-dialog-photo', 'o' => $loop->even])>
        @if ($s->photoUrl())<img src="{{ $s->photoUrl() }}" alt="Portrait de {{ $s->name }}" loading="lazy" width="600" height="600">@else<span aria-hidden="true">{{ $s->initials() }}</span>@endif
      </div>
      <div class="spk-dialog-body">
        <p class="eyebrow">{{ $role($s) }}</p>
        <h3 id="spk-{{ $s->id }}-name">{{ $s->name }}</h3>
        @if ($s->territory)<p class="spk-dialog-place">{{ $s->territory->city }} · {{ $s->territory->country }}</p>@endif
        <div class="spk-dialog-bio">{!! nl2br(e($s->bio)) !!}</div>
      </div>
      <button type="button" class="spk-close" data-close aria-label="Fermer la biographie de {{ $s->name }}">✕</button>
    </div>
  </dialog>
@endforeach
@php
  $dialogsHtml = ob_get_clean();

  $page = [
    'eyebrow' => 'Intervenant(e)s & mentors',
    'title' => ['Celles qui prennent', 'la parole'],
    'lead' => 'Les profils sont dévoilés au fil des confirmations. Vous êtes expert(e) du numérique ? Proposez une intervention ou un mentorat.',
    'meta' => ['Conférences', 'Ateliers', 'Mentorat'],
    'blocks' => [
      [
        'type' => 'cards',
        'eyebrow' => 'Les intervenant(e)s',
        'title' => 'Des parcours qui <em>inspirent</em>',
        'items' => $speakers->isNotEmpty()
          ? $speakers->map(fn ($s) => [
            'icon' => $s->initials(),
            'title' => $s->name,
            'text' => $role($s) . ($s->bio ? ' · ' . $short($s->bio) : ''),
          ])->all()
          : [
            ['icon' => '💬', 'title' => 'Panel d’ouverture', 'text' => 'Intervenant(e) à annoncer'],
            ['icon' => '📊', 'title' => 'Atelier data', 'text' => 'Intervenant(e) à annoncer'],
            ['icon' => '🧭', 'title' => 'Mentorat carrière', 'text' => 'Mentor à annoncer'],
            ['icon' => '🚀', 'title' => 'Entrepreneuriat', 'text' => 'Mentor à annoncer'],
          ],
      ],
      [
        'type' => 'html',
        'eyebrow' => 'Portraits',
        'title' => 'Rencontrez <em>les intervenant(e)s</em>',
        'html' => $portraitsHtml,
      ],
      [
        'type' => 'html',
        'eyebrow' => 'Biographies',
        'title' => 'Lire la bio <em>complète</em>',
        'html' => $dialogsHtml !== '' ? $dialogsHtml : '<p>Les biographies complètes seront publiées au fil des confirmations.</p>',
      ],
    ],
    'cta' => [
      'title' => 'Vous avez une histoire à partager ?',
      'text' => 'Intervenante, mentore ou membre du comité : rejoignez la communauté JNUAF.',
      'label' => 'Proposer mon profil',
      'href' => route('v2.register'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'speakers'])
@endsection
