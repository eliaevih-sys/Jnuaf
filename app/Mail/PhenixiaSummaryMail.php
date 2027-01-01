<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Résumé de l'échange avec PHENIXIA, envoyé quand la personne demande à parler à l'équipe. */
class PhenixiaSummaryMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param array<int, array{who: string, text: string}> $lines */
    public function __construct(public string $first, public string $ref, public string $team, public array $lines)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address((string) config('jnuaf.contact_email', 'contact@jnuaf.org'), 'JNUAF')],
            subject: 'Votre échange avec '.config('jnuaf.assistant_name', 'PHENIXIA').' (réf. '.$this->ref.')',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.phenixia-summary');
    }
}
