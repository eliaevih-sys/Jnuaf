@props([
    'webUrl' => null,
    'replyAddress' => null,
])

@php
    $logoName = null;
    $logoWidth = 220;

    if (is_file(public_path('images/mail-logo.png'))) {
        $logoName = 'mail-logo.png';
    } elseif (is_file(public_path('images/logo.jpg'))) {
        $logoName = 'logo.jpg';
        $logoWidth = 110;
    }

    $contactEmail = config('jnuaf.contact_email')
        ?: config('partner_portal.contact_email');

    $hasReplyAddress = trim((string) $replyAddress) !== '';
@endphp

<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta
        name="viewport"
        content="width=device-width,initial-scale=1"
    >
    <meta name="color-scheme" content="light">
</head>

<body style="margin:0;background:#F7FAF6;font-family:Arial,Helvetica,sans-serif;color:#13281A">
    {{-- Lot 34 : texte d'aperçu affiché par Gmail / Outlook sous l'objet (début du message, sans « Bonjour »). --}}
    @php($preview = \Illuminate\Support\Str::limit(trim((string) preg_replace(['/^\s*Bonjour[^,.!]*[,.!]\s*/u', '/\s+/u'], ['', ' '], html_entity_decode(strip_tags(preg_replace('#<(style|script)[^>]*>.*?</\1>#si', '', (string) $slot)), ENT_QUOTES | ENT_HTML5, 'UTF-8'))), 110))
    <div data-preheader style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:#F7FAF6;opacity:0">{{ $preview }}&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;</div>
    <table
        role="presentation"
        width="100%"
        cellpadding="0"
        cellspacing="0"
        style="background:#F7FAF6;padding:24px 12px"
    >
        <tr>
            <td align="center">

                @if ($webUrl)
                    <table
                        role="presentation"
                        width="100%"
                        cellpadding="0"
                        cellspacing="0"
                        style="max-width:560px"
                    >
                        <tr>
                            <td style="padding:0 4px 12px;font-size:12px;color:#55685B;text-align:center">
                                Cet email ne s’affiche pas correctement ?

                                <a
                                    href="{{ $webUrl }}"
                                    style="color:#14592A"
                                >
                                    Lire dans votre navigateur
                                </a>
                            </td>
                        </tr>
                    </table>
                @endif

                <table
                    role="presentation"
                    width="100%"
                    cellpadding="0"
                    cellspacing="0"
                    style="max-width:560px;background:#FFFFFF;border-radius:14px;overflow:hidden;border:1px solid #DCE6DD"
                >
                    <tr>
                        <td
                            align="center"
                            style="background:#FFFFFF;padding:22px 28px;text-align:center"
                        >
                            @if ($logoName)
                                <img
                                    src="{{ asset('images/'.$logoName) }}"
                                    alt="JNUAF — Journée du Numérique au Féminin"
                                    width="{{ $logoWidth }}"
                                    style="display:block;margin:0 auto;border:0;height:auto;max-width:{{ $logoWidth }}px"
                                >
                            @else
                                <div style="font-size:24px;font-weight:bold;letter-spacing:1px;color:#14592A;text-align:center">
                                    <span style="color:#F26B1D">JN</span>UAF
                                </div>

                                <div style="font-size:12px;color:#55685B;text-align:center">
                                    Journée du Numérique au Féminin
                                </div>
                            @endif
                        </td>
                    </tr>

                    <tr>
                        <td style="height:5px;background:#F26B1D"></td>
                    </tr>

                    <tr>
                        <td style="padding:28px;font-size:15px;line-height:1.6">
                            {{ $slot }}
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:18px 28px;border-top:1px solid #DCE6DD;font-size:12px;line-height:1.6;color:#55685B">

                            <p style="margin:0 0 12px">
                                À la JNUAF, nous respectons le temps
                                de chacune et de chacun.
                                Sauf échéance expressément indiquée,
                                aucune action immédiate n’est attendue
                                en dehors de vos horaires habituels.
                            </p>

                            @if ($hasReplyAddress)
                                <p style="margin:0 0 12px">
                                    Pour contacter l’équipe JNUAF,
                                    vous pouvez répondre à ce message.
                                    Votre réponse sera adressée à :

                                    <a
                                        href="mailto:{{ $replyAddress }}"
                                        style="color:#14592A;overflow-wrap:anywhere"
                                    >
                                        {{ $replyAddress }}
                                    </a>
                                </p>
                            @else
                                <p style="margin:0 0 12px">
                                    Ce message est envoyé automatiquement
                                    depuis une adresse qui ne reçoit
                                    pas de réponses.

                                    @if ($contactEmail)
                                        Pour nous écrire :

                                        <a
                                            href="mailto:{{ $contactEmail }}"
                                            style="color:#14592A;overflow-wrap:anywhere"
                                        >
                                            {{ $contactEmail }}
                                        </a>.
                                    @endif
                                </p>
                            @endif

                            @if (isset($footer) && trim((string) $footer) !== '')
                                <div style="margin:0 0 12px">
                                    {{ $footer }}
                                </div>
                            @endif

                            <p style="margin:0">
                                {{-- Numéros cliquables : ouvrent directement la conversation WhatsApp de la zone. --}}
                                @foreach (config('jnuaf.contacts', []) as $contact)
                                    {{ $contact['label'] }} :
                                    <a href="https://wa.me/{{ $contact['whatsapp'] ?? preg_replace('/\D+/', '', $contact['phone']) }}" style="color:#14592A;text-decoration:none;font-weight:bold;white-space:nowrap" title="Écrire sur WhatsApp">{{ $contact['phone'] }}</a>@if (! $loop->last) &nbsp;·&nbsp; @endif
                                @endforeach
                            </p>

                            @php($mailIcons = ['facebook' => 'facebook', 'instagram' => 'instagram', 'linkedin' => 'linkedin', 'communaut' => 'community', 'whatsapp' => 'whatsapp'])
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:14px 0 0">
                                <tr>
                                    <td style="font-size:12px;color:#14592A;font-weight:bold;padding:0 10px 0 0;vertical-align:middle">Suivez-nous</td>
                                    @foreach (config('jnuaf_social.links', []) as $social)
                                        @php($key = collect($mailIcons)->first(fn ($file, $needle) => str_contains(mb_strtolower($social['label']), $needle)))
                                        <td style="padding:0 6px 0 0;vertical-align:middle">
                                            <a href="{{ $social['url'] }}" title="{{ $social['label'] }}" style="text-decoration:none">
                                                @if ($key)
                                                    <img src="{{ asset('images/mail/'.$key.'.png') }}" width="28" height="28" alt="{{ $social['label'] }}" style="display:block;border:0;width:28px;height:28px">
                                                @else
                                                    {{ $social['label'] }}
                                                @endif
                                            </a>
                                        </td>
                                    @endforeach
                                </tr>
                            </table>


                        </td>
                    </tr>
                </table>

            </td>
        </tr>
    </table>
</body>
</html>