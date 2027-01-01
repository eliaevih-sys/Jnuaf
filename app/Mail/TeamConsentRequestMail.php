<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Demande d'accord pour apparaître sur la page Équipe (photo, nom, pôle). */
class TeamConsentRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $first, public string $url, public int $days)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(from: new Address('no-reply@jnuaf.org', config('jnuaf.sender_name', 'PHENIXIA de la JNUAF')), subject: 'JNUAF : souhaitez-vous apparaître sur la page Équipe ?');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.team-consent-request', text: 'mail.team-consent-request-text');
    }
}
