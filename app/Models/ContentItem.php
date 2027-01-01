<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lot 39 : contenu éditorial (ressource, témoignage, presse, mentor, kit campus). */
class ContentItem extends Model
{
    protected $fillable = ['type', 'title', 'slug', 'summary', 'body', 'category', 'country', 'city', 'url', 'file_path', 'image_path', 'meta', 'is_published', 'position', 'published_at'];

    protected $casts = ['meta' => 'array', 'is_published' => 'boolean', 'published_at' => 'datetime'];

    public static function published(string $type)
    {
        try {
            return static::where('type', $type)->where('is_published', true)->orderBy('position')->orderByDesc('published_at')->orderByDesc('id')->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    public function m(string $key): string
    {
        return trim((string) (($this->meta ?? [])[$key] ?? ''));
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? url('medias/'.$this->image_path) : null;
    }

    public function fileUrl(): ?string
    {
        return $this->file_path ? route('content.file', $this) : null;
    }
}
