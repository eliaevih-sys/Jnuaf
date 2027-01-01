<?php

namespace App\Mail;

use App\Models\Letter;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Courrier du pôle Partenariats : e-mail + lettre PDF jointe. Envoyé par le compte « team » (expéditeur team@). */
class LetterMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    /** @param array<string, string> $files nom affiché => chemin du PDF joint */
    public function __construct(public Letter $letter, public string $pdf, public array $sign, public array $files = []) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('jnuaf.team_email'), 'JNUAF – Partenariats'),
            replyTo: [new Address(config('jnuaf.team_email'), 'JNUAF – Partenariats')],
            subject: $this->letter->subject,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.letter', text: 'mail.letter-text');
    }

    public function attachments(): array
    {
        $name = 'JNUAF - '.preg_replace('/[^\pL\pN \-]+/u', '', $this->letter->subject).'.pdf';

        $list = [Attachment::fromData(fn () => $this->pdf, $name)->withMime('application/pdf')];
        foreach ($this->files as $display => $path) {
            $list[] = Attachment::fromPath($path)->as($display)->withMime('application/pdf');
        }

        return $list;
    }
}
