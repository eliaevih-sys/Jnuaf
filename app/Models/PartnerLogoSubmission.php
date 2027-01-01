<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Logo déposé par un partenaire depuis son espace, en attente de publication. */
class PartnerLogoSubmission extends Model
{
    protected $fillable = ['partner_share_id', 'name', 'url', 'stored', 'mime', 'status', 'sponsor_logo_id'];

    public function share(): BelongsTo
    {
        return $this->belongsTo(PartnerShare::class, 'partner_share_id');
    }

    public static function dir(): string
    {
        return rtrim((string) config('partner_portal.private_root'), '/\\').'/partner-logos';
    }

    public function path(): string
    {
        return self::dir().'/'.basename($this->stored);
    }
}
