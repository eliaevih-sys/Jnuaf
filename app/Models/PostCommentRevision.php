<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Historique des modifications et suppressions d'un commentaire par son auteur (visible par l'admin). */
class PostCommentRevision extends Model
{
    public $timestamps = false;

    protected $fillable = ['post_comment_id', 'action', 'old_body', 'new_body', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];
}
