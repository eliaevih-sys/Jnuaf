<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Nom ou prénom réel : lettres (accents compris), espaces, apostrophes, tirets et points ; au moins 2 lettres. */
class PersonName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $v = trim((string) $value);
        if ($v === '') {
            return; // « required » s'en charge
        }
        if (! preg_match("/^[\\p{L}\\p{M}][\\p{L}\\p{M}'’ .\\-]*$/u", $v) || preg_match_all('/\\p{L}/u', $v) < 2 || preg_match('/(.)\\1{3,}/u', $v)) {
            $fail('Indiquez un vrai :attribute (lettres uniquement, au moins 2).');
        }
    }
}
