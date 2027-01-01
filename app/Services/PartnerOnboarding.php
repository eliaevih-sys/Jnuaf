<?php

namespace App\Services;

use App\Models\PartnerInquiry;
use App\Models\PartnerShare;
use Illuminate\Support\Str;

/**
 * Partenariat signé : ouverture automatique de l'espace partenaire (s'il n'existe pas déjà) et envoi de
 * l'invitation. Dans son espace, le partenaire dépose son logo ; le Bureau le publie en un clic dans
 * « Ils nous soutiennent ». Aucune étape ne reste en attente sans que quelqu'un en soit averti.
 */
class PartnerOnboarding
{
    public function __construct(private PartnerPortalService $portal) {}

    public function signed(PartnerInquiry $inquiry): ?PartnerShare
    {
        $email = mb_strtolower(trim((string) $inquiry->email));
        if ($email === '') {
            return null;
        }
        $share = PartnerShare::whereRaw('lower(email) = ?', [$email])->where('status', 'active')->where('expires_at', '>', now())->first();
        if ($share) {
            if (! $share->invited_at) {
                $this->invite($share); // espace créé mais jamais envoyé : on l'envoie maintenant
            }

            return $share;
        }
        $share = PartnerShare::forceCreate([
            'name' => (string) ($inquiry->organization ?: $inquiry->contact_name),
            'email' => $email,
            'token_hash' => hash('sha256', Str::random(64)),
            'generation' => 0,
            'status' => 'active',
            'expires_at' => now()->addYear(),
        ]);
        $this->invite($share);

        return $share;
    }

    private function invite(PartnerShare $share): void
    {
        try {
            $this->portal->sendInvitation($share);
        } catch (\Throwable $e) {
            report($e);
            $this->portal->admins('partner_onboarding_'.$share->id, 'Espace partenaire à envoyer : '.$share->name,
                "L'espace partenaire de {$share->name} est prêt, mais l'invitation n'a pas pu partir automatiquement (".mb_substr($e->getMessage(), 0, 200).") : envoyez-la depuis l'admin (Documents partenaires → Espaces).");
        }
    }
}
