@extends('proposal.layout')

@section('title', config('jnuaf.assistant_name', 'PHENIXIA').' · Assistant JNUAF')

@section('robots', 'noindex,nofollow')

@section('content')
<main class="page">
  <section class="pblock" aria-label="Conversation avec l’assistant JNUAF">
    <div class="wrap">
      <div id="jc-chat-page" aria-label="Conversation avec {{ config('jnuaf.assistant_name', 'PHENIXIA') }}, l'assistant JNUAF" style="min-height:60vh"></div>
    </div>
  </section>
</main>
@endsection
