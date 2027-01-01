<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Fichier du drive du comité : espace personnel, espace du pays, ou espace commun JNUAF. */
class DriveFile extends Model
{
    public const SPACES = ['perso' => 'Mon drive', 'pays' => 'Drive du pays', 'jnuaf' => 'Drive commun JNUAF'];

    public const EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'txt', 'csv', 'png', 'jpg', 'jpeg', 'webp', 'svg', 'mp4', 'mp3', 'zip'];

    public const QUOTAS = ['perso' => 300 * 1024 * 1024, 'pays' => 3 * 1024 * 1024 * 1024, 'jnuaf' => 3 * 1024 * 1024 * 1024];

    protected $fillable = ['space', 'owner_id', 'country', 'folder', 'name', 'stored', 'bytes', 'mime'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public static function dir(): string
    {
        $root = rtrim((string) config('partner_portal.private_root'), '/\\');
        if ($root === '') {
            throw new \RuntimeException('PARTNER_PRIVATE_ROOT non configure.');
        }

        return $root.'/drive';
    }

    public function path(): string
    {
        return self::dir().'/'.basename($this->stored);
    }

    public function size(): string
    {
        $b = (int) $this->bytes;

        return $b >= 1048576 ? round($b / 1048576, 1).' Mo' : max(1, (int) round($b / 1024)).' Ko';
    }
}
