<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AdminMessage extends Mailable
{
    public function __construct(public string $subjectLine, public string $body, public ?string $name = null) {}

    public function envelope(): Envelope
    {
        // Message écrit par une personne de l'équipe : signé « Team JNUAF », réponses vers contact@ (jamais la boîte centrale).
        return new Envelope(
            from: new \Illuminate\Mail\Mailables\Address((string) config('mail.from.address'), (string) config('jnuaf.newsletter_sender_name', 'Team JNUAF')),
            replyTo: [new \Illuminate\Mail\Mailables\Address((string) config('jnuaf.contact_email', 'contact@jnuaf.org'), (string) config('jnuaf.newsletter_sender_name', 'Team JNUAF'))],
            subject: $this->subjectLine,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.custom-message');
    }
}