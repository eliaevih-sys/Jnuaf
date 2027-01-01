<?php

namespace App\Console\Commands;

use App\Enums\ApplicationStatus;
use App\Enums\Profile;
use App\Enums\RegistrationStatus;
use App\Mail;
use App\Models\CommitteeApplication;
use App\Models\CommitteePoleProposal;
use App\Models\MemberCard;
use App\Models\NewsletterCampaign;
use App\Models\PartnerInquiry;
use App\Models\Post;
use App\Models\PostComment;
use App\Models\Registration;
use App\Models\Territory;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail as MailFacade;

/**
 * Envoie à une adresse de relecture un exemplaire de CHAQUE e-mail du site (personnes et données fictives,
 * rien n'est enregistré). L'objet de chaque e-mail commence par « [Exemple n/N · Nom] » pour s'y retrouver.
 */
class SendMailSamples extends Command
{
    protected $signature = 'mails:send-samples {--to= : Adresse de relecture} {--only= : Un seul e-mail (nom de la classe)} {--dry-run : Vérifie que chaque e-mail se construit, sans envoyer}';

    protected $description = 'Envoie un exemplaire de chaque e-mail du site à une adresse de relecture';

    /** @return array<string, array{0: string, 1: \Closure}> nom => [compte d'envoi, fabrique] */
    public static function samples(): array
    {
        $territory = Territory::where('is_active', true)->orderBy('position')->first() ?? new Territory(['city' => 'Abidjan', 'country' => "Côte d'Ivoire", 'code' => 'ABJ']);
        $reg = function (Profile $profile, RegistrationStatus $status) use ($territory): Registration {
            $r = new Registration;
            $r->forceFill(['id' => 999001, 'first_name' => 'Aïcha', 'last_name' => 'KONÉ', 'email' => 'exemple@jnuaf.org', 'phone' => '+225 07 00 00 00 00',
                'edition' => (string) config('jnuaf.edition'), 'profile' => $profile, 'status' => $status, 'territory_id' => $territory->id,
                'badge_code' => 'JNUAF27-ABJ-EXEMPL', 'qr_token' => str_repeat('x', 40), 'consent_data' => true, 'created_at' => now(),
                'topic' => 'L’IA au service de l’inclusion', 'expertise' => 'Data science']);
            $r->setRelation('territory', $territory);
            $r->setRelation('event', null);

            return $r;
        };
        $user = (new User)->forceFill(['id' => 999002, 'name' => 'Aïcha KONÉ', 'email' => 'exemple@jnuaf.org', 'password_expires_at' => now()->addDays(2)]);
        $app = (new CommitteeApplication)->forceFill(['id' => 999003, 'full_name' => 'Aïcha KONÉ', 'email' => 'exemple@jnuaf.org', 'phone' => '+225 07 00 00 00 00',
            'country' => "Côte d'Ivoire", 'pole' => 'Communication & Médias', 'assigned_pole' => 'Communication & Médias', 'status' => ApplicationStatus::Accepted,
            'territory_id' => $territory->id, 'created_at' => now()]);
        $inquiry = (new PartnerInquiry)->forceFill(['id' => 999004, 'organization' => 'Société Exemple', 'contact_name' => 'Aïcha KONÉ', 'email' => 'exemple@jnuaf.org',
            'country' => "Côte d'Ivoire", 'types' => ['sponsoring'], 'message' => 'Nous souhaitons soutenir la Tournée du Numérique.', 'created_at' => now()]);
        $post = (new Post)->forceFill(['id' => 999005, 'title' => 'Retour sur la JNUAF Paris 2026', 'slug' => 'retour-jnuaf-paris-2026']);
        $parent = (new PostComment)->forceFill(['id' => 999006, 'first_name' => 'Aïcha', 'last_name' => 'Koné', 'email' => 'exemple@jnuaf.org', 'body' => 'Très bel article, merci !', 'status' => 'approved']);
        $parent->setRelation('post', $post);
        $reply = (new PostComment)->forceFill(['id' => 999007, 'first_name' => 'Bureau de', 'last_name' => 'Pilotage', 'is_team' => true, 'body' => 'Merci Aïcha, à très bientôt !', 'status' => 'approved']);
        $proposal = (new CommitteePoleProposal)->forceFill(['id' => 999008, 'proposed_pole' => 'Partenariats & Sponsoring', 'expires_at' => now()->addDays(7)]);
        $card = MemberCard::whereNull('revoked_at')->latest('id')->first();
        $campaign = NewsletterCampaign::latest('id')->first();
        $tmp = fn () => 'https://jnuaf.org/me/public/exemple-de-lien';

        $list = [
            'RegistrationConfirmed' => ['default', fn () => new Mail\RegistrationConfirmed($reg(Profile::Participante, RegistrationStatus::Confirmed), 'jeton-exemple')],
            'RegistrationWaitlisted' => ['default', fn () => new Mail\RegistrationWaitlisted($reg(Profile::Participante, RegistrationStatus::Waitlisted), 'jeton-exemple')],
            'RegistrationUnderReview' => ['default', fn () => new Mail\RegistrationUnderReview($reg(Profile::Benevole, RegistrationStatus::Pending), 'jeton-exemple')],
            'RegistrationRejected' => ['default', fn () => new Mail\RegistrationRejected($reg(Profile::Mentor, RegistrationStatus::Rejected))],
            'EventReminder' => ['default', fn () => new Mail\EventReminder($reg(Profile::Participante, RegistrationStatus::Confirmed))],
            'AttestationAvailable' => ['default', fn () => new Mail\AttestationAvailable($reg(Profile::Participante, RegistrationStatus::Confirmed))],
            'ParticipantSpaceLinkMail' => ['default', fn () => new Mail\ParticipantSpaceLinkMail($reg(Profile::Participante, RegistrationStatus::Confirmed), $tmp())],
            'CommitteeApplicationReceived' => ['default', fn () => new Mail\CommitteeApplicationReceived($app)],
            'CommitteeApplicationDecision (acceptée)' => ['default', fn () => new Mail\CommitteeApplicationDecision($app, ApplicationStatus::Accepted)],
            'CommitteeApplicationDecision (refusée)' => ['default', fn () => new Mail\CommitteeApplicationDecision($app, ApplicationStatus::Rejected)],
            'CommitteePoleProposalMail' => ['default', fn () => new Mail\CommitteePoleProposalMail($app, $proposal, $tmp())],
            'PartnerInquiryReceived' => ['default', fn () => new Mail\PartnerInquiryReceived($inquiry)],
            'PartnerPortalMessage (invitation)' => ['default', fn () => new Mail\PartnerPortalMessage('Votre espace partenaire JNUAF', ['kind' => 'invitation'] + ['name' => 'Société Exemple', 'email' => 'exemple@jnuaf.org', 'url' => $tmp(), 'code' => '482915', 'valid_minutes' => 15, 'date' => now()->format('d/m/Y à H:i'), 'document' => 'Dossier de partenariat 2027.pdf', 'reason' => 'fin du partenariat', 'action' => 'consultation'])],
            'PartnerPortalMessage (code de connexion)' => ['default', fn () => new Mail\PartnerPortalMessage('Votre code de connexion JNUAF', ['kind' => 'code'] + ['name' => 'Société Exemple', 'email' => 'exemple@jnuaf.org', 'url' => $tmp(), 'code' => '482915', 'valid_minutes' => 15, 'date' => now()->format('d/m/Y à H:i'), 'document' => 'Dossier de partenariat 2027.pdf', 'reason' => 'fin du partenariat', 'action' => 'consultation'])],
            'PartnerPortalMessage (accès retiré)' => ['default', fn () => new Mail\PartnerPortalMessage('Accès à votre espace partenaire', ['kind' => 'partner_revoked'] + ['name' => 'Société Exemple', 'email' => 'exemple@jnuaf.org', 'url' => $tmp(), 'code' => '482915', 'valid_minutes' => 15, 'date' => now()->format('d/m/Y à H:i'), 'document' => 'Dossier de partenariat 2027.pdf', 'reason' => 'fin du partenariat', 'action' => 'consultation'])],
            'PartnerPortalMessage (alerte admin document)' => ['default', fn () => new Mail\PartnerPortalMessage('Espace partenaire : document consulté', ['kind' => 'admin_document'] + ['name' => 'Société Exemple', 'email' => 'exemple@jnuaf.org', 'url' => $tmp(), 'code' => '482915', 'valid_minutes' => 15, 'date' => now()->format('d/m/Y à H:i'), 'document' => 'Dossier de partenariat 2027.pdf', 'reason' => 'fin du partenariat', 'action' => 'consultation'])],
            'AccountCreated (invitation)' => ['default', fn () => new Mail\AccountCreated($user, $tmp())],
            'AccountCreated (réinitialisation)' => ['default', fn () => new Mail\AccountCreated($user, $tmp(), true)],
            'AccountLoginLinkMail' => ['default', fn () => new Mail\AccountLoginLinkMail($user, $tmp(), 15)],
            'TwoFactorCode' => ['default', fn () => new Mail\TwoFactorCode($user, '482915', 10, '102.89.10.4')],
            'NewDeviceLogin' => ['default', fn () => new Mail\NewDeviceLogin('Aïcha', 'Chrome sur Windows', '102.89.10.4', now())],
            'EmailChangeMail' => ['default', fn () => new Mail\EmailChangeMail('confirm', $user, 'ancienne@exemple.org', 'nouvelle@exemple.org', $tmp(), '102.89.10.4')],
            'TemporaryPasswordReminder' => ['default', fn () => new Mail\TemporaryPasswordReminder($user)],
            'AccountAudit' => ['default', fn () => new Mail\AccountAudit('Compte comité créé', ['Grade' => 'member', 'Périmètre' => 'ville Abidjan'], $user, '102.89.10.4')],
            'AdminAlert' => ['default', fn () => new Mail\AdminAlert('nouvelle candidature au comité', 'Aïcha KONÉ propose sa candidature au comité d’organisation.', ['Pôle' => 'Communication & Médias'], $tmp())],
            'AdminMessage' => ['default', fn () => new Mail\AdminMessage('Message du Bureau de Pilotage', "Bonjour,\n\nCeci est un exemple de message envoyé depuis la messagerie de l’administration.", 'Aïcha')],
            'PhotoRequestMail' => ['default', fn () => new Mail\PhotoRequestMail('Aïcha', $tmp(), 7)],
            'PhotoRejectedMail' => ['team', fn () => new Mail\PhotoRejectedMail('Aïcha', $tmp(), 7, 'la photo est floue')],
            'TeamConsentRequestMail' => ['default', fn () => new Mail\TeamConsentRequestMail('Aïcha', $tmp(), 7)],
            'LinkedinRequestMail' => ['default', fn () => new Mail\LinkedinRequestMail('Aïcha', $tmp(), 30)],
            // Lot 42 : accueil et audit de l'équipe.
            'TeamWelcome' => ['default', fn () => new Mail\TeamWelcome([['name' => 'Evih ELIA', 'email' => 'evihelia.dev@gmail.com']])],
            'TeamAuditReport' => ['default', fn () => new Mail\TeamAuditReport((new \App\Console\Commands\WelcomeTeam())->report())],
            // Lot 39 : automatisations et autorisation parentale.
            'EventDayBefore' => ['default', fn () => new Mail\EventDayBefore($reg(Profile::Participante, RegistrationStatus::Confirmed))],
            'SurveyInvite' => ['default', fn () => new Mail\SurveyInvite($reg(Profile::Participante, RegistrationStatus::Confirmed))],
            'ParentalConsentRequest' => ['default', fn () => new Mail\ParentalConsentRequest(tap($reg(Profile::Participante, RegistrationStatus::Pending), fn ($r) => $r->parent_name = "Marc Kouamé"), url('/autorisation-parentale/'.str_repeat('a', 48)))],
            'WeeklyReport' => ['default', fn () => new Mail\WeeklyReport(now()->subWeek()->format('d/m').' au '.now()->format('d/m/Y'), ['Inscriptions (7 jours)' => 12, 'Candidatures au comité' => 2, 'Visites du site (total)' => 425], ['inscriptions en étude' => [5, route('admin.registrations.index')]], ['Comment devenir mentor ?'], ['Orange CI (Côte d’Ivoire) · 02/12'])],
            'PhenixiaSummaryMail' => ['default', fn () => new Mail\PhenixiaSummaryMail('Aïcha', 'AB12CD34', 'Équipe JNUAF Afrique', [['who' => 'Vous', 'text' => 'Comment fonctionne le badge ?'], ['who' => 'PHENIXIA', 'text' => 'Votre badge PDF avec un QR code personnel est joint à l’e-mail de confirmation.'], ['who' => 'Info', 'text' => 'Réponse jugée pas utile.'], ['who' => 'Vous', 'text' => 'Je n’ai pas reçu mon badge.']])],
            'TeamMessage' => ['team', fn () => new Mail\TeamMessage('Message de l’équipe JNUAF', "Bonjour,\n\nCeci est un exemple de message d’équipe.")],
            'CommentReplyMail' => ['default', fn () => new Mail\CommentReplyMail($parent, $reply)],
        ];
        if ($card) {
            $list['MemberCardMessage'] = ['team', fn () => new Mail\MemberCardMessage($card, app(\App\Services\MemberCardService::class)->pdfFor($card), app(\App\Services\MemberCardService::class)->filename($card))];
        }
        if ($campaign) {
            $list['NewsletterMessage (dernière campagne, en test)'] = ['newsletter', fn () => new Mail\NewsletterMessage($campaign)];
        }

        return $list;
    }

    public function handle(): int
    {
        $to = (string) $this->option('to');
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->error('Indiquez l’adresse de relecture : --to=votre@adresse');

            return self::FAILURE;
        }
        $samples = self::samples();
        if ($only = $this->option('only')) {
            $samples = array_filter($samples, fn ($k) => str_starts_with($k, (string) $only), ARRAY_FILTER_USE_KEY);
        }
        $total = count($samples);
        $i = 0;
        $current = '';
        Event::listen(MessageSending::class, function (MessageSending $e) use (&$i, &$current, $total) {
            $e->message->subject('[Exemple '.$i.'/'.$total.' · '.$current.'] '.$e->message->getSubject());
        });
        $ok = 0;
        foreach ($samples as $name => [$mailer, $make]) {
            $i++;
            $current = $name;
            try {
                $make()->render(); // vérifie que le gabarit se construit (sur une copie : sinon les pièces jointes partent en double)
                $mail = $make();
                if (! $this->option('dry-run')) {
                    MailFacade::mailer($mailer === 'default' ? null : $mailer)->to($to)->send($mail);
                    usleep(500000);
                }
                $ok++;
                $this->line(sprintf(' ✓ %2d. %s', $i, $name));
            } catch (\Throwable $e) {
                $this->line(sprintf(' ✗ %2d. %s : %s', $i, $name, mb_substr($e->getMessage(), 0, 160)));
            }
        }
        $this->info(($this->option('dry-run') ? '[simulation] ' : '').$ok.' / '.$total.' e-mail(s) '.($this->option('dry-run') ? 'construits sans erreur.' : 'envoyés à '.$to.'.'));

        return $ok === $total ? self::SUCCESS : self::FAILURE;
    }
}
