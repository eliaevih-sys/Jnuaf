<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Lot 39 : rapport du lundi (chiffres de la semaine + ce qui attend une action). */
class WeeklyReport extends Mailable
{
    use Queueable, SerializesModels;

    /** @param array<string, int|string> $figures @param array<string, array{0:int,1:string}> $todo @param array<int, string> $questions */
    public function __construct(public string $period, public array $figures, public array $todo, public array $questions = [], public array $prospects = []) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Rapport de la semaine · '.$this->period);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.weekly-report');
    }
}
