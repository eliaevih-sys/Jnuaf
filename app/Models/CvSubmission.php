<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** CV déposé dans la Boîte à CV VIP (fichier PDF stocké hors du dossier web). */
class CvSubmission extends Model
{
    public const SEEKING = ['stage' => 'Stage', 'alternance' => 'Alternance', 'emploi' => 'Premier emploi / emploi', 'mentorat' => 'Mentorat'];

    public const LEVELS = ['Lycée', 'Bac+1 à Bac+3', 'Bac+4 / Bac+5', 'Doctorat', 'Reconversion', 'Professionnelle'];

    public const STATUSES = ['new' => 'Nouveau', 'shortlisted' => 'Présélectionné', 'shared' => 'Transmis à un partenaire', 'archived' => 'Archivé'];

    public const BOXES = ['vip' => 'Boîte VIP (participant·e vérifié·e)', 'libre' => 'Dépôt libre'];

    protected $fillable = ['box', 'registration_id', 'verified_at', 'full_name', 'email', 'phone', 'country', 'city', 'level', 'field', 'seeking', 'linkedin', 'cv_path', 'status', 'notes', 'consent_at'];

    protected $casts = ['consent_at' => 'datetime', 'verified_at' => 'datetime'];

    /** CV visibles des partenaires : Boîte VIP, participation vérifiée, non archivés. */
    public function scopeForPartners($q, ?array $countries)
    {
        return $q->where('box', 'vip')->whereNotNull('verified_at')->where('status', '!=', 'archived')
            ->when($countries, fn ($w) => $w->whereIn('country', $countries));
    }

    public static function root(): string
    {
        $root = rtrim((string) config('partner_portal.private_root'), '/\\');
        if ($root === '') {
            throw new \RuntimeException('PARTNER_PRIVATE_ROOT non configure.');
        }

        return $root.'/cv-vip';
    }

    public function filePath(): string
    {
        return self::root().'/'.basename((string) $this->cv_path);
    }
}
