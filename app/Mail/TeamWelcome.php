<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Lot 42 : annonce commune (destinataires visibles) de la nomination de l'équipe en administrateurs complets. */
class TeamWelcome extends Mailable
{
    use Queueable, SerializesModels;

    /** @param array<int, array{name:string,email:string}> $members */
    public function __construct(public array $members) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Bienvenue dans l’administration du site : vous êtes administrateurs complets');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.team-welcome');
    }
}
