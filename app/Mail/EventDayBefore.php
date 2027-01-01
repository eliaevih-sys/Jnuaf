<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Lot 39 : e-mail pratique la veille de l'événement (heure, lieu, plan, badge). */
class EventDayBefore extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Registration $registration) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'C’est demain ! Infos pratiques pour la '.$this->registration->eventTitle());
    }

    public function content(): Content
    {
        $r = $this->registration;
        $place = trim(($r->event?->location ? $r->event->location.', ' : '').$r->territory?->city);

        return new Content(view: 'mail.event-day-before', with: [
            'date' => $r->eventDate()->locale('fr'),
            'place' => $place,
            'mapUrl' => $place !== '' ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($place) : null,
        ]);
    }
}
