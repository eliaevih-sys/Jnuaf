
{!! $body !!}



@if (! empty($attachmentNames))

Documents joints : {{ implode(', ', $attachmentNames) }}



@endif

Cordialement,

L’équipe de la JNUAF

-- 

Journée du Numérique au Féminin · {{ config('jnuaf.team_email') }}

@include('mail.partials.footer-text')
