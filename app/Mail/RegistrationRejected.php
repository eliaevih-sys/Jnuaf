<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Candidature bénévole, mentor ou intervenant·e non retenue : message bienveillant, invitation à participer. */
class RegistrationRejected extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Registration $registration) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'JNUAF : réponse à votre candidature');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.registration-rejected');
    }
}
