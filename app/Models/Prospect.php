<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Entreprise à démarcher par le pôle Partenariats, dans un pays donné. */
class Prospect extends Model
{
    public const STATUSES = ['a_contacter' => 'À contacter', 'contacte' => 'Contacté', 'relance' => 'Relancé', 'discussion' => 'En discussion', 'partenaire' => 'Partenaire', 'refus' => 'Refus'];

    public const RELAUNCH_DAYS = 10;

    protected $fillable = ['country', 'company', 'sector', 'budget', 'event_types', 'channel', 'website', 'contact_name', 'contact_email', 'contact_phone', 'priority', 'status', 'owner_id', 'last_contact_at', 'next_action_on', 'notes', 'source'];

    protected $casts = ['priority' => 'boolean', 'last_contact_at' => 'datetime', 'next_action_on' => 'date'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class);
    }

    /** Contacté ou relancé sans nouvelle depuis RELAUNCH_DAYS jours, ou action prévue dépassée. */
    public function needsRelaunch(): bool
    {
        if ($this->next_action_on && $this->next_action_on->isPast() && ! in_array($this->status, ['partenaire', 'refus'], true)) {
            return true;
        }

        return in_array($this->status, ['contacte', 'relance'], true) && $this->last_contact_at && $this->last_contact_at->lt(now()->subDays(self::RELAUNCH_DAYS));
    }
}
