<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Confirmed = 'confirmed';
    // Territoire complet : la personne attend qu'une place se libère (pas de badge).
    case Waitlisted = 'waitlisted';
    case Cancelled = 'cancelled';
    // Bénévole, mentor, intervenant·e : candidature étudiée par le Bureau de Pilotage (pas de badge avant validation).
    case Pending = 'pending';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'Confirmée',
            self::Waitlisted => 'Liste d\'attente',
            self::Cancelled => 'Annulée',
            self::Pending => 'Candidature en étude',
            self::Rejected => 'Candidature non retenue',
        };
    }
}
