<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Texte réellement rédigé : au moins N lettres, pas seulement des espaces, points ou symboles répétés. */
class MeaningfulText implements ValidationRule
{
    public function __construct(private int $minLetters = 2) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $v = trim((string) $value);
        if ($v === '') {
            return;
        }
        $letters = preg_match_all('/\\p{L}/u', $v);
        $distinct = count(array_unique(preg_split('//u', mb_strtolower(preg_replace('/[^\\p{L}]/u', '', $v)), -1, PREG_SPLIT_NO_EMPTY)));
        if ($letters < $this->minLetters || ($letters >= 4 && $distinct < 2)) {
            $fail('Le champ :attribute doit contenir un vrai texte.');
        }
    }
}
