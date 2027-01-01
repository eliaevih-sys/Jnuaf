<?php

namespace App\Console\Commands;

use App\Mail\TeamMessage;
use App\Models\CommitteeApplication;
use App\Models\User;
use App\Services\CommitteeInvitationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class InviteCommittee extends Command
{
    protected $signature = 'committee:invite {entries?* : Adresses, ou adresse=Prenom} {--type=membres : membres ou focal} {--relance : Relancer des personnes deja invitees il y a plus de 7 jours (sans adresse : toutes celles qui n ont ni candidature ni compte)} {--correction : Avec des adresses precises : renvoie le bon texte avec un mot d excuse, meme si l invitation est recente} {--dry-run : Simule sans envoyer}';

    protected $description = 'Envoie une invitation personnalisee a candidater au comite, avec les memes controles et limites que Grades du comite.';

    public function handle(CommitteeInvitationService $service): int
    {
        $type = (string) $this->option('type');
        if (! in_array($type, ['membres', 'focal'], true)) {
            $this->error('--type doit valoir membres ou focal.');
            return self::FAILURE;
        }

        $correction = (bool) $this->option('correction');
        $relance = (bool) $this->option('relance') || $correction;
        $names = [];
        $emails = [];
        foreach ((array) $this->argument('entries') as $entry) {
            [$mail, $name] = array_pad(explode('=', (string) $entry, 2), 2, '');
            $mail = mb_strtolower(trim($mail));
            if ($mail === '') {
                continue;
            }
            $emails[] = $mail;
            $names[$mail] = trim($name);
        }
        $emails = array_values(array_unique($emails));

        if (! $relance && ! $emails) {
            $this->error('Indiquez au moins une adresse (ou utilisez --relance).');
            return self::FAILURE;
        }
        if ($correction && ! $emails) {
            $this->error('--correction demande la liste precise des adresses concernees.');
            return self::FAILURE;
        }
        $typeGiven = $this->input->hasParameterOption('--type');
        $types = [];

        if ($relance) {
            // Relance : seulement des personnes déjà invitées, qui n'ont encore ni candidature ni compte.
            $rows = DB::table('committee_invitations')->get()->keyBy(fn ($r) => mb_strtolower((string) $r->email));
            $invited = $rows->keys()->all();
            $pool = $emails ?: $invited;
            $todo = [];
            foreach (array_values(array_unique($pool)) as $mail) {
                $names[$mail] ??= '';
                if (! in_array($mail, $invited, true)) {
                    $this->line(' - ignore : ' . $mail . ' (jamais invitee : relancez sans --relance)');
                } elseif (CommitteeApplication::whereRaw('LOWER(email) = ?', [$mail])->exists()) {
                    $this->line(' - ignore : ' . $mail . ' (a deja candidate)');
                } elseif (User::whereRaw('LOWER(email) = ?', [$mail])->exists()) {
                    $this->line(' - ignore : ' . $mail . ' (a deja un compte)');
                } elseif (! $correction && $rows[$mail]->sent_at && now()->subDays(7)->lt($rows[$mail]->sent_at)) {
                    $this->line(' - ignore : ' . $mail . ' (invitee ou relancee il y a moins de 7 jours)');
                } else {
                    $todo[] = $mail;
                    // Texte : celui de l'invitation d'origine, sauf --type explicite.
                    $types[$mail] = $typeGiven ? $type : ($rows[$mail]->type ?? $type);
                }
            }
        } else {
            $plan = $service->plan($emails);
            $todo = $plan['todo'];

            foreach ($plan['skipped'] as $mail => $why) {
                $this->line(' - ignore : ' . $mail . ' (' . $why . ')');
            }
        }

        if (! $todo) {
            $this->warn('Rien a envoyer.');
            return self::SUCCESS;
        }
        if (count($todo) > CommitteeInvitationService::MAX_BATCH) {
            $this->error('Pas plus de ' . CommitteeInvitationService::MAX_BATCH . ' adresses a la fois.');
            return self::FAILURE;
        }
        $recent = DB::table('committee_invitations')->where('sent_at', '>=', now()->subDay())->count();
        if ($recent + count($todo) > CommitteeInvitationService::MAX_PER_DAY) {
            $this->error('Limite de ' . CommitteeInvitationService::MAX_PER_DAY . ' invitations par 24 heures atteinte.');
            return self::FAILURE;
        }

        $link = url('/comite');
        foreach ($todo as $mail) {
            $this->line(($relance ? 'A relancer : ' : 'A envoyer : ') . $mail . ($names[$mail] !== '' ? ' (' . $names[$mail] . ')' : ''));
        }

        if ($this->option('dry-run')) {
            [$subject, $body] = $this->compose($types[$todo[0]] ?? $type, $names[$todo[0]], $link, $correction);
            $this->info('[simulation] Aucun e-mail envoye. Apercu pour ' . $todo[0] . ' (texte ' . ($types[$todo[0]] ?? $type) . ') :');
            $this->line('Objet : ' . $subject);
            $this->line($body);
            return self::SUCCESS;
        }

        $central = mb_strtolower(trim((string) config('jnuaf.notify_email')));
        $actorId = $central !== '' ? User::whereRaw('LOWER(email) = ?', [$central])->value('id') : null;

        $sent = 0;
        $failed = [];
        foreach ($todo as $mail) {
            $previous = null;
            try {
                if ($relance) {
                    $row = DB::table('committee_invitations')->whereRaw('LOWER(email) = ?', [$mail])->first();
                    $previous = $row->sent_at;
                    $id = $row->id;
                    DB::table('committee_invitations')->where('id', $id)->update(['sent_at' => now(), 'type' => $types[$mail] ?? $type, 'updated_at' => now()]);
                } else {
                    $id = DB::table('committee_invitations')->insertGetId([
                        'email' => $mail,
                        'invited_by' => $actorId,
                        'type' => $type,
                        'sent_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            } catch (\Throwable $e) {
                $failed[] = $mail . ' (enregistrement impossible : ' . $e->getMessage() . ')';
                continue;
            }
            try {
                [$subject, $body] = $this->compose($types[$mail] ?? $type, $names[$mail], $link, $correction);
                Mail::mailer('team')->to($mail)->send(new TeamMessage($subject, $body));
                $sent++;
            } catch (\Throwable $e) {
                report($e);
                if ($relance) {
                    DB::table('committee_invitations')->where('id', $id)->update(['sent_at' => $previous]);
                } else {
                    DB::table('committee_invitations')->where('id', $id)->delete();
                }
                $failed[] = $mail . ' (echec de l envoi)';
            }
            usleep(300000);
        }

        $this->info($sent . ' ' . ($relance ? 'relance(s)' : 'invitation(s)') . ' envoyee(s) sur ' . count($todo) . '.');
        foreach ($failed as $f) {
            $this->error(' - echec : ' . $f);
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function compose(string $type, string $name, string $link, bool $correction = false): array
    {
        [$subject, $body] = $this->composeBase($type, $name, $link);

        if (! $correction) {
            return [$subject, $body];
        }

        // Mot d'excuse : un message précédent ne correspondait pas à la situation de la personne.
        $hello = $name !== '' ? 'Bonjour ' . $name . ',' : 'Bonjour,';
        $apology = "Vous avez pu recevoir de notre part un message qui ne correspondait pas à votre situation. Merci de ne pas en tenir compte et veuillez nous excuser pour ce désagrément : voici le bon message.";

        return ['Correction : ' . $subject, $hello . "\n\n" . $apology . "\n\n" . substr($body, strlen($hello) + 2)];
    }

    private function composeBase(string $type, string $name, string $link): array
    {
        $hello = $name !== '' ? 'Bonjour ' . $name . ',' : 'Bonjour,';

        $rgpd = "Vos données sont utilisées uniquement par le Bureau de Pilotage de la JNUAF pour %s et organiser la « Tournée du Numérique au Féminin 2026-2027 ». Elles sont conservées de manière sécurisée et ne sont jamais vendues ni cédées à des tiers. Vous disposez d'un droit d'accès, de rectification et de suppression : jnuaforg@gmail.com ou support@jnuaf.org.";

        if ($type === 'focal') {
            $subject = "Votre candidature Point Focal JNUAF : une dernière étape sur notre site";
            $body = $hello . "\n\n"
                . "En juillet dernier, vous avez candidaté au poste de Point Focal de la JNUAF via notre formulaire, et nous vous remercions de votre intérêt. Depuis, la JNUAF s'est digitalisée : les candidatures et les équipes sont désormais centralisées sur notre site.\n\n"
                . "Pour que votre dossier soit examiné par le Bureau de Pilotage, merci de le confirmer sur le formulaire ci-dessous (environ cinq minutes). Vous y retrouverez les mêmes informations (ville, parcours, motivation). Prévoyez un CV et une lettre de motivation au format PDF (quelques lignes suffisent), ainsi qu'une photo, qui servira à votre carte de membre et à la présentation de l'équipe sur le site :\n\n"
                . $link . "\n\n"
                . sprintf($rgpd, "étudier votre candidature") . "\n\n"
                . "Cordialement,\nLe Bureau de Pilotage de la JNUAF";

            return [$subject, $body];
        }

        $subject = "Complétez votre fiche de membre du comité d'organisation JNUAF";
        $body = $hello . "\n\n"
            . "Vous faites déjà partie de l'aventure JNUAF et nous vous en remercions. Pour accompagner la croissance de l'association, la JNUAF se digitalise : les équipes, les villes et les pôles du comité d'organisation sont désormais gérés sur notre site, avec une page Équipe, une carte de membre et un espace d'échange réservé aux membres.\n\n"
            . "Vous n'avez pas à postuler à nouveau : nous avons simplement besoin que vous renseigniez quelques informations pour créer votre fiche (identité, ville, pôle, CV et lettre de motivation au format PDF, quelques lignes suffisent, photo, et votre accord pour l'affichage sur la page Équipe). Cela prend environ cinq minutes :\n\n"
            . $link . "\n\n"
            . "Une fois votre fiche validée par le Bureau de Pilotage, vous recevrez votre accès membre par e-mail.\n\n"
            . sprintf($rgpd, "gérer le comité d'organisation") . "\n\n"
            . "Merci d'avance,\nLe Bureau de Pilotage de la JNUAF";

        return [$subject, $body];
    }
}
