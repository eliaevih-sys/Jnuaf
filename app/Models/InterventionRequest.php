<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lot 39 : demande d'intervention d'un établissement (Tournée du Numérique). */
class InterventionRequest extends Model
{
    protected $fillable = ['school', 'school_type', 'city', 'country', 'contact_name', 'contact_role', 'email', 'phone', 'audience_size', 'wished_period', 'message', 'status', 'notes', 'consented_at'];

    protected $casts = ['consented_at' => 'datetime'];

    public const TYPES = ['college' => 'Collège', 'lycee' => 'Lycée', 'universite' => 'Université / école', 'formation' => 'Centre de formation', 'association' => 'Association', 'autre' => 'Autre'];

    public const STATUSES = ['new' => 'Nouvelle', 'contacted' => 'Contactée', 'planned' => 'Planifiée', 'done' => 'Réalisée', 'declined' => 'Déclinée'];
}
