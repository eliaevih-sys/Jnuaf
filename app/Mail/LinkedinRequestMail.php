<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Demande du lien LinkedIn (membres inscrits avant l'ajout du champ). Expéditeur : PHENIXIA. */
class LinkedinRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $first, public string $url, public int $days)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'JNUAF : ajoutez votre profil LinkedIn à la page Équipe');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.linkedin-request');
    }
}
