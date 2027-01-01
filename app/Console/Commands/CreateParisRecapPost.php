<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Crée l'article « Retour sur la JNUAF Paris 2026 » (brouillon par défaut, à relire dans Actualités).
 * Couverture : copie de public/images/galerie/paris1/9.jpeg dans le stockage des articles.
 */
class CreateParisRecapPost extends Command
{
    protected $signature = 'blog:retour-paris-2026 {--publish : Publier tout de suite au lieu de créer un brouillon} {--dry-run : Afficher sans rien créer}';

    protected $description = 'Crée l article de retour d activité sur la JNUAF Paris 2026 (brouillon par défaut)';

    public const SLUG = 'retour-jnuaf-paris-2026';

    public function handle(): int
    {
        $title = 'Retour sur la JNUAF Paris 2026 : quand l’IA se conjugue au féminin';

        if (Post::where('slug', self::SLUG)->exists()) {
            $this->warn('L’article existe déjà (slug « '.self::SLUG.' ») : rien n’a été modifié.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info('[simulation] Article « '.$title.' » ('.($this->option('publish') ? 'publié' : 'brouillon').'), couverture paris1/9.');
            $this->line(strip_tags(str_replace('</p>', "\n", self::content())));

            return self::SUCCESS;
        }

        $cover = null;
        $source = public_path('images/galerie/paris1/9.jpeg');
        if (is_file($source)) {
            $cover = 'posts/retour-jnuaf-paris-2026.jpeg';
            File::ensureDirectoryExists(dirname(Storage::disk('public')->path($cover)));
            File::copy($source, Storage::disk('public')->path($cover));
        } else {
            $this->warn('Image de couverture introuvable ('.$source.') : article créé sans couverture.');
        }

        $central = mb_strtolower((string) config('jnuaf.notify_email'));
        $publish = (bool) $this->option('publish');

        Post::create([
            'title' => $title,
            'slug' => self::SLUG,
            'excerpt' => 'Le 23 avril 2026, la JNUAF a posé ses valises pour la première fois en France, au campus ESEO de Paris-Vélizy. Retour sur une journée d’inspiration, d’ateliers et de rencontres.',
            'content' => self::content(),
            'cover_path' => $cover,
            'category' => 'Retour d’activité',
            'tags' => 'JNUAF Paris 2026, ESEO, IA, mentorat',
            'status' => $publish ? 'published' : 'draft',
            'published_at' => $publish ? now() : null,
            'created_by' => User::whereRaw('LOWER(email) = ?', [$central])->value('id'),
        ]);

        $this->info('Article créé ('.($publish ? 'publié' : 'brouillon : relisez-le puis publiez-le dans Actualités').').');

        return self::SUCCESS;
    }

    public static function content(): string
    {
        return <<<'HTML'
<p>Le <strong>23 avril 2026</strong>, la Journée du Numérique au Féminin a franchi une étape symbolique : après trois éditions à Abidjan, elle s’est tenue pour la première fois en France, au <strong>campus ESEO de Paris-Vélizy</strong>, organisée avec le Club IT-ESEO.</p>
<h2>Un thème au cœur de l’actualité</h2>
<p>« <em>L’IA pour le développement : les filles façonnent l’avenir numérique</em> ». Alors que l’intelligence artificielle transforme les métiers, la journée a voulu briser les stéréotypes et montrer que les femmes ont toute leur place dans les filières de l’innovation : IA, cybersécurité, code et systèmes embarqués.</p>
<h2>Une journée d’inspiration et d’action</h2>
<p>Plus de <strong>100 participantes</strong> — lycéennes, étudiantes et femmes en reconversion — ont rencontré <strong>18 intervenants</strong>, dont des représentants de Capgemini, Airbus Protect et NXP. Au programme : conférences, panels de <em>role models</em>, ateliers pratiques (dont un atelier CV animé avec Capgemini) et temps de networking.</p>
<p>Deux dispositifs ont transformé la visibilité en opportunités concrètes : la <strong>Boîte à CV VIP</strong>, pour faire parvenir les candidatures directement aux entreprises partenaires, et le <strong>Mur des mentors</strong>, pour créer des liens durables entre participantes et professionnelles.</p>
<h2>Merci</h2>
<p>Merci à l’ESEO et au Club IT-ESEO, aux intervenantes et intervenants, aux partenaires et à toutes les bénévoles qui ont rendu cette première édition française possible.</p>
<h2>Et maintenant ?</h2>
<p>La dynamique continue avec la <strong>Tournée du Numérique 2026-2027</strong> : des interventions dans les collèges, lycées et campus, puis le grand temps fort de la JNUAF 2027 sur nos territoires d’Afrique et d’Europe. Vous voulez y participer ? <a href="/me/public/inscription">Inscrivez-vous</a>, <a href="/me/public/comite">rejoignez le comité</a> ou <a href="/me/public/boite-a-cv">déposez votre CV</a>.</p>
HTML;
    }
}
