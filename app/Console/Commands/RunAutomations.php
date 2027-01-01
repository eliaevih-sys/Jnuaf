<?php

namespace App\Console\Commands;

use App\Enums\RegistrationStatus;
use App\Mail\EventDayBefore;
use App\Mail\SurveyInvite;
use App\Mail\WeeklyReport;
use App\Models\Registration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Lot 39 : automatisations (chaque action est réglable dans Admin → Paramètres → « Automatisations »).
 *   jnuaf:auto day-before   e-mail pratique la veille de l'événement (une seule fois par inscription)
 *   jnuaf:auto attestations attestations aux personnes pointées, le lendemain de l'événement
 *   jnuaf:auto survey       questionnaire de satisfaction, 2 jours après l'événement
 *   jnuaf:auto weekly       rapport du lundi au Gmail central
 */
class RunAutomations extends Command
{
    protected $signature = 'jnuaf:auto {task : day-before|attestations|survey|weekly} {--dry : affiche sans envoyer}';

    protected $description = 'Automatisations JNUAF (veille, attestations, satisfaction, rapport du lundi)';

    public function handle(): int
    {
        $task = (string) $this->argument('task');
        if (! config('jnuaf.auto.'.str_replace('-', '_', $task), true)) {
            $this->line('Automatisation « '.$task.' » désactivée dans les Paramètres.');

            return self::SUCCESS;
        }

        return match ($task) {
            'day-before' => $this->dayBefore(),
            'attestations' => $this->call('jnuaf:send-attestations'),
            'survey' => $this->survey(),
            'weekly' => $this->weekly(),
            default => self::INVALID,
        };
    }

    /** Inscriptions confirmées dont l'événement a lieu le jour indiqué (événement dédié, ou date de l'édition). */
    private function forDay(\Illuminate\Support\Carbon $day)
    {
        return Registration::with(['event', 'territory'])->where('status', RegistrationStatus::Confirmed)->get()
            ->filter(fn (Registration $r) => $r->eventDate()->isSameDay($day));
    }

    private function dayBefore(): int
    {
        $sent = 0;
        foreach ($this->forDay(now()->addDay())->whereNull('day_before_sent_at') as $r) {
            if (! $this->option('dry')) {
                try {
                    Mail::to($r->email)->send(new EventDayBefore($r));
                    $r->forceFill(['day_before_sent_at' => now()])->save();
                } catch (\Throwable $e) {
                    report($e);
                    continue;
                }
            }
            $sent++;
        }
        $this->info($sent.' e-mail(s) « c’est demain » envoyé(s).');

        return self::SUCCESS;
    }

    private function survey(): int
    {
        $sent = 0;
        foreach ($this->forDay(now()->subDays(2))->whereNotNull('checked_in_at')->whereNull('survey_sent_at') as $r) {
            if (! $this->option('dry')) {
                try {
                    Mail::to($r->email)->send(new SurveyInvite($r));
                    $r->forceFill(['survey_sent_at' => now()])->save();
                } catch (\Throwable $e) {
                    report($e);
                    continue;
                }
            }
            $sent++;
        }
        $this->info($sent.' questionnaire(s) envoyé(s).');

        return self::SUCCESS;
    }

    private function weekly(): int
    {
        $from = now()->subWeek()->startOfDay();
        $count = fn (string $table, ?callable $q = null) => (function () use ($table, $q, $from) {
            try {
                $b = DB::table($table)->where('created_at', '>=', $from);

                return (int) ($q ? $q($b) : $b)->count();
            } catch (\Throwable) {
                return 0;
            }
        })();
        $figures = [
            'Inscriptions (7 jours)' => $count('registrations'),
            'Candidatures bénévole / mentor / intervenant(e)' => $count('registrations', fn ($b) => $b->whereIn('profile', ['benevole', 'mentor', 'intervenante'])),
            'Candidatures au comité' => $count('committee_applications'),
            'Demandes de partenariat' => $count('partner_inquiries'),
            'Demandes d’intervention' => $count('intervention_requests'),
            'Nouveaux abonnés newsletter' => $count('newsletters'),
            'Conversations PHENIXIA' => $count('chatbot_conversations'),
            'Visites du site (total)' => \App\Support\SiteStats::visits(),
        ];
        $todo = array_filter([
            'inscriptions en étude' => [DB::table('registrations')->where('status', 'pending')->count(), route('admin.registrations.index', ['status' => 'pending'])],
            'candidatures comité à traiter' => [(int) DB::table('committee_applications')->whereIn('status', ['new', 'reviewing'])->count(), route('admin.committee.index')],
            'demandes de partenariat sans réponse' => [(int) DB::table('partner_inquiries')->where('status', 'new')->count(), route('admin.partners.index')],
            'demandes d’intervention nouvelles' => [$this->safeCount('intervention_requests', 'status', 'new'), route('admin.interventions.index')],
        ], fn ($v) => $v[0] > 0);
        $questions = [];
        try {
            $questions = DB::table('chatbot_unanswered')->where('status', 'open')->where('last_seen_at', '>=', $from)->orderByDesc('occurrences')->limit(10)->pluck('sample')->all();
        } catch (\Throwable) {
        }
        $prospects = [];
        try {
            $prospects = DB::table('prospects')->whereNotNull('next_action_on')->where('next_action_on', '<=', now()->addDays(7)->toDateString())
                ->orderBy('next_action_on')->limit(15)->get(['company', 'country', 'next_action_on'])
                ->map(fn ($p) => $p->company.' ('.$p->country.') · '.\Illuminate\Support\Carbon::parse($p->next_action_on)->format('d/m'))->all();
        } catch (\Throwable) {
        }
        $period = $from->format('d/m').' au '.now()->format('d/m/Y');
        if (! $this->option('dry')) {
            Mail::to((string) config('jnuaf.notify_email'))->send(new WeeklyReport($period, $figures, $todo, $questions, $prospects));
        }
        $this->info(($this->option('dry') ? 'Rapport de la semaine prêt (test, rien envoyé)' : 'Rapport de la semaine envoyé').' ('.$period.').');

        return self::SUCCESS;
    }

    private function safeCount(string $table, string $col, string $val): int
    {
        try {
            return (int) DB::table($table)->where($col, $val)->count();
        } catch (\Throwable) {
            return 0;
        }
    }
}
