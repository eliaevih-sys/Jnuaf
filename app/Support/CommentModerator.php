<?php

namespace App\Support;

/**
 * Analyse automatique d'un commentaire : grossièretés, insultes, propos violents, liens et majuscules abusives.
 * Retourne null si le texte est sain, sinon la raison de la mise en attente.
 */
class CommentModerator
{
    /** Racines de mots (français et anglais), comparées sans accents ni ponctuation. */
    private const BANNED = [
        'connard', 'connasse', 'salope', 'salaud', 'pute', 'putain', 'encule', 'enculer', 'nique', 'niquer', 'ntm', 'fdp',
        'batard', 'batarde', 'merde', 'bouffon', 'abruti', 'debile', 'cretin', 'pd', 'pede', 'tapette', 'gouine', 'negro', 'negre',
        'bougnoul', 'youpin', 'sale noir', 'sale arabe', 'grosse vache', 'ta gueule', 'ferme ta gueule', 'va crever', 'creve',
        'je vais te tuer', 'on va te tuer', 'tuer', 'egorger', 'decapiter', 'viol', 'violer', 'bombe', 'terroriste',
        'fuck', 'fucking', 'shit', 'bitch', 'asshole', 'bastard', 'cunt', 'dick', 'nigger', 'whore', 'kill you', 'slut',
        'porn', 'porno', 'sexe gratuit', 'casino', 'viagra', 'crypto gratuit',
    ];

    public static function check(string $text): ?string
    {
        $norm = ' '.self::normalize($text).' ';
        foreach (self::BANNED as $w) {
            if (str_contains($norm, ' '.$w.' ')) {
                return 'Vocabulaire à vérifier (« '.$w.' »)';
            }
        }
        if (preg_match_all('#https?://|www\.#i', $text) > 0) {
            return 'Contient un lien';
        }
        $letters = preg_replace('/[^\p{L}]/u', '', $text);
        if (mb_strlen($letters) > 20 && mb_strtoupper($letters) === $letters) {
            return 'Écrit entièrement en majuscules';
        }
        if (preg_match('/(.)\1{7,}/u', $text)) {
            return 'Caractères répétés';
        }

        return null;
    }

    private static function normalize(string $text): string
    {
        $t = mb_strtolower($text);
        $t = strtr($t, ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '@' => 'a', '$' => 's']);
        $t = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $t) ?: $t;
        $t = preg_replace('/[^a-z ]+/', ' ', $t);

        return preg_replace('/\s+/', ' ', $t);
    }
}
