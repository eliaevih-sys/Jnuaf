<?php

namespace App\Support;

use App\Models\CommitteeApplication;
use App\Models\Territory;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Règles d'affichage de la page Équipe, pilotées depuis « Grades du comité » :
 *   1. Comité de direction (grade « Comité de direction » : présidences) ;
 *   2. Responsables pays & villes (grades « Responsable pays » / « Responsable ville », points focaux) :
 *      ce rôle prime sur le pôle ;
 *   3. puis chaque pôle, dans l'ordre de l'organigramme : un responsable (« Responsable <pôle> »), puis les membres.
 * Sous chaque nom : la fonction, puis « Pays · Ville » (ou le pays seul si la ville n'est pas renseignée).
 * Les droits d'administration n'entrent jamais en compte : seul le grade décide de l'affichage.
 */
class TeamDirectory
{
    public const DIRECTION = 'Comité de direction';

    public const TERRITORIES = 'Responsables pays & villes';

    public const UNASSIGNED = 'Comité d’organisation';

    /** Grades et libellés (administration et page publique). */
    public const GRADES = [
        'bureau' => 'Comité de direction',
        'country_lead' => 'Responsable pays',
        'city_colead' => 'Responsable ville',
        'pole_lead' => 'Responsable de pôle',
        'member' => 'Membre',
    ];

    /** Libellés des pôles, dans l'ordre de l'organigramme. */
    public static function poles(): array
    {
        return array_values(array_column((array) config('jnuaf_poles.poles'), 'label'));
    }

    /** Pôle du référentiel reconnu dans un texte libre ; null si aucun. */
    public static function poleLabel(?string $raw): ?string
    {
        $l = mb_strtolower(trim((string) $raw));
        if ($l === '') {
            return null;
        }
        foreach ((array) config('jnuaf_poles.poles') as $def) {
            if (mb_strtolower($def['label']) === $l) {
                return $def['label'];
            }
        }
        foreach ((array) config('jnuaf_poles.poles') as $def) {
            foreach ($def['match'] as $w) {
                if ($w !== '' && str_contains($l, $w)) {
                    return $def['label'];
                }
            }
        }

        return null;
    }

    /** « Programmes (pédagogie, mentorat, événementiel) » → « Programmes ». */
    public static function shortPole(string $label): string
    {
        return trim((string) preg_replace('/\s*\(.*\)\s*$/u', '', $label));
    }

    private static function isFocalPoint(?string $raw): bool
    {
        $l = mb_strtolower((string) $raw);

        return str_contains($l, 'point focal') || str_contains($l, 'délégation') || str_contains($l, 'delegation');
    }

    /** Grade affiché d'un compte sans candidature : celui choisi dans « Grades du comité », sinon déduit. */
    public static function accountGrade(User $u): string
    {
        if (isset(self::GRADES[(string) $u->team_grade])) {
            return (string) $u->team_grade;
        }
        $text = mb_strtolower(trim((string) $u->team_pole));
        if (self::poleLabel($u->team_pole_group ?: $u->team_pole) !== null) {
            return str_starts_with($text, 'responsable') ? 'pole_lead' : 'member';
        }
        if ($u->isAdmin() || ! $u->territory_id) {
            return 'bureau';
        }

        return $u->canCoordinate() ? 'city_colead' : 'member';
    }

    /** @param  Collection<int, Territory>  $territories  indexées par id */
    public static function forApplication(CommitteeApplication $a, ?User $linked, Collection $territories): array
    {
        $rawPole = (string) ($a->assigned_pole ?: $a->pole);

        return self::make(
            grade: (string) ($a->grade ?: 'member'),
            pole: self::poleLabel($rawPole),
            focal: self::isFocalPoint($rawPole),
            title: $linked?->team_pole,
            territory: $a->territory_id ? $territories->get($a->territory_id) : null,
            country: (string) ($linked?->team_country ?: $a->country),
        );
    }

    /** @param  Collection<int, Territory>  $territories  indexées par id */
    public static function forAccount(User $u, Collection $territories): array
    {
        return self::make(
            grade: self::accountGrade($u),
            pole: self::poleLabel($u->team_pole_group ?: $u->team_pole),
            focal: self::isFocalPoint($u->team_pole_group ?: $u->team_pole),
            title: $u->team_pole,
            territory: $u->territory_id ? $territories->get($u->territory_id) : null,
            country: (string) $u->team_country,
        );
    }

    private static function make(string $grade, ?string $pole, bool $focal, ?string $title, ?Territory $territory, string $country): array
    {
        $country = $territory?->country ?: trim($country);
        $scope = $territory ? $country.' · '.$territory->city : $country;
        $title = trim((string) $title);

        if ($grade === 'bureau') {
            $t = mb_strtolower($title);
            $rank = str_contains($t, 'vice') ? 1 : (str_contains($t, 'présid') || str_contains($t, 'presid') ? 0 : 2);

            return ['group' => self::DIRECTION, 'role' => $title !== '' ? $title : self::DIRECTION, 'scope' => $scope, 'sort' => $rank.'|', 'grade' => $grade];
        }
        if (in_array($grade, ['country_lead', 'city_colead'], true) || $focal) {
            $role = match ($grade) {
                'country_lead' => 'Responsable pays',
                'city_colead' => 'Responsable ville',
                default => 'Point focal',
            };
            $rank = match ($grade) { 'country_lead' => 0, 'city_colead' => 1, default => 2 };

            return ['group' => self::TERRITORIES, 'role' => $role, 'scope' => $scope, 'sort' => mb_strtolower($country).'|'.$rank, 'grade' => $grade];
        }
        $group = $pole ?? self::UNASSIGNED;
        $lead = $grade === 'pole_lead';

        return [
            'group' => $group,
            'role' => $lead ? ($pole ? 'Responsable '.self::shortPole($pole) : 'Responsable') : 'Membre',
            'scope' => $scope,
            'sort' => ($lead ? 0 : 5).'|',
            'grade' => $grade,
        ];
    }

    /** Ordre des sections de la page. */
    public static function order(): array
    {
        return array_merge([self::DIRECTION, self::TERRITORIES], self::poles(), [self::UNASSIGNED]);
    }

    /** Trie et regroupe les fiches (chacune contient au moins group, sort, name). */
    public static function group(array $people): array
    {
        $order = self::order();
        usort($people, function ($a, $b) use ($order) {
            $ga = array_search($a['group'], $order, true);
            $gb = array_search($b['group'], $order, true);

            return [$ga === false ? 99 : $ga, $a['group'], $a['sort'], mb_strtolower($a['name'])]
                <=> [$gb === false ? 99 : $gb, $b['group'], $b['sort'], mb_strtolower($b['name'])];
        });
        $groups = [];
        foreach ($people as $p) {
            $groups[$p['group']][] = $p;
        }

        return $groups;
    }
}
