<?php

namespace App\Http\Controllers;

use App\Mail\AdminAlert;
use App\Mail\PhenixiaSummaryMail;
use App\Services\AdminNotifier;
use App\Services\NewsletterService;
use App\Support\PhenixiaFaq;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * PHENIXIA guidé et verrouillé (lot 32) :
 * e-mail d'abord → sujet → sous-sujet → question → réponse validée → « Utile ? » → sinon WhatsApp ou équipe prévenue.
 * Aucune réponse libre : un texte tapé ne sert qu'à proposer des questions validées proches.
 */
class PhenixiaController extends Controller
{
    private function off(): bool
    {
        return is_file(storage_path('app/chatbot.off'));
    }

    private function name(): string
    {
        return (string) config('jnuaf.assistant_name', 'PHENIXIA');
    }

    private function conv(?string $code): ?object
    {
        if (! $code || ! preg_match('/^[A-Z0-9]{8}$/', strtoupper($code))) {
            return null;
        }

        return DB::table('chatbot_conversations')->where('code', strtoupper($code))->whereNull('closed_at')->first();
    }

    private function log(int $conversationId, string $sender, string $body, ?int $faqId = null): void
    {
        DB::table('chatbot_messages')->insert(['conversation_id' => $conversationId, 'sender' => $sender, 'body' => mb_substr($body, 0, 2000), 'faq_id' => $faqId, 'created_at' => now()]);
        DB::table('chatbot_conversations')->where('id', $conversationId)->update(['last_message_at' => now(), 'purge_after' => now()->addMonths(6), 'updated_at' => now()]);
    }

    private function event(string $type, ?int $conversationId = null, ?string $ref = null): void
    {
        DB::table('chatbot_events')->insert(['type' => $type, 'conversation_id' => $conversationId, 'ref' => $ref ? mb_substr($ref, 0, 80) : null, 'created_at' => now()]);
    }

    private function gone(): JsonResponse
    {
        return response()->json(['restart' => true, 'message' => 'Votre conversation a expiré. Merci de recommencer.'], 409);
    }

    public function init(): JsonResponse
    {
        if ($this->off()) {
            return response()->json(['disabled' => true], 503);
        }

        return response()->json([
            'name' => $this->name(),
            'welcome' => 'Bonjour ! Je suis '.$this->name().', l’assistant de la JNUAF. Pour que l’équipe puisse vous recontacter si ma réponse ne suffit pas, indiquez d’abord votre e-mail.',
            'topics' => PhenixiaFaq::tree(),
            'teams' => DB::table('chatbot_teams')->where('active', 1)->orderBy('position')->get(['slug', 'label'])->all(),
            'privacy' => 'Vos échanges sont conservés 6 mois, uniquement pour vous répondre.',
            'legal' => route('v2.legal').'#confidentialite',
            'online' => self::teamOnline(),
        ]);
    }

    /** Lot 40 : l'équipe est « en ligne » pendant ses heures de présence (Europe ou Afrique), réglées dans Paramètres. */
    public static function teamOnline(?\Illuminate\Support\Carbon $at = null): bool
    {
        $at ??= now();
        foreach ([['Europe/Paris', (string) config('jnuaf.phenixia_hours.europe', '09:00-19:00')], ['Africa/Abidjan', (string) config('jnuaf.phenixia_hours.africa', '08:00-18:00')]] as [$tz, $range]) {
            if (! preg_match('/^(\d{2}):(\d{2})-(\d{2}):(\d{2})$/', $range, $m)) {
                continue;
            }
            $local = $at->copy()->setTimezone($tz);
            if ($local->isWeekend() && ! config('jnuaf.phenixia_hours.weekend', false)) {
                continue;
            }
            $min = $local->hour * 60 + $local->minute;
            if ($min >= ((int) $m[1]) * 60 + (int) $m[2] && $min < ((int) $m[3]) * 60 + (int) $m[4]) {
                return true;
            }
        }

        return false;
    }

    /** Lot 40 : transcription de l'échange envoyée à l'e-mail de la personne (au plus 3 fois par heure). */
    public function transcript(Request $request): JsonResponse
    {
        $d = $request->validate(['code' => 'required|string|max:16']);
        $conv = $this->conv($d['code']);
        if (! $conv) {
            return $this->gone();
        }
        $key = 'phx_tr:'.$conv->id;
        if ((int) Cache::get($key, 0) >= 3) {
            return response()->json(['ok' => false, 'text' => 'La transcription vous a déjà été envoyée plusieurs fois : vérifiez votre boîte de réception (et les indésirables).']);
        }
        Cache::put($key, (int) Cache::get($key, 0) + 1, 3600);
        $lines = DB::table('chatbot_messages')->where('conversation_id', $conv->id)->orderBy('id')->get(['sender', 'body'])
            ->map(fn ($m) => ['who' => $m->sender === 'visitor' ? 'Vous' : ($m->sender === 'bot' ? $this->name() : 'Info'), 'text' => (string) $m->body])->all();
        try {
            Mail::to($conv->email)->send(new PhenixiaSummaryMail((string) ($conv->first_name ?? ''), (string) $conv->code, 'Transcription', $lines));
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'text' => 'L’envoi a échoué. Réessayez dans quelques minutes.']);
        }
        $this->event('transcript', (int) $conv->id);

        return response()->json(['ok' => true, 'text' => 'C’est envoyé : la transcription de notre échange arrive à '.$conv->email.'.']);
    }

    public function start(Request $request): JsonResponse
    {
        if ($this->off()) {
            return response()->json(['disabled' => true], 503);
        }
        $d = $request->validate([
            'email' => ['required', 'email:rfc', 'max:190'],
            'first_name' => ['nullable', 'string', 'max:80'],
            'consent' => ['accepted'],
            'newsletter' => ['nullable', 'boolean'],
            'page' => ['nullable', 'string', 'max:255'],
        ], [
            'email.required' => 'Indiquez votre e-mail.', 'email.email' => 'Cet e-mail ne semble pas valide.',
            'consent.accepted' => 'Cochez la case pour que l’équipe puisse vous recontacter.',
        ]);
        $first = trim(strip_tags((string) ($d['first_name'] ?? '')));
        do {
            $code = strtoupper(Str::random(8));
        } while (DB::table('chatbot_conversations')->where('code', $code)->exists());
        $now = now();
        $id = DB::table('chatbot_conversations')->insertGetId([
            'code' => $code, 'status' => 'bot', 'first_name' => $first !== '' ? mb_substr($first, 0, 80) : null,
            'email' => mb_strtolower(trim($d['email'])), 'consent_at' => $now,
            'source_url' => isset($d['page']) ? mb_substr($d['page'], 0, 255) : null,
            'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')),
            'last_message_at' => $now, 'purge_after' => $now->copy()->addMonths(6), 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->event('conversation', (int) $id, 'phenixia');
        // Newsletter : uniquement sur case cochée (consentement explicite, RGPD).
        if (! empty($d['newsletter'])) {
            try {
                app(NewsletterService::class)->saveContact($d['email'], $first ?: null, 'chatbot', true, 'Case cochée dans '.$this->name().' le '.$now->format('d/m/Y H:i'));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->json(['code' => $code, 'hello' => ($first !== '' ? 'Merci '.$first.' ! ' : 'Merci ! ').'Sur quel sujet puis-je vous aider ?']);
    }

    public function question(Request $request): JsonResponse
    {
        $d = $request->validate(['code' => 'required|string|max:16', 'faq_id' => 'required|integer']);
        $conv = $this->conv($d['code']);
        if (! $conv) {
            return $this->gone();
        }
        $faq = DB::table('chatbot_faqs')->where('id', $d['faq_id'])->where('active', 1)->first();
        abort_unless($faq, 404);
        DB::table('chatbot_faqs')->where('id', $faq->id)->increment('hits');
        $this->log((int) $conv->id, 'visitor', (string) $faq->question, (int) $faq->id);
        $this->log((int) $conv->id, 'bot', (string) $faq->answer, (int) $faq->id);
        $this->event('answered', (int) $conv->id, 'faq');

        return response()->json(['id' => (int) $faq->id, 'question' => (string) $faq->question, 'answer' => (string) $faq->answer]);
    }

    public function search(Request $request): JsonResponse
    {
        $d = $request->validate(['code' => 'required|string|max:16', 'text' => 'required|string|max:300']);
        $conv = $this->conv($d['code']);
        if (! $conv) {
            return $this->gone();
        }
        $text = trim($d['text']);
        $why = PhenixiaFaq::refusal($text);
        if ($why) {
            $this->event('refused', (int) $conv->id, $why);
            $msg = match ($why) {
                'link' => 'Pour votre sécurité, je n’ouvre pas les liens. Choisissez plutôt un sujet ci-dessous.',
                'personal' => 'Inutile de m’écrire vos coordonnées ici : l’équipe a déjà votre e-mail. Choisissez un sujet ci-dessous.',
                default => 'Je réponds uniquement aux questions sur la JNUAF. Choisissez un sujet ci-dessous.',
            };

            return response()->json(['refused' => $why, 'text' => $msg, 'suggestions' => []]);
        }
        $this->log((int) $conv->id, 'visitor', $text);
        // Lot 34 : « Qui est … ? » → uniquement les personnes affichées sur la page Équipe (accord donné), rien d'autre.
        if ($ev = $this->eventAnswer($text)) {
            $this->log((int) $conv->id, 'bot', $ev['text']);
            $this->event('event_info', (int) $conv->id);

            return response()->json(['text' => $ev['text'], 'link' => $ev['link'], 'suggestions' => []]);
        }
        if ($person = $this->person($text)) {
            $this->log((int) $conv->id, 'bot', $person['text']);
            $this->event('person', (int) $conv->id);

            return response()->json(['text' => $person['text'], 'person' => $person['card'], 'suggestions' => []]);
        }
        $sug = PhenixiaFaq::suggest($text);
        // Lot 37 : base de connaissances à jour toute seule (pages publiques réindexées chaque heure, articles publiés,
        // documents ajoutés dans Admin → Chatbot → Sources). Un élément supprimé ou dépublié disparaît des réponses.
        if (! $sug) {
            $doc = app(\App\Services\Chatbot\ChatbotEngine::class)->passageAnswer($text, ['Équipe', 'Intervenant']);
            if ($doc) {
                $this->log((int) $conv->id, 'bot', (string) $doc['text']);
                $this->event('answered', (int) $conv->id, 'doc');

                return response()->json(['text' => (string) $doc['text'], 'doc' => true, 'suggestions' => []]);
            }
        }
        if (! $sug) {
            app(\App\Services\Chatbot\ChatbotEngine::class)->recordUnanswered(mb_substr($text, 0, 300));
            $this->event('unanswered', (int) $conv->id);
        }

        return response()->json([
            'text' => $sug ? 'Voici les questions les plus proches. Choisissez celle qui vous correspond :' : 'Je n’ai pas encore de réponse validée à cette question. Je l’ai notée pour l’équipe. Vous pouvez choisir un sujet ou parler à un membre de l’équipe.',
            'suggestions' => $sug,
        ]);
    }

    /** Lot 35 : « Quand / où a lieu la JNUAF à Dakar ? » → événement publié de la ville (date, lieu, lien d'inscription). */
    private function eventAnswer(string $text): ?array
    {
        $q = ' '.trim((string) preg_replace('/[^a-z ]+/', ' ', Str::lower(Str::ascii($text)))).' ';
        if (! preg_match('/\b(quand|date|ou|lieu|adresse|heure|horaire|se deroule|a lieu)\b/', $q)) {
            return null;
        }
        foreach (\App\Models\Territory::where('is_active', true)->get() as $t) {
            $city = trim((string) preg_replace('/[^a-z ]+/', ' ', Str::lower(Str::ascii($t->city))));
            if ($city === '' || ! str_contains($q, ' '.$city.' ')) {
                continue;
            }
            $e = DB::table('events')->where('territory_id', $t->id)->where('is_published', 1)->where('starts_at', '>=', now()->subDay())->orderBy('starts_at')->first();
            if (! $e) {
                return ['text' => 'La date de la JNUAF à '.$t->city.' n’est pas encore publiée. Elle sera annoncée sur le site et dans la newsletter.', 'link' => null];
            }
            $d = \Illuminate\Support\Carbon::parse($e->starts_at)->locale('fr');

            return [
                'text' => $e->title.' : le '.$d->translatedFormat('l j F Y').($d->format('H:i') !== '00:00' ? ' à '.$d->format('H\hi') : '').' à '.$t->city
                    .($e->location ? ' ('.$e->location.')' : '').'. Inscription gratuite en ligne.',
                'link' => ['label' => 'Voir et s’inscrire', 'url' => route('events.show', $e->slug)],
            ];
        }

        return null;
    }

    /** Membre de l'équipe affiché publiquement dont le nom correspond au texte (au moins 2 éléments du nom, ou « qui est » + 1). */
    private function person(string $text): ?array
    {
        $norm = fn (string $s) => trim((string) preg_replace('/[^a-z ]+/', ' ', Str::lower(Str::ascii($s))));
        $q = ' '.$norm($text).' ';
        $asks = (bool) preg_match('/\b(qui est|c est qui|qui sont|presente|profil|parle moi de|connais tu)\b/', $q);
        $best = null;
        $bestScore = 0;
        // Lot 35 : équipe (page Équipe) + intervenant(e)s publié(e)s (page Intervenant(e)s) : uniquement des informations déjà publiques.
        $people = \App\Http\Controllers\TeamPageController::people();
        foreach (\App\Models\Speaker::with('territory')->where('is_published', true)->get() as $s) {
            $people[] = ['kind' => 'speaker', 'id' => $s->id, 'name' => (string) $s->name, 'role' => 'Intervenant(e) · '.$s->session,
                'group' => 'Intervenant(e)s', 'scope' => $s->territory ? $s->territory->country.' · '.$s->territory->city : '',
                'linkedin' => $s->linkedin, 'photo_url' => $s->photoUrl(), 'bio' => (string) $s->bio];
        }
        foreach ($people as $p) {
            $parts = array_values(array_filter(explode(' ', $norm((string) $p['name'])), fn ($w) => mb_strlen($w) >= 3));
            $hits = count(array_filter($parts, fn ($w) => str_contains($q, ' '.$w.' ')));
            $score = $hits >= 2 ? $hits + 1 : ($hits === 1 && $asks ? 1 : 0);
            if ($score > $bestScore) {
                [$best, $bestScore] = [$p, $score];
            }
        }
        if (! $best) {
            return null;
        }
        $name = (string) $best['name'];
        $role = (string) $best['role'];
        $where = $best['scope'] !== '' ? ' ('.$best['scope'].')' : '';
        $group = $best['group'] === $role ? '' : ' Équipe : '.$best['group'].'.';

        $bio = trim((string) ($best['bio'] ?? ''));
        $isSpeaker = ($best['kind'] ?? '') === 'speaker';

        return [
            'text' => $name.' : '.$role.$where.'.'.($isSpeaker ? '' : $group).($bio !== '' ? ' '.Str::limit($bio, 220) : '').($best['linkedin'] ? ' Son profil LinkedIn est accessible ci-dessous.' : ''),
            'card' => [
                'name' => $name, 'role' => $role, 'scope' => $best['scope'], 'group' => $best['group'],
                'linkedin' => $best['linkedin'] ?: null,
                'photo' => $isSpeaker ? ($best['photo_url'] ?? null) : ($best['kind'] === 'account' ? route('v2.team.account-photo', [$best['id'], $best['v']]) : route('v2.team.photo', [$best['id'], $best['v']])),
                'team' => $isSpeaker ? route('v2.speakers') : route('v2.team'),
                'team_label' => $isSpeaker ? 'Page Intervenant(e)s' : 'Page Équipe',
            ],
        ];
    }

    public function feedback(Request $request): JsonResponse
    {
        $d = $request->validate(['code' => 'required|string|max:16', 'faq_id' => 'required|integer', 'helpful' => 'required|boolean']);
        $conv = $this->conv($d['code']);
        if (! $conv) {
            return $this->gone();
        }
        if (Cache::add('phx_fb:'.$conv->id.':'.$d['faq_id'], 1, 86400)) {
            DB::table('chatbot_faqs')->where('id', $d['faq_id'])->increment($d['helpful'] ? 'helpful_yes' : 'helpful_no');
            $this->event($d['helpful'] ? 'feedback_yes' : 'feedback_no', (int) $conv->id, (string) $d['faq_id']);
            $this->log((int) $conv->id, 'system', $d['helpful'] ? 'Réponse jugée utile.' : 'Réponse jugée pas utile.', (int) $d['faq_id']);
        }

        return response()->json(['ok' => true]);
    }

    public function help(Request $request, AdminNotifier $notifier): JsonResponse
    {
        $d = $request->validate([
            'code' => 'required|string|max:16',
            'channel' => 'required|in:whatsapp,notify',
            'team' => 'required|string|max:40',
            'message' => 'nullable|string|max:500',
        ]);
        $conv = $this->conv($d['code']);
        if (! $conv) {
            return $this->gone();
        }
        $team = DB::table('chatbot_teams')->where('slug', $d['team'])->where('active', 1)->first();
        if (! $team) {
            return response()->json(['message' => 'Équipe inconnue.'], 422);
        }
        $note = trim((string) ($d['message'] ?? ''));
        if ($note !== '' && PhenixiaFaq::refusal($note) === 'injection') {
            $note = '';
        }
        if ($d['channel'] === 'whatsapp') {
            $this->event('handoff_whatsapp', (int) $conv->id, $team->slug);
            $this->log((int) $conv->id, 'system', 'Redirigé vers WhatsApp ('.$team->label.').');
            $wa = 'https://wa.me/'.$team->whatsapp_number.'?text='.rawurlencode('Bonjour, je viens de '.$this->name().' sur jnuaf.org (réf. '.$conv->code.').'.($note !== '' ? ' '.$note : ''));

            return response()->json(['ok' => true, 'whatsapp' => $wa, 'text' => 'Je vous ouvre WhatsApp. Votre référence : '.$conv->code.'.']);
        }

        // Équipe prévenue : alerte au Gmail central + résumé envoyé à la personne.
        $now = now();
        if (! Cache::add('phx_help:'.$conv->id, 1, 600)) {
            return response()->json(['ok' => true, 'text' => 'C’est déjà transmis : un membre de l’équipe vous répond par e-mail.']);
        }
        DB::table('chatbot_conversations')->where('id', $conv->id)->update(['status' => 'waiting', 'team' => $team->slug, 'waiting_since' => $now, 'updated_at' => $now]);
        if ($note !== '') {
            $this->log((int) $conv->id, 'visitor', $note);
        }
        $this->log((int) $conv->id, 'system', 'Demande transmise à '.$team->label.'.');
        $this->event('handoff', (int) $conv->id, $team->slug);
        $lines = DB::table('chatbot_messages')->where('conversation_id', $conv->id)->orderBy('id')->get(['sender', 'body'])
            ->map(fn ($m) => ['who' => $m->sender === 'visitor' ? 'Vous' : ($m->sender === 'bot' ? $this->name() : 'Info'), 'text' => (string) $m->body])->all();
        $notifier->send(new AdminAlert(
            title: $this->name().' : une personne demande à parler à l’équipe',
            intro: ($conv->first_name ?: 'Une personne').' souhaite être recontactée après son échange avec '.$this->name().'.',
            details: [
                'Référence' => $conv->code, 'Équipe' => $team->label, 'E-mail' => (string) $conv->email,
                'Message' => $note !== '' ? $note : '—',
                'Échange' => collect($lines)->map(fn ($l) => $l['who'].' : '.Str::limit($l['text'], 140))->implode(' | '),
            ],
            url: route('admin.chatbot.index'),
            action: 'Voir les demandes',
        ));
        try {
            Mail::to($conv->email)->send(new PhenixiaSummaryMail((string) ($conv->first_name ?? ''), (string) $conv->code, (string) $team->label, $lines));
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['ok' => true, 'text' => 'C’est transmis à '.$team->label.'. Vous recevez un e-mail avec le résumé de notre échange ; un membre de l’équipe vous répondra par e-mail (référence '.$conv->code.').']);
    }
}
