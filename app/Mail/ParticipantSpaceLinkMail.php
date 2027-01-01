<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** « Mon espace » pour une personne inscrite : lien personnel vers son espace participant (remplace les liens précédents). */
class ParticipantSpaceLinkMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Registration $registration, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'JNUAF · Le lien vers votre espace participant');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.participant-space-link');
    }
}
