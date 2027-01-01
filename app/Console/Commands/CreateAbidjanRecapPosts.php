<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Crée les articles « retour d'activité » des trois éditions d'Abidjan (brouillons par défaut), avec photo de
 * couverture et galerie de l'édition en bas d'article. Ajoute aussi la galerie à l'article Paris 2026.
 * Contenus tirés des documents JNUAF (TDR 2023, dossier de présentation, discours d'ouverture, plan de communication).
 */
class CreateAbidjanRecapPosts extends Command
{
    protected $signature = 'blog:retours-abidjan {--publish : Publier tout de suite} {--dry-run}';

    protected $description = 'Crée les articles de retour sur les éditions 2021, 2022 et 2023 à Abidjan';

    public static function articles(): array
    {
        return [
            [
                'slug' => 'retour-jnuaf-abidjan-2021', 'gallery' => 'abj1', 'cover' => 'images/galerie/abj1/1.jpeg', 'date' => '2021-03-08',
                'title' => 'JNUAF 2021 : la première Journée du Numérique au Féminin à Abidjan',
                'excerpt' => 'Le 8 mars 2021, à l’Université Félix Houphouët-Boigny de Cocody, la toute première JNUAF a réuni étudiantes et professionnelles autour de l’implication des femmes dans le numérique.',
                'tags' => 'JNUAF 2021, Abidjan, Cocody, 8 mars',
                'content' => <<<'HTML'
<p>Tout a commencé le <strong>8 mars 2021</strong>, Journée internationale des droits des femmes. À l’<strong>Université Félix Houphouët-Boigny de Cocody</strong>, au département de sciences économiques, une communauté d’étudiants convaincus que le numérique est une formidable opportunité pour les femmes a organisé la toute première <strong>Journée du Numérique au Féminin</strong>, en partenariat avec la communauté « J’aime Cocody ».</p>
<h2>Un thème fondateur</h2>
<p>« <em>L’implication de la femme dans le numérique</em> » : de 14 h à 17 h, l’après-midi a été rythmée par une conférence, des panels et des partages d’expérience. Les échanges ont notamment porté sur l’impact du numérique sur les femmes et sur l’art de se construire une bonne identité numérique.</p>
<h2>Des rôles modèles inspirants</h2>
<p>Des femmes engagées dans le numérique sont venues raconter leur parcours, leurs difficultés et leurs réussites. Pour beaucoup de participantes, ce fut une première rencontre avec des professionnelles du secteur, et la preuve que ces métiers leur sont pleinement accessibles.</p>
<h2>Le début d’une aventure</h2>
<p>L’enthousiasme des participantes a confirmé le besoin d’un rendez-vous annuel. La JNUAF était née : un événement qui allait grandir chaque année, jusqu’à traverser les frontières.</p>
HTML,
            ],
            [
                'slug' => 'retour-jnuaf-abidjan-2022', 'gallery' => 'abj2', 'cover' => 'images/galerie/abj2/1775071078256.jpeg', 'date' => '2022-03-08',
                'title' => 'JNUAF 2022 : plus de 500 participants à l’Hôtel Gestone de Cocody',
                'excerpt' => 'Pour sa 2e édition, le 8 mars 2022, la JNUAF a mobilisé plus de 500 participants, dont 90 % de jeunes femmes, sous le parrainage du maire de Cocody.',
                'tags' => 'JNUAF 2022, Abidjan, Cocody, Hôtel Gestone',
                'content' => <<<'HTML'
<p>Le <strong>8 mars 2022</strong>, la Journée du Numérique au Féminin a franchi un cap. Organisée par la Communauté Virtuelle de Cocody et la communauté « J’aime Cocody » à l’<strong>Hôtel Gestone, Cocody Riviera 2</strong>, sa deuxième édition a rassemblé <strong>plus de 500 participants, dont 90 % de jeunes femmes</strong>.</p>
<h2>Un parrainage de prestige</h2>
<p>Placée sous le parrainage de <strong>M. Jean-Marc Yacé, maire de la commune de Cocody</strong>, l’édition a bénéficié d’un soutien institutionnel fort, signe de la reconnaissance croissante de l’initiative.</p>
<h2>La contribution des femmes au développement</h2>
<p>Autour du thème « <em>Contribution de la femme dans le numérique pour le développement</em> », panélistes et intervenantes ont montré comment les compétences numériques ouvrent des perspectives d’emploi, d’entrepreneuriat et d’autonomie. Les participantes ont pu échanger directement avec des professionnelles et découvrir la diversité des métiers du secteur.</p>
<h2>Un succès au-delà des attentes</h2>
<p>Avec une salle comble et une forte mobilisation, cette édition a confirmé que la JNUAF répondait à une attente réelle : donner aux femmes l’envie, les clés et les réseaux pour s’imposer dans le numérique.</p>
HTML,
            ],
            [
                'slug' => 'retour-jnuaf-abidjan-2023', 'gallery' => 'abj3', 'cover' => 'images/galerie/abj3/1775071078432.jpeg', 'date' => '2023-04-29',
                'title' => 'JNUAF 2023 : l’innovation au service de l’inclusion des femmes',
                'excerpt' => 'Le 29 avril 2023, à la Cité Rouge de Cocody, la 3e édition a placé l’innovation technologique et digitale au cœur de l’inclusion économique et sociale des femmes.',
                'tags' => 'JNUAF 2023, Abidjan, Cocody, Cité Rouge',
                'content' => <<<'HTML'
<p>Le <strong>29 avril 2023</strong>, la salle de théâtre de la <strong>Cité Rouge de Cocody</strong> a accueilli la troisième édition de la Journée du Numérique au Féminin, de 8 h à 17 h, avec pour thème « <em>Innovations technologiques et digitales : leviers d’inclusion économique et sociale des femmes en Côte d’Ivoire</em> ».</p>
<h2>Trois questions au cœur des débats</h2>
<p>Où en sont les femmes dans le numérique en Côte d’Ivoire ? Les hommes et les femmes ont-ils les mêmes chances d’y évoluer ? Le numérique est-il un facteur d’insertion socio-professionnelle ? Une conférence, un panel et les témoignages d’intervenantes du digital ont apporté des réponses concrètes.</p>
<h2>Se former et passer à l’action</h2>
<p>Les participantes ont suivi des ateliers pratiques, dont une formation pour « <em>utiliser la puissance des réseaux sociaux pour créer de la valeur</em> ». Stands, jeux animés par les partenaires, réseautage et présentation de projets réalisés par des femmes ont complété la journée.</p>
<h2>Une fidélité qui honore</h2>
<p>Pour la troisième fois consécutive, <strong>M. Jean-Marc Yacé, maire de Cocody</strong>, a parrainé l’événement, aux côtés de représentantes et représentants d’institutions engagées pour l’éducation et l’autonomisation des femmes. Une étape décisive avant le grand saut : la JNUAF s’apprêtait à traverser la Méditerranée, jusqu’à Paris en 2026.</p>
HTML,
            ],
        ];
    }

    public function handle(): int
    {
        $publish = (bool) $this->option('publish');
        $author = User::whereRaw('LOWER(email) = ?', [mb_strtolower((string) config('jnuaf.notify_email'))])->value('id');

        foreach (self::articles() as $a) {
            $existing = Post::where('slug', $a['slug'])->first();
            if ($existing) {
                // Déjà créé : avec --publish, un brouillon est publié (à la date de l'édition) ; sinon on n'y touche pas.
                if ($publish && $existing->status !== 'published') {
                    if (! $this->option('dry-run')) {
                        $existing->update(['status' => 'published', 'published_at' => Carbon::parse($a['date'])->setTime(10, 0)]);
                    }
                    $this->line(' ✓ '.($this->option('dry-run') ? 'à publier' : 'publié').' : '.$a['title']);
                } else {
                    $this->line(' - déjà présent ('.($existing->status === 'published' ? 'publié' : 'brouillon').') : '.$a['title']);
                }
                continue;
            }
            $this->line(' + '.($this->option('dry-run') ? 'à créer' : 'créé').' : '.$a['title']);
            if ($this->option('dry-run')) {
                continue;
            }
            $cover = null;
            $source = public_path($a['cover']);
            if (is_file($source)) {
                $cover = 'posts/'.$a['slug'].'.'.pathinfo($source, PATHINFO_EXTENSION);
                File::ensureDirectoryExists(dirname(Storage::disk('public')->path($cover)));
                File::copy($source, Storage::disk('public')->path($cover));
            } else {
                $this->warn('   couverture introuvable : '.$a['cover']);
            }
            Post::create([
                'title' => $a['title'], 'slug' => $a['slug'], 'excerpt' => $a['excerpt'], 'content' => $a['content'],
                'cover_path' => $cover, 'gallery' => $a['gallery'], 'category' => 'Retour d’activité', 'tags' => $a['tags'],
                'status' => $publish ? 'published' : 'draft',
                'published_at' => $publish ? Carbon::parse($a['date'])->setTime(10, 0) : null,
                'created_by' => $author,
            ]);
        }

        if (! $this->option('dry-run')) {
            $paris = Post::where('slug', CreateParisRecapPost::SLUG)->whereNull('gallery')->first();
            if ($paris) {
                $paris->update(['gallery' => 'paris1']);
                $this->line(' ~ galerie « paris1 » ajoutée à l’article Paris 2026');
            }
        }
        $published = Post::whereIn('slug', array_column(self::articles(), 'slug'))->where('status', 'published')->count();
        $this->info(($this->option('dry-run') ? '[simulation] ' : '').'Articles d’Abidjan publiés : '.$published.' sur 3.'.($published < 3 && ! $publish ? ' Pour les publier : php artisan blog:retours-abidjan --publish' : ''));

        return self::SUCCESS;
    }
}
