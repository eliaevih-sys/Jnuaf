@extends('layouts.admin')
@section('title', 'Confirmation')

@section('content')
{{-- Lot 38 : présentée comme une fenêtre au centre de l'écran (fond grisé), comme la fenêtre ouverte sur les autres pages. --}}
@php($back = url()->previous() !== url()->current() ? url()->previous() : route('admin.dashboard'))
<div class="sxp-overlay" role="dialog" aria-modal="true" aria-labelledby="sxp-title">
  <div class="sxp-box">
    <div class="sxp-ico" aria-hidden="true">🔐</div>
    <p class="sxp-kicker">Confirmation de sécurité</p>
    <h1 id="sxp-title">Saisissez votre code</h1>
    <p class="sxp-label">{{ $challenge['label'] }}@if ($challenge['level'] >= 2) · <b>action critique</b>@endif</p>
    @if (! $hasTotp)
      <p>Pour confirmer cette action, activez d'abord votre application d'authentification.</p>
      <div class="sxp-actions"><a class="btn ghost" href="{{ $back }}">Annuler</a><a class="btn" href="{{ route('admin.profile') }}">Ouvrir mon profil</a></div>
    @else
      <form method="POST" action="{{ route('admin.sensitive.verify') }}">
        @csrf
        <input class="sxp-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="8" placeholder="123456" aria-label="Code à 6 chiffres" required autofocus>
        @error('code')<p class="sxp-err" role="alert">{{ $message }}</p>@enderror
        @if ($challenge['level'] >= 2 && ! $isSuper)<p class="sxp-note">Cette action nécessite ensuite la validation du Bureau de Pilotage.</p>@endif
        <div class="sxp-actions">
          <a class="btn ghost" href="{{ $back }}">Annuler</a>
          <button class="btn" type="submit">Valider</button>
        </div>
      </form>
    @endif
  </div>
</div>
<style>
.sxp-overlay{position:fixed;inset:0;z-index:1000;display:grid;place-items:center;padding:16px;background:rgba(20,40,26,.45);backdrop-filter:blur(5px);animation:sxp-fade .2s ease both}
.sxp-box{width:min(420px,100%);background:#fff;border:1px solid var(--line);border-radius:22px;padding:26px 24px 22px;text-align:center;box-shadow:0 30px 70px -30px rgba(0,0,0,.6);animation:sxp-pop .3s cubic-bezier(.2,.8,.2,1) both}
.sxp-ico{width:56px;height:56px;margin:0 auto 8px;border-radius:16px;display:grid;place-items:center;font-size:1.6rem;background:linear-gradient(140deg,var(--green-soft),#fff)}
.sxp-kicker{display:inline-block;margin:0 0 6px;padding:4px 10px;border-radius:999px;background:var(--green-soft);color:var(--green-deep);font-weight:800;font-size:.72rem;letter-spacing:.06em;text-transform:uppercase}
.sxp-box h1{font-size:1.35rem!important;margin:0 0 4px}
.sxp-label{margin:0 0 16px;color:var(--muted);font-size:.9rem}
.sxp-code{width:100%;text-align:center;font:700 1.7rem ui-monospace,Menlo,monospace!important;letter-spacing:.4em;padding:12px!important;border-radius:14px!important}
.sxp-err{margin:8px 0 0;color:#B42318;font-weight:700;font-size:.88rem}
.sxp-note{margin:10px 0 0;color:var(--muted);font-size:.85rem}
.sxp-actions{display:flex;gap:10px;justify-content:center;margin-top:18px}
.sxp-actions .btn{min-width:120px;justify-content:center}
@keyframes sxp-fade{from{opacity:0}to{opacity:1}}
@keyframes sxp-pop{from{opacity:0;transform:translateY(10px) scale(.97)}to{opacity:1;transform:none}}
</style>
@endsection
