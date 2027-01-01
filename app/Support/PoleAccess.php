<?php

namespace App\Support;

use App\Models\CommitteeApplication;
use App\Models\User;

/**
 * Accès aux outils d'un pôle, toujours limité au pays du membre (cloisonnement strict entre pays).
 * Un admin du Bureau de Pilotage voit tout ; un membre ne voit que son pôle et son pays.
 */
class PoleAccess
{
    public const PARTNERSHIPS = 'partenariat';

    private static array $cache = [];

    public static function application(User $user): ?CommitteeApplication
    {
        if (! $user->committee_application_id) {
            return null;
        }

        return self::$cache['app'.$user->id] ??= CommitteeApplication::find($user->committee_application_id);
    }

    /** Pôle du membre (pôle attribué, sinon pôle choisi, sinon pôle d'équipe). */
    public static function pole(User $user): string
    {
        $app = self::application($user);

        return (string) ($app?->assigned_pole ?: $app?->pole ?: $user->team_pole ?: '');
    }

    public static function inPole(User $user, string $needle): bool
    {
        return $user->isAdmin() || str_contains(mb_strtolower(self::pole($user)), $needle);
    }

    /** Responsable : peut valider et envoyer (admin, responsable de pôle, Bureau, responsable pays). */
    public static function isLead(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        $grade = (string) (self::application($user)?->grade ?? '');

        return in_array($grade, ['pole_lead', 'bureau', 'country_lead'], true);
    }

    /** Pays du membre (null = tous, réservé aux admins). Un membre sans pays n'a accès à rien. */
    public static function country(User $user): ?string
    {
        if ($user->isAdmin()) {
            return null;
        }

        return $user->territory?->country ?: (self::application($user)?->country ?: '');
    }

    /** Clé du pôle du membre (partenariats, communication, programmes…), ou null. */
    public static function poleKey(User $user): ?string
    {
        $pole = mb_strtolower(self::pole($user));
        if ($pole === '') {
            return null;
        }
        foreach ((array) config('jnuaf_poles.poles') as $key => $def) {
            foreach ($def['match'] as $word) {
                if (str_contains($pole, $word)) {
                    return $key;
                }
            }
        }

        return null;
    }

    /** Peut voir et faire avancer le tableau d'un pôle dans un pays. */
    public static function canWorkOn(User $user, string $pole, string $country): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        if (self::country($user) !== $country) {
            return false; // cloisonnement strict entre pays
        }

        return self::poleKey($user) === $pole || $user->canCoordinate();
    }
}
