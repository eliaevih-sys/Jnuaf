@extends('layouts.admin')
@section('title', 'Courriers partenariats')
@section('content')
<div class="top"><div><h1>Courriers partenariats</h1><p class="muted" style="margin:0">Invitations et demandes (partenariat, financement, sponsoring…) avec lettre PDF générée @if ($country) · {{ $country }}@endif. @if ($isLead)Vous pouvez valider et envoyer. @else Vous rédigez, le responsable de votre pôle valide et envoie.@endif</p></div>
  <a class="btn" href="{{ route('admin.letters.create') }}">Nouveau courrier</a></div>
@if (session('status'))<div class="card"><p>{{ session('status') }}</p></div>@endif
@if ($pending)<div class="card"><p><b>{{ $pending }}</b> courrier(s) attendent votre validation. <a href="{{ route('admin.letters.index', ['status' => 'pending']) }}">Les voir</a></p></div>@endif
{{-- Lot 40 : onglets par statut avec compteurs. --}}
@php($letterCounts = \App\Models\Letter::query()->when($country, fn ($q) => $q->where('country', $country))->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'))
<nav class="adm-tabs" aria-label="Statuts">@foreach (['' => 'Tous'] + \App\Models\Letter::STATUSES as $k => $l)<a href="{{ route('admin.letters.index', $k ? ['status' => $k] : []) }}" @if (request('status', '') === $k) aria-current="page" @endif>{{ $l }} <span class="tab-n">{{ $k ? ($letterCounts[$k] ?? 0) : $letterCounts->sum() }}</span></a>@endforeach</nav>
<style>.tab-n{display:inline-block;margin-left:6px;padding:1px 7px;border-radius:999px;background:var(--green-soft,#E6F3E8);color:var(--green-deep,#14592A);font-size:.75rem}.adm-tabs a[aria-current="page"] .tab-n{background:rgba(255,255,255,.25);color:#fff}</style>
<div class="card tbl"><table class="stack">
  <thead><tr><th>Destinataire</th><th>Courrier</th><th>Auteur</th><th>Statut</th></tr></thead>
  <tbody>
  @forelse ($letters as $l)
    <tr>
      <td class="lead"><a href="{{ route('admin.letters.show', $l) }}"><b>{{ $l->recipient_org ?: $l->recipient_name }}</b></a><br><span class="muted">{{ $l->recipient_name }} · {{ $l->recipient_email }}</span></td>
      <td data-label="Courrier">{{ $l->subject }}<br><span class="muted">{{ \App\Models\Letter::KINDS[$l->kind] }}@if ($l->request_type) · {{ \App\Models\Letter::REQUEST_TYPES[$l->request_type] }}@endif · {{ $l->country }}</span></td>
      <td data-label="Auteur">{{ $l->author->name ?? '—' }}<br><span class="muted">{{ $l->created_at->format('d/m/Y') }}</span></td>
      <td data-label="Statut"><span class="badge">{{ \App\Models\Letter::STATUSES[$l->status] }}</span>@if ($l->sent_at)<br><span class="muted">{{ $l->sent_at->format('d/m/Y H:i') }}</span>@endif</td>
    </tr>
  @empty
    <tr><td colspan="4" class="muted">Aucun courrier pour le moment.</td></tr>
  @endforelse
  </tbody>
</table></div>
{{ $letters->links() }}
@endsection
