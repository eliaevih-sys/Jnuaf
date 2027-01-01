<?php



namespace App\Models;



use Illuminate\Database\Eloquent\Model;



class Post extends Model

{

    protected $fillable = ['title', 'slug', 'excerpt', 'content', 'cover_path', 'gallery', 'gallery_images', 'category', 'tags', 'status', 'published_at', 'created_by'];



    protected $casts = ['published_at' => 'datetime', 'gallery_images' => 'array'];



    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished($q)

    {

        return $q->where('status', 'published')->whereNotNull('published_at')->orderByDesc('published_at');

    }


    /** Temps de lecture estimé (230 mots par minute). */
    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->content), 0, 'àâäéèêëîïôöùûüçœæÀÂÄÉÈÊËÎÏÔÖÙÛÜÇŒÆ’\'') / 230));
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? url('medias/'.$this->cover_path) : null;
    }

    /** Photos du dossier de la Galerie associé (affichées en carrousel en bas de l'article). */
    public function galleryImages(): array
    {
        // Lot 38 : photos choisies dans l'éditeur (ordre conservé) ; sinon le dossier de la Galerie.
        $own = array_values(array_filter((array) $this->gallery_images, fn ($p) => is_string($p) && preg_match('#^posts/gallery/[A-Za-z0-9_\-./]+\.(jpe?g|png|webp)$#i', $p)));
        if ($own) {
            return array_map(fn ($p) => url('medias/'.$p), $own);
        }
        $folder = preg_replace('/[^a-z0-9_\-]/i', '', (string) $this->gallery);
        $dir = public_path('images/galerie/'.$folder);
        if ($folder === '' || ! is_dir($dir)) {
            return [];
        }
        $files = array_values(array_filter(scandir($dir) ?: [], fn ($f) => preg_match('/\.(jpe?g|png|webp)$/i', $f)));
        natsort($files);

        return array_map(fn ($f) => asset('images/galerie/'.$folder.'/'.$f), array_values($files));
    }
}
