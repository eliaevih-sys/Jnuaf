@extends('layouts.admin')
@section('title', 'Action validée')
@section('content')
<div class="card" style="max-width:560px;margin:40px auto;text-align:center">
  <h1>Code validé</h1>
  <p class="muted">Exécution de l’action{{ $label !== '' ? ' « '.$label.' »' : '' }}…</p>
  <form id="sensitive-replay" method="POST" action="{{ $url }}">
    @csrf
    @if ($method !== 'POST')<input type="hidden" name="_method" value="{{ $method }}">@endif
    @foreach ($fields as [$name, $value])
      @continue($name === '_method')
      <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <noscript><button class="btn" type="submit">Exécuter l’action</button></noscript>
  </form>
</div>
<script>document.getElementById('sensitive-replay').submit();</script>
@endsection
