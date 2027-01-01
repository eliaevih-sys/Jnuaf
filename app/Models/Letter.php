<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Courrier (e-mail + lettre PDF) préparé par le pôle Partenariats & Sponsoring. */
class Letter extends Model
{
    public const KINDS = ['invitation' => 'Lettre d’invitation', 'demande' => 'Demande'];

    public const AUDIENCES = ['entreprise' => 'Une entreprise', 'institution' => 'Une institution (mairie, ministère, organisation internationale…)', 'ecole' => 'Une école ou une structure (inviter ses étudiant·es ou membres)', 'personnalite' => 'Une personnalité (invité·e d’honneur, parrain, marraine)', 'intervenant' => 'Une intervenante ou un intervenant (conférence, panel, atelier)', 'personne' => 'Une personne'];

    public const REQUEST_TYPES = ['partenariat' => 'Partenariat', 'financement' => 'Financement', 'sponsoring' => 'Sponsoring', 'mecenat' => 'Mécénat de compétences', 'parrainage' => 'Parrainage de l’édition', 'intervention' => 'Intervention (conférence, panel, atelier)'];

    public const STATUSES = ['draft' => 'Brouillon', 'pending' => 'À valider', 'sent' => 'Envoyé', 'failed' => 'Échec d’envoi', 'rejected' => 'À revoir'];

    protected $fillable = ['prospect_id', 'user_id', 'country', 'kind', 'audience', 'request_type', 'civility', 'recipient_name', 'recipient_title', 'recipient_org', 'recipient_email', 'salutation', 'topic', 'amount', 'attachments_note', 'files', 'subject', 'mail_body', 'letter_body', 'status', 'review_note', 'reviewed_by', 'sent_at', 'error'];

    protected $casts = ['sent_at' => 'datetime', 'files' => 'array'];

    public static function storageDir(): string
    {
        $root = rtrim((string) config('partner_portal.private_root'), '/\\');
        if ($root === '') {
            throw new \RuntimeException('PARTNER_PRIVATE_ROOT non configure.');
        }

        return $root.'/letters';
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function editable(): bool
    {
        return in_array($this->status, ['draft', 'rejected', 'failed'], true);
    }

    /** Formule d'appel (« Monsieur le Maire », « Madame la Directrice »…), à défaut la civilité. */
    public function salutation(): string
    {
        return $this->salutation ?: ($this->civility ?: 'Madame, Monsieur');
    }
}
