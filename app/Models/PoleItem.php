<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Élément du tableau de travail d'un pôle, dans un pays (publication, besoin, demande, établissement…). */
class PoleItem extends Model
{
    public const STATUSES = ['a_faire' => 'À faire', 'en_cours' => 'En cours', 'a_valider' => 'À valider', 'fait' => 'Fait'];

    protected $fillable = ['pole', 'country', 'type', 'title', 'details', 'channel', 'quantity', 'due_on', 'status', 'assignee_id', 'created_by', 'from_pole'];

    protected $casts = ['due_on' => 'date'];

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function late(): bool
    {
        return $this->due_on && $this->status !== 'fait' && $this->due_on->lt(today());
    }
}
