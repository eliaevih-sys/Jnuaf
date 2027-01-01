<?php

namespace App\Mail;

use App\Models\NewsletterCampaign;
use App\Models\NewsletterDelivery;
use App\Services\NewsletterService;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class NewsletterMessage extends Mailable
{
    public function __construct(
        public NewsletterCampaign $campaign,
        public ?NewsletterDelivery $delivery = null
    ) {}

    private function urls(): array
    {
        if (! $this->delivery) {
            return [null, null];
        }

        $token = app(NewsletterService::class)
            ->token($this->delivery);

        return [
            route('newsletter.web', $token),
            route('newsletter.unsubscribe', $token),
        ];
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            // L'expéditeur doit être le compte qui envoie (SMTP newsletter = team@) : sinon refus 553.
            from: new Address(
                (string) (config('mail.mailers.newsletter.username') ?: config('jnuaf.team_email', 'team@jnuaf.org')),
                (string) config('jnuaf.newsletter_sender_name', 'Team JNUAF')
            ),

            replyTo: [
                new Address(
                    (string) config('jnuaf.contact_email', 'contact@jnuaf.org'),
                    (string) config('jnuaf.newsletter_sender_name', 'Team JNUAF')
                ),
            ],

            subject: ($this->delivery ? '' : '[TEST] ')
                .$this->campaign->subject
        );
    }

    public function content(): Content
    {
        [$webUrl, $unsubscribeUrl] = $this->urls();

        $recipientName = $this->delivery
            ? trim((string) $this->delivery->subscriber?->name)
            : '';

        return new Content(
            view: 'mail.newsletter',

            text: 'mail.newsletter-text',

            with: [
                'campaign' => $this->campaign,
                'webUrl' => $webUrl,
                'unsubscribeUrl' => $unsubscribeUrl,
                'recipientName' => $recipientName,
            ]
        );
    }

    public function headers(): Headers
    {
        [, $unsubscribeUrl] = $this->urls();

        return new Headers(
            text: $unsubscribeUrl
                ? [
                    // Lot 34 : bouton « Se désinscrire » de Gmail / Yahoo (désinscription en un clic, RFC 8058).
                    'List-Unsubscribe' => '<'.$unsubscribeUrl.'-1clic>, <mailto:'.config('jnuaf.contact_email', 'contact@jnuaf.org').'?subject=desinscription>',
                    'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
                ]
                : []
        );
    }

    public function attachments(): array
    {
        return $this->campaign->attachments
            ->map(function ($file) {
                return Attachment::fromPath(
                    app(NewsletterService::class)
                        ->attachmentPath($file)
                )
                    ->as($file->download_name)
                    ->withMime($file->mime);
            })
            ->all();
    }
}