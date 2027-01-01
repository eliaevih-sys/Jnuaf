<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lot 39 : demande de mise en relation avec une mentor (modérée par l'équipe, l'e-mail de la mentor n'est jamais exposé). */
class MentorRequest extends Model
{
    protected $fillable = ['content_item_id', 'name', 'email', 'profile', 'message', 'status', 'consented_at'];

    protected $casts = ['consented_at' => 'datetime'];

    public function mentor()
    {
        return $this->belongsTo(ContentItem::class, 'content_item_id');
    }
}
