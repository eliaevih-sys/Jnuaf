<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * PHENIXIA, version verrouillée (lot 32) : l'assistant ne répond QUE par des questions-réponses validées
 * dans Admin → Chatbot PHENIXIA → Questions-réponses. Aucune réponse n'est fabriquée à partir des pages du site.
 */
class PhenixiaFaq
{
    /** Ordre et pictogrammes des sujets. */
    public const TOPICS = [
        'Participer' => '🙋', 'À propos' => '💡', 'Éditions' => '📅', 'Partenaires' => '🤝', 'Pratique' => '📍', 'Données' => '🔒',
    ];

    /** Arborescence Sujet → Sous-sujet → Questions (sans les réponses). */
    public static function tree(): array
    {
        $rows = DB::table('chatbot_faqs')->where('active', 1)->orderBy('id')->get(['id', 'category', 'subcategory', 'question']);
        $order = array_keys(self::TOPICS);
        $tree = [];
        foreach ($rows as $r) {
            $topic = trim((string) $r->category) ?: 'Autres questions';
            $sub = trim((string) $r->subcategory);
            $tree[$topic]['label'] = $topic;
            $tree[$topic]['icon'] = self::TOPICS[$topic] ?? '❓';
            $tree[$topic]['subs'][$sub]['label'] = $sub;
            $tree[$topic]['subs'][$sub]['questions'][] = ['id' => (int) $r->id, 'q' => (string) $r->question];
        }
        uksort($tree, function ($a, $b) use ($order) {
            $ia = array_search($a, $order, true);
            $ib = array_search($b, $order, true);

            return [$ia === false ? 99 : $ia, $a] <=> [$ib === false ? 99 : $ib, $b];
        });
        foreach ($tree as &$t) {
            $t['subs'] = array_values($t['subs']);
        }

        return array_values($tree);
    }

    /** Filtre de sécurité : liens, coordonnées, tentatives de détournement. Renvoie la raison du refus, ou null. */
    public static function refusal(string $text): ?string
    {
        $t = mb_strtolower($text);
        if (preg_match('~(https?://|www\.|\b[a-z0-9-]+\.(com|org|net|fr|ci|sn|ma|io|ly|me|xyz|info|app)\b)~i', $text)) {
            return 'link';
        }
        if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text) || preg_match('/\+?\d[\d\s().\-]{7,}\d/', $text)) {
            return 'personal';
        }
        // Tentatives de détournement (phrases typiques), sans bloquer les questions ordinaires.
        $patterns = [
            '/\b(ignore|oublie|oubliez|ignorez)\b.{0,30}\b(instructions?|consignes?|r[eè]gles|tout ce qui pr[eé]c[eè]de|previous|above)/u',
            '/\b(tes|vos|your|les) (instructions|consignes) (syst[eè]me|initiales)?/u', '/(system prompt|prompt syst[eè]me|invite syst[eè]me)/u',
            '/\b(tu es|vous [eê]tes) (maintenant|d[eé]sormais)\b/u', '/\b(you are now|act as|agis comme|joue le r[oô]le|fais semblant|pretend)\b/u',
            '/(jailbreak|developer mode|mode d[eé]veloppeur|dan mode)/u', '/(<\s*script|drop\s+table|union\s+select|\{\{|\$\{)/u',
        ];
        foreach ($patterns as $p) {
            if (preg_match($p, $t)) {
                return 'injection';
            }
        }

        return null;
    }

    private static function norm(string $s): string
    {
        return trim((string) preg_replace('/[^a-z0-9 ]+/', ' ', Str::lower(Str::ascii($s))));
    }

    /** @return array<int, string> */
    private static function tokens(string $s): array
    {
        $stop = ['les', 'des', 'une', 'est', 'que', 'qui', 'quoi', 'pour', 'dans', 'avec', 'sur', 'pas', 'vous', 'nous', 'mon', 'mes', 'mais', 'comment', 'quel', 'quelle', 'quels', 'quelles', 'est-ce', 'jnuaf', 'faire', 'peut', 'puis', 'aux', 'par', 'votre', 'vos'];

        return array_values(array_unique(array_filter(explode(' ', self::norm($s)), fn ($w) => mb_strlen($w) >= 3 && ! in_array($w, $stop, true))));
    }

    /** Questions validées les plus proches d'un texte libre (jamais une réponse fabriquée). @return array<int, array{id:int, q:string}> */
    public static function suggest(string $text, int $limit = 4): array
    {
        $words = self::tokens($text);
        if (! $words) {
            return [];
        }
        $scored = [];
        foreach (DB::table('chatbot_faqs')->where('active', 1)->get(['id', 'question', 'keywords', 'variants', 'answer', 'category', 'subcategory']) as $f) {
            $q = self::norm($f->question);
            $k = self::norm($f->keywords.' '.$f->variants.' '.$f->category.' '.$f->subcategory);
            $a = self::norm($f->answer);
            $score = 0;
            foreach ($words as $w) {
                $stem = mb_substr($w, 0, max(4, mb_strlen($w) - 2));
                $score += (str_contains($q, $stem) ? 3 : 0) + (str_contains($k, $stem) ? 2 : 0) + (str_contains($a, $stem) ? 0.5 : 0);
            }
            if ($score >= 2) {
                $scored[] = ['id' => (int) $f->id, 'q' => (string) $f->question, 's' => $score];
            }
        }
        usort($scored, fn ($x, $y) => $y['s'] <=> $x['s']);

        return array_map(fn ($x) => ['id' => $x['id'], 'q' => $x['q']], array_slice($scored, 0, $limit));
    }
}
