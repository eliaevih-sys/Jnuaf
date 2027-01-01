@foreach (config('jnuaf.contacts', []) as $c)

{!! $c['label'] !!} : {!! $c['phone'] !!} (WhatsApp : https://wa.me/{!! $c['whatsapp'] ?? preg_replace('/\D+/', '', $c['phone']) !!})

@endforeach

{!! "Nous écrire : ".config('jnuaf.contact_email', 'contact@jnuaf.org') !!}

{!! "Suivez-nous :" !!}

@foreach (config('jnuaf_social.links', []) as $l)

{!! $l['label'] !!} : {!! $l['url'] !!}

@endforeach

