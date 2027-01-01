<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Lot 42 : rapport d'audit des actions menées sur le site avant l'arrivée de l'équipe. */
class TeamAuditReport extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $report) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Rapport d’audit du site JNUAF avant votre prise de fonction');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.team-audit');
    }
}
