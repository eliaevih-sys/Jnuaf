{!! $letter->salutation() !!},

{!! $letter->mail_body !!}

Pièce(s) jointe(s) : notre courrier officiel (PDF) @foreach ((array) ($letter->files ?? []) as $name), {!! $name !!} @endforeach.

Bien cordialement,

{!! $sign['author'] !!}
{!! $sign['role'] !!}
Journée du Numérique au Féminin (#JNUAF.ORG)
{!! $sign['phone'] !!} · {!! $sign['email'] !!} · jnuaf.org
