<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Candidature bénévole, mentor ou intervenant·e reçue : en étude, pas encore de badge. */
class RegistrationUnderReview extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Registration $registration, public string $manageToken) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'JNUAF : nous avons bien reçu votre candidature');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.registration-under-review', with: ['manageUrl' => route('registration.manage', $this->manageToken)]);
    }
}
