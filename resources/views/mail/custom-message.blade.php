<x-mail-layout :reply-address="config('jnuaf.contact_email', 'contact@jnuaf.org')">
  @if ($name && $name !== 'test')<p style="margin-top:0">Bonjour {{ $name }},</p>@endif
  @foreach (preg_split('/\n\s*\n/', trim($body)) as $para)
  <p>{!! nl2br(e($para)) !!}</p>
  @endforeach
  <p style="margin-bottom:0">Le Bureau de Pilotage de la JNUAF</p>
</x-mail-layout>
