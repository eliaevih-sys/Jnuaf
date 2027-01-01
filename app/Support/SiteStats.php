<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Chiffres affichés sur le site public (compteur de visites, chiffres clés, contacts par zone). */
class SiteStats
{
    public static function visits(): int
    {
        return (int) Cache::remember('site_visits_total', 60, function () {
            try {
                return Schema::hasTable('site_visits') ? (int) DB::table('site_visits')->sum('views') : 0;
            } catch (\Throwable) {
                return 0;
            }
        });
    }

    /** Une page publique vient d'être ouverte. */
    public static function hit(): void
    {
        try {
            $day = now()->toDateString();
            if (DB::table('site_visits')->where('day', $day)->increment('views') === 0) {
                DB::table('site_visits')->insertOrIgnore(['day' => $day, 'views' => 1]);
            }
        } catch (\Throwable) {
            // Le compteur ne doit jamais empêcher l'affichage d'une page.
        }
    }

    /** @return array<string, int> */
    public static function figures(): array
    {
        return Cache::remember('site_figures', 600, function () {
            $count = function (string $table, ?callable $scope = null): int {
                try {
                    $q = DB::table($table);
                    if ($scope) {
                        $scope($q);
                    }

                    return (int) $q->count();
                } catch (\Throwable) {
                    return 0;
                }
            };

            return [
                'inscrites' => $count('registrations'),
                'villes' => $count('territories', fn ($q) => $q->where('is_active', true)),
                'partenaires' => $count('sponsor_logos', fn ($q) => $q->where('is_active', true)),
                'comite' => $count('committee_applications', fn ($q) => $q->where('status', 'accepted')),
            ];
        });
    }

    /**
     * Contacts partenariats par zone : la présidence JNUAF Afrique et Europe.
     * Le nom n'apparaît que si la personne a accepté l'affichage public (page Équipe).
     *
     * @return array<int, array{zone: string, role: string, name: ?string, phone: ?string, tel: ?string}>
     */
    public static function zoneContacts(): array
    {
        $phones = (array) config('jnuaf.contacts', []);
        $zones = [
            ['zone' => 'Afrique', 'match' => 'afrique', 'phone' => $phones['ci']['phone'] ?? null],
            ['zone' => 'Europe', 'match' => 'europe', 'phone' => $phones['fr']['phone'] ?? null],
        ];

        return array_map(function (array $z) {
            $user = null;
            try {
                $user = User::whereNull('suspended_at')->whereNull('anonymized_at')
                    ->whereRaw('LOWER(team_pole) LIKE ?', ['%président%'.$z['match'].'%'])
                    ->first();
            } catch (\Throwable) {
            }

            return [
                'zone' => $z['zone'],
                'role' => $user?->team_pole ?: 'Présidence JNUAF '.$z['zone'],
                'name' => $user && $user->team_public_consent_at ? $user->name : null,
                'phone' => $z['phone'],
                'tel' => $z['phone'] ? preg_replace('/[^\d+]/', '', $z['phone']) : null,
            ];
        }, $zones);
    }
}
