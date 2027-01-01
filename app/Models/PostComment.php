<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Commentaire d'un article. L'e-mail n'est jamais affiché publiquement. */
class PostComment extends Model
{
    public const STATUSES = ['approved' => 'Publié', 'pending' => 'En attente', 'rejected' => 'Refusé', 'deleted' => 'Supprimé par l’auteur'];

    public const REACTIONS = ['like' => '👍', 'love' => '❤️', 'bravo' => '👏', 'idea' => '💡'];

    /** Délai pendant lequel l'auteur peut modifier ou supprimer son commentaire. */
    public const EDIT_MINUTES = 2;

    /** Cookie signé et chiffré qui identifie le navigateur de l'auteur (1 an). Seule son empreinte est en base. */
    public const AUTHOR_COOKIE = 'jnuaf_cmt';

    protected $casts = ['edited_at' => 'datetime', 'is_team' => 'boolean', 'reply_notified_at' => 'datetime'];

    protected $fillable = ['is_team', 'reply_notified_at', 'parent_id', 'reply_to_id', 'author_token', 'edited_at', 'post_id', 'first_name', 'last_name', 'email', 'body', 'status', 'flag_reason', 'ip_hash'];

    protected $hidden = ['author_token', 'ip_hash'];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /** Réponses du fil (un seul niveau d'affichage : toutes les réponses sont rangées sous le commentaire principal). */
    public function replies(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->where('status', 'approved')->oldest();
    }

    /** Toutes les réponses du fil, quel que soit leur statut (administration). */
    public function allReplies(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->oldest();
    }

    public function reactions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PostCommentReaction::class);
    }

    public function revisions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PostCommentRevision::class)->latest('created_at');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** Le message exact auquel on répond (peut être une réponse du fil). */
    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    /** Jeton du navigateur (cookie chiffré) ; vide si le visiteur n'a jamais commenté. */
    public static function browserToken(?Request $request): string
    {
        $token = $request ? (string) $request->cookie(self::AUTHOR_COOKIE, '') : '';

        return preg_match('/^[A-Za-z0-9]{40}$/', $token) ? $token : '';
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token.'|'.config('app.key'));
    }

    /**
     * L'auteur peut modifier ou supprimer pendant EDIT_MINUTES minutes. Il est reconnu par le cookie de son navigateur
     * (empreinte comparée à celle enregistrée) ou, à défaut, par sa session.
     */
    public function editableBy(mixed $who): bool
    {
        if ($this->is_team || $this->status === 'deleted' || ! $this->created_at || $this->created_at->lte(now()->subMinutes(self::EDIT_MINUTES))) {
            return false;
        }
        $request = $who instanceof Request ? $who : null;
        $session = $request ? ($request->hasSession() ? $request->session() : null) : ($who instanceof \Illuminate\Contracts\Session\Session ? $who : null);

        $token = self::browserToken($request);
        if ($token !== '' && $this->author_token && hash_equals($this->author_token, self::hashToken($token))) {
            return true;
        }

        return $session !== null && in_array($this->id, array_map('intval', (array) $session->get('my_comments', [])), true);
    }

    /** Secondes restantes pour modifier (compte à rebours affiché à l'auteur). */
    public function editSecondsLeft(): int
    {
        return $this->created_at ? max(0, (int) now()->diffInSeconds($this->created_at->copy()->addMinutes(self::EDIT_MINUTES), false)) : 0;
    }

    /** Texte affichable : échappé, retours à la ligne conservés, liens cliquables (ouverts dans un nouvel onglet). */
    public function bodyHtml(?string $text = null): string
    {
        return self::linkify($text ?? (string) $this->body);
    }

    public static function linkify(string $text): string
    {
        $parts = preg_split('~((?:https?://|www\.)[^\s<>"]+)~iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
        $html = '';
        foreach ($parts as $i => $part) {
            if ($i % 2 === 0) {
                $html .= e($part);
                continue;
            }
            // Ponctuation finale exclue du lien (« voir https://jnuaf.org. »).
            $tail = '';
            while ($part !== '' && preg_match('~[.,;:!?)\]»]$~u', $part)) {
                $tail = mb_substr($part, -1).$tail;
                $part = mb_substr($part, 0, -1);
            }
            $href = str_starts_with(mb_strtolower($part), 'www.') ? 'https://'.$part : $part;
            $html .= '<a href="'.e($href).'" target="_blank" rel="nofollow ugc noopener noreferrer">'.e(Str::limit($part, 70)).'</a>'.e($tail);
        }

        return nl2br($html, false);
    }

    /**
     * Réponse publiée : la personne à qui l'on répond est prévenue par e-mail (une seule fois, jamais soi-même).
     * Si l'on répond à un message du Bureau de Pilotage, c'est l'adresse centrale d'administration qui est alertée.
     */
    public function notifyParentAuthor(): void
    {
        if (! $this->parent_id || $this->status !== 'approved' || $this->reply_notified_at) {
            return;
        }
        $target = $this->replyTo ?: $this->parent;
        if (! $target || $target->status !== 'approved' || mb_strtolower((string) $target->email) === mb_strtolower((string) $this->email)) {
            return;
        }
        try {
            if ($target->is_team) {
                if ($this->is_team) {
                    return;
                }
                app(\App\Services\AdminNotifier::class)->send(new \App\Mail\AdminAlert(
                    title: 'réponse à un message du Bureau de Pilotage',
                    intro: $this->publicName().' a répondu à votre message sur l’article « '.($this->post?->title ?? '').' ».',
                    details: ['Réponse' => Str::limit((string) $this->body, 600), 'E-mail' => (string) $this->email],
                    url: route('admin.comments.index', ['status' => 'all']).'#c'.$this->id,
                    action: 'Voir le fil et répondre',
                ));
            } else {
                \Illuminate\Support\Facades\Mail::to($target->email)->send(new \App\Mail\CommentReplyMail($target, $this));
            }
            $this->forceFill(['reply_notified_at' => now()])->save();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function publicName(): string
    {
        if ($this->is_team) {
            return 'Bureau de Pilotage · JNUAF';
        }

        return trim($this->first_name.' '.mb_substr((string) $this->last_name, 0, 1).'.');
    }
}
