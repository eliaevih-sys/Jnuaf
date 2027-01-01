@extends('proposal.layout')

@section('title', $event->title . ' · JNUAF')

@section('content')
@if (! $event->is_published)
  <div style="background:#FFF4E5;color:#7A4B00;padding:10px 16px;text-align:center;font-weight:600">Aperçu réservé au Bureau de Pilotage : cet événement n’est pas encore publié, son lien n’est pas accessible au public et les inscriptions sont fermées.</div>
@endif
@php
  $meta = [];
  if ($event->starts_at) { $meta[] = ucfirst($event->starts_at->translatedFormat('l j F Y')) . ' à ' . $event->starts_at->format('H:i'); }
  if ($event->location) { $meta[] = 'Lieu : ' . $event->location; }
  if ($event->territory) { $meta[] = 'Territoire : ' . $event->territory->city . ' (' . $event->territory->country . ')'; }

  $descriptionHtml = $event->description ? nl2br(e($event->description)) : '';
  $page = [
    'eyebrow' => $event->typeLabel(),
    'title' => [$event->title, ''],
    'lead' => $event->description ? mb_substr(trim(strip_tags($event->description)), 0, 180) . (mb_strlen(trim(strip_tags($event->description))) > 180 ? '…' : '') : 'Inscription en ligne à cet événement JNUAF.',
    'meta' => $meta,
    'blocks' => [
      [
        'type' => 'html',
        'html' => $descriptionHtml,
      ],
      [
        'type' => 'form-include',
        'eyebrow' => 'Inscription',
        'title' => 'Réservez <em>votre place</em>',
        'note' => $closed ? 'Les inscriptions sont fermées.' : ($remaining !== null ? $remaining . ' place(s) restante(s).' : 'Inscription gratuite, deux minutes suffisent.'),
        'view' => 'events.partials.register-form',
        'data' => ['event' => $event, 'closed' => $closed, 'remaining' => $remaining, 'territories' => $territories],
      ],
    ],
    'cta' => [
      'title' => 'Vous ne pouvez pas venir ?',
      'text' => 'Découvrez les autres rendez-vous de la JNUAF sur l’agenda.',
      'label' => 'Voir l’agenda',
      'href' => route('v2.agenda'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'event'])
<!-- jnuaf-s95 -->
@endsection
