<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lot 39 : réponse au questionnaire de satisfaction (une par inscription). */
class SurveyResponse extends Model
{
    protected $fillable = ['registration_id', 'score', 'would_return', 'liked', 'improve'];

    protected $casts = ['would_return' => 'boolean'];

    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }
}
