<?php

namespace App\Console\Commands;

use App\Mail\LetterMail;
use App\Models\Letter;
use App\Models\User;
use App\Support\LetterPdf;
use App\Support\LetterTemplates;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Envoie à une adresse de test un exemplaire de CHAQUE courrier (toutes les invitations, toutes les demandes)
 * pour chaque pays, avec des destinataires fictifs. Rien n'est enregistré. --dry-run : vérifie sans envoyer.
 */
class SendLetterSamples extends Command
{
    protected $signature = 'letters:send-samples {--to= : Adresse qui reçoit les exemplaires} {--country= : Un seul pays (sinon tous)} {--dry-run}';

    protected $description = 'Envoie un exemplaire de chaque type de courrier, pour chaque pays, à une adresse de test';

    /** @return array<int, array<string, mixed>> */
    public static function samples(): array
    {
        $base = ['civility' => 'Madame', 'recipient_name' => 'Aïcha KONÉ', 'recipient_title' => 'Directrice RSE', 'recipient_org' => 'Société Exemple', 'topic' => null, 'amount' => null];

        return [
            ['kind' => 'invitation', 'audience' => 'entreprise'] + $base,
            ['kind' => 'invitation', 'audience' => 'institution', 'civility' => 'Monsieur', 'recipient_name' => 'Jean-Marc YAO', 'recipient_title' => 'Maire de la commune', 'recipient_org' => 'Mairie Exemple', 'salutation' => 'Monsieur le Maire'] + $base,
            ['kind' => 'invitation', 'audience' => 'ecole', 'recipient_title' => 'Directrice des études', 'recipient_org' => 'École d’ingénieurs Exemple'] + $base,
            ['kind' => 'invitation', 'audience' => 'personnalite', 'recipient_title' => 'Ministre de l’Économie numérique', 'recipient_org' => null, 'salutation' => 'Madame la Ministre'] + $base,
            ['kind' => 'invitation', 'audience' => 'intervenant', 'recipient_title' => 'Ingénieure cybersécurité', 'topic' => 'Cybersécurité : un métier d’avenir pour les femmes'] + $base,
            ['kind' => 'invitation', 'audience' => 'personne', 'recipient_title' => null, 'recipient_org' => null] + $base,
            ['kind' => 'demande', 'request_type' => 'partenariat', 'audience' => 'entreprise'] + $base,
            ['kind' => 'demande', 'request_type' => 'financement', 'audience' => 'institution', 'recipient_org' => 'Fondation Exemple', 'amount' => '1 000 000 FCFA (ou 1 500 €)'] + $base,
            ['kind' => 'demande', 'request_type' => 'sponsoring', 'audience' => 'entreprise', 'amount' => '5 000 €'] + $base,
            ['kind' => 'demande', 'request_type' => 'mecenat', 'audience' => 'entreprise'] + $base,
            ['kind' => 'demande', 'request_type' => 'parrainage', 'audience' => 'institution', 'civility' => 'Monsieur', 'recipient_name' => 'Paul MARTIN', 'recipient_title' => 'Directeur général', 'recipient_org' => 'Groupe Exemple', 'salutation' => 'Monsieur le Directeur général'] + $base,
            ['kind' => 'demande', 'request_type' => 'intervention', 'audience' => 'intervenant', 'topic' => 'L’IA au service de l’inclusion'] + $base,
        ];
    }

    public static function build(array $s, string $country): Letter
    {
        $author = new User(['name' => 'Maimouna TALL']);
        $texts = LetterTemplates::draft($s, $country, $author);
        $letter = new Letter($texts + [
            'country' => $country, 'kind' => $s['kind'], 'audience' => $s['audience'], 'request_type' => $s['request_type'] ?? null,
            'civility' => $s['civility'], 'recipient_name' => $s['recipient_name'], 'recipient_title' => $s['recipient_title'], 'recipient_org' => $s['recipient_org'],
            'recipient_email' => 'exemple@jnuaf.org', 'topic' => $s['topic'], 'amount' => $s['amount'],
        ]);
        if (! empty($s['salutation'])) {
            $letter->salutation = $s['salutation'];
        }
        $letter->setRelation('author', $author);

        return $letter;
    }

    public function handle(): int
    {
        $to = (string) $this->option('to');
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->error('Indiquez l’adresse de test : --to=votre@adresse');

            return self::FAILURE;
        }
        $countries = $this->option('country') ? [(string) $this->option('country')] : array_keys((array) config('jnuaf.letters.signatories'));
        $n = 0;
        foreach ($countries as $country) {
            foreach (self::samples() as $s) {
                $letter = self::build($s, $country);
                $letter->subject = '[Exemple '.$country.'] '.$letter->subject;
                $pdf = LetterPdf::render($letter);
                $n++;
                $this->line(sprintf('%2d. %-15s %s', $n, $country, $letter->subject));
                if ($this->option('dry-run')) {
                    continue;
                }
                Mail::mailer('team')->to($to)->send(new LetterMail($letter, $pdf, LetterTemplates::signature($letter->author, $country)));
                usleep(400000); // espace les envois (boîte team@ partagée)
            }
        }
        $this->info(($this->option('dry-run') ? '[simulation] ' : '').$n.' exemplaire(s) '.($this->option('dry-run') ? 'prêts' : 'envoyés à '.$to).'.');

        return self::SUCCESS;
    }
}
