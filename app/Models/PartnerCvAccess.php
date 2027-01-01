<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Autorisation donnée à un espace partenaire de consulter la Boîte à CV VIP (éventuellement limitée à des pays). */
class PartnerCvAccess extends Model
{
    protected $table = 'partner_cv_access';

    protected $fillable = ['partner_share_id', 'countries', 'granted_by'];

    protected $casts = ['countries' => 'array'];

    public function share(): BelongsTo
    {
        return $this->belongsTo(PartnerShare::class, 'partner_share_id');
    }
}
