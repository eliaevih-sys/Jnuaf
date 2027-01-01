<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/** Lot 39 : questionnaire de satisfaction (lien personnel signé, valable 30 jours). */
class SurveyInvite extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Registration $registration) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '2 minutes pour nous dire comment s’est passée la JNUAF ?');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.survey-invite', with: [
            'url' => URL::temporarySignedRoute('survey.show', now()->addDays(30), ['registration' => $this->registration->id]),
        ]);
    }
}
