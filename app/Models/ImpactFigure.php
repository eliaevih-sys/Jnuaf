<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lot 38 : chiffre d'impact public. Règle : aucun chiffre sans source ni date de vérification. */
class ImpactFigure extends Model
{
    protected $fillable = ['label', 'value', 'period', 'source', 'verified_at', 'icon', 'position', 'is_published'];

    protected $casts = ['verified_at' => 'date', 'is_published' => 'boolean'];

    public static function published()
    {
        try {
            return static::where('is_published', true)->orderBy('position')->orderBy('id')->get();
        } catch (\Throwable) {
            return collect();
        }
    }
}
