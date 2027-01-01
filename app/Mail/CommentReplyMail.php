<?php

namespace App\Mail;

use App\Models\PostComment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Prévient l'auteur d'un commentaire qu'une réponse y a été publiée. */
class CommentReplyMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public PostComment $parent, public PostComment $reply) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'JNUAF : une réponse à votre commentaire');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.comment-reply', with: ['url' => route('blog.show', $this->parent->post->slug).'#c'.$this->reply->id]);
    }
}
