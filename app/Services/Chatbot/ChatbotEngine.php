<?php



namespace App\Services\Chatbot;



use App\Models\Event;

use App\Models\Territory;

use Illuminate\Support\Facades\DB;

use Illuminate\Support\Str;



class ChatbotEngine

{

    /** Mots trop courants pour distinguer une question d'une autre (français + formules de politesse). */
    private const STOP = ['le', 'la', 'les', 'un', 'une', 'des', 'de', 'du', 'd', 'l', 'et', 'en', 'au', 'aux', 'a', 'y', 'je', 'j', 'tu', 'il', 'elle', 'on', 'nous', 'vous', 'ils', 'elles', 'me', 'te', 'lui', 'leur', 'leurs', 'est', 'sont', 'etait', 'sera', 'ai', 'as', 'avez', 'ont', 'pour', 'par', 'sur', 'sous', 'dans', 'chez', 'vers', 'entre', 'que', 'qu', 'qui', 'quoi', 'quel', 'quelle', 'quels', 'quelles', 'ce', 'c', 'cet', 'cette', 'ces', 'ca', 'cela', 'mon', 'ma', 'mes', 'ton', 'ta', 'tes', 'son', 'sa', 'ses', 'notre', 'nos', 'votre', 'vos', 'ne', 'n', 'pas', 'plus', 'se', 's', 'si', 'ou', 'donc', 'mais', 'car', 'comment', 'combien', 'pourquoi', 'quand', 'peut', 'peux', 'peuvent', 'pouvez', 'puis', 'veux', 'voudrais', 'souhaite', 'faire', 'fait', 'avoir', 'etre', 'avec', 'sans', 'tres', 'aussi', 'tout', 'tous', 'toute', 'toutes', 'bien', 'merci', 'bonjour', 'bonsoir', 'salut', 'hello', 'svp', 'stp', 'please', 'est-ce', 'il y a', 'savoir', 'dire', 'question', 'info', 'information', 'informations'];

    /** Suffixes retirés pour regrouper les variantes d'un mot (inscription, inscrire, inscrit...). */
    private const SUFFIXES = ['issements', 'issement', 'ements', 'ement', 'ations', 'ation', 'tions', 'tion', 'ions', 'ion', 'atrices', 'atrice', 'ateurs', 'ateur', 'euses', 'euse', 'eurs', 'eur', 'iques', 'ique', 'istes', 'iste', 'ives', 'ive', 'ites', 'ite', 'ifs', 'if', 'ees', 'ee', 'er', 'ez', 'es', 'e'];

    /** Un mot présent dans plus de cette part des documents n'aide pas à choisir la bonne réponse. */
    private const GENERIC_SHARE = 0.35;

    private ?array $faqIndex = null;

    private ?array $passageIndex = null;

    private ?array $idf = null;

    public function normalize(string $text): string
    {
        $t = Str::ascii(mb_strtolower($text));
        $t = preg_replace('/[^a-z0-9]+/', ' ', $t) ?? '';

        return trim(preg_replace('/\s+/', ' ', $t) ?? '');
    }

    /** Racine d'un mot : pluriel et suffixes courants retirés, au plus 6 lettres. */
    public function stem(string $w): string
    {
        if (strlen($w) > 3 && in_array(substr($w, -1), ['s', 'x'], true)) {
            $w = substr($w, 0, -1);
        }

        foreach (self::SUFFIXES as $suffix) {
            if (strlen($w) - strlen($suffix) >= 4 && str_ends_with($w, $suffix)) {
                $w = substr($w, 0, -strlen($suffix));
                break;
            }
        }

        return substr($w, 0, 6);
    }

    public function tokens(string $text): array
    {
        $out = [];
        foreach (explode(' ', $this->normalize($text)) as $w) {
            if ($w === '' || in_array($w, self::STOP, true) || (strlen($w) < 2 && ! ctype_digit($w))) {
                continue;
            }
            $out[$this->stem($w)] = true;
        }

        return array_keys($out);
    }

    private function index(): array
    {
        if ($this->faqIndex !== null) {
            return $this->faqIndex;
        }

        $rows = DB::table('chatbot_faqs')->where('active', 1)
            ->get(['id', 'category', 'question', 'answer', 'keywords', 'variants', 'hits', 'helpful_yes', 'helpful_no']);

        $docs = [];
        foreach ($rows as $r) {
            $docs[] = [
                'row' => $r,
                'q' => array_flip($this->tokens((string) $r->question)),
                'k' => array_flip($this->tokens((string) $r->keywords)),
                'v' => array_flip($this->tokens((string) $r->variants)),
                'a' => array_flip($this->tokens((string) $r->answer)),
            ];
        }

        return $this->faqIndex = $docs;
    }

    /** Passages des documents (PDF, pages web), découpés au moment de la question avec le découpage actuel. */
    private function passages(): array
    {
        if ($this->passageIndex !== null) {
            return $this->passageIndex;
        }

        $rows = DB::table('chatbot_passages as p')
            ->join('chatbot_sources as s', 's.id', '=', 'p.source_id')
            ->where('s.active', 1)
            ->get(['p.body', 'p.page', 's.title', 's.url']);

        $docs = [];
        foreach ($rows as $r) {
            $docs[] = ['row' => $r, 't' => array_flip($this->tokens((string) $r->body))];
        }

        return $this->passageIndex = $docs;
    }

    /** Poids de chaque mot selon sa rareté dans l'ensemble des réponses et des documents. */
    private function idf(): array
    {
        if ($this->idf !== null) {
            return $this->idf;
        }

        $df = [];
        $n = 0;
        foreach ($this->index() as $d) {
            $n++;
            foreach ($d['q'] + $d['k'] + $d['v'] + $d['a'] as $t => $_) {
                $df[$t] = ($df[$t] ?? 0) + 1;
            }
        }
        foreach ($this->passages() as $d) {
            $n++;
            foreach ($d['t'] as $t => $_) {
                $df[$t] = ($df[$t] ?? 0) + 1;
            }
        }

        $idf = ['__n' => max(1, $n)];
        foreach ($df as $t => $c) {
            $idf[$t] = ['w' => log(1 + $n / $c), 'generic' => $n >= 8 && $c / $n > self::GENERIC_SHARE];
        }

        return $this->idf = $idf;
    }

    /** Mots de la question qui comptent : les mots génériques sont écartés s'il reste des mots précis. */
    private function significant(array $qt): array
    {
        $idf = $this->idf();
        $specific = array_values(array_filter($qt, fn ($t) => ! (($idf[$t]['generic'] ?? false))));

        return $specific !== [] ? $specific : $qt;
    }

    private function weight(string $t): float
    {
        return $this->idf()[$t]['w'] ?? log(1 + $this->idf()['__n']);
    }

    /** Part pondérée des mots de la question retrouvés dans la fiche (question et mots-clés surtout). */
    private function score(array $qt, array $doc, bool $prefixLast): float
    {
        if ($qt === []) {
            return 0.0;
        }

        $total = $got = 0.0;
        $last = count($qt) - 1;
        foreach ($qt as $i => $tok) {
            $w = $this->weight($tok);
            $total += $w;
            $best = 0.0;
            foreach ([['q', 1.0], ['k', 1.0], ['v', 0.9], ['a', 0.3]] as [$field, $f]) {
                if (isset($doc[$field][$tok])) {
                    $best = max($best, $f);
                } elseif ($prefixLast && $i === $last && strlen($tok) >= 3) {
                    foreach ($doc[$field] as $d => $_) {
                        if (str_starts_with((string) $d, $tok)) {
                            $best = max($best, $f);
                            break;
                        }
                    }
                }
            }
            $got += $w * $best;
        }

        return $total > 0 ? $got / $total : 0.0;
    }

    public function suggest(string $query, int $limit = 5): array
    {
        $qt = $this->significant($this->tokens($query));
        if ($qt === []) {
            return [];
        }

        $scored = [];
        foreach ($this->index() as $doc) {
            $s = $this->score($qt, $doc, true);
            if ($s >= 0.35) {
                $r = $doc['row'];
                $pop = max(0.0, min(0.05, ($r->hits + $r->helpful_yes - $r->helpful_no) / 2000));
                $scored[] = ['id' => (int) $r->id, 'question' => (string) $r->question, 'score' => $s + $pop];
            }
        }

        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_map(fn ($x) => ['id' => $x['id'], 'question' => $x['question']], array_slice($scored, 0, $limit));
    }

    /** Salutations et remerciements : réponse polie plutôt qu'une recherche hasardeuse. */
    private function smallTalk(string $query): ?string
    {
        $n = $this->normalize($query);
        $fillers = array_map(fn ($w) => $this->stem($w), ['beaucoup', 'infiniment', 'mille', 'bonne', 'soiree', 'ok', 'daccord', 'top', 'super', 'parfait', 'cordialement']);
        $rest = array_diff($this->tokens($query), $fillers);
        if ($n === '' || $rest !== []) {
            return null;
        }
        if (preg_match('/\b(merci|thanks)\b/', $n)) {
            return "Avec plaisir ! N\u{2019}h\u{e9}sitez pas si vous avez une autre question sur la JNUAF.";
        }
        if (preg_match('/\b(bonjour|bonsoir|salut|hello|coucou)\b/', $n)) {
            return "Bonjour et bienvenue ! Je r\u{e9}ponds aux questions sur la Journ\u{e9}e du Num\u{e9}rique au F\u{e9}minin : \u{e9}ditions, inscription, programme, comit\u{e9}, partenariats\u{2026} Que souhaitez-vous savoir ?";
        }

        return null;
    }

    public function answer(string $query): array
    {
        if (($hello = $this->smallTalk($query)) !== null) {
            return ['type' => 'smalltalk', 'text' => $hello];
        }

        $event = $this->eventAnswer($query);
        if ($event !== null) {
            return ['type' => 'event', 'text' => $event];
        }

        $qt = $this->significant($this->tokens($query));
        $best = null;
        $bestScore = 0.0;
        foreach ($this->index() as $doc) {
            $s = $this->score($qt, $doc, false);
            if ($s > $bestScore) {
                $bestScore = $s;
                $best = $doc;
            }
        }

        // La fiche doit couvrir l'essentiel de la question par sa question ou ses mots-clés, pas seulement par sa réponse.
        $anchored = $best !== null && count(array_filter($qt, fn ($t) => isset($best['q'][$t]) || isset($best['k'][$t]) || isset($best['v'][$t]))) >= min(2, count($qt));

        if ($best !== null && $bestScore >= 0.65 && $anchored) {
            $row = $best['row'];

            return ['type' => 'faq', 'faq_id' => (int) $row->id, 'question' => (string) $row->question, 'text' => (string) $row->answer, 'score' => round($bestScore, 2)];
        }

        $doc = $this->passageAnswer($query);
        if ($doc !== null) {
            return $doc;
        }

        return ['type' => 'none', 'suggestions' => $this->suggest($query, 3)];
    }

    /**
     * Réponse tirée des documents : seulement si un passage couvre vraiment la question,
     * et en citant les phrases utiles (pas le début du passage).
     */
    public function passageAnswer(string $query, array $skipTitles = []): ?array
    {
        $qt = $this->significant($this->tokens($query));
        if ($qt === []) {
            return null;
        }

        $total = array_sum(array_map(fn ($t) => $this->weight($t), $qt));
        $best = null;
        $bestScore = 0.0;

        foreach ($this->passages() as $d) {
            // Lot 37 : certaines sources ne servent jamais d'extrait (ex. page Équipe : réponses par fiche).
            if ($skipTitles && \Illuminate\Support\Str::contains((string) $d['row']->title, $skipTitles)) {
                continue;
            }
            $got = 0.0;
            $hits = 0;
            foreach ($qt as $t) {
                if (isset($d['t'][$t])) {
                    $got += $this->weight($t);
                    $hits++;
                }
            }
            $score = $total > 0 ? $got / $total : 0.0;
            if ($hits >= min(2, count($qt)) && $score >= 0.6 && $score > $bestScore) {
                $best = $d['row'];
                $bestScore = $score;
            }
        }

        if ($best === null) {
            return null;
        }

        $extract = $this->bestSentences((string) $best->body, $qt);
        if ($extract === '') {
            return null;
        }

        $source = trim((string) $best->title);
        $text = "D\u{2019}apr\u{e8}s nos documents".($source !== '' ? " (\u{ab}\u{a0}".$source."\u{a0}\u{bb}".($best->page ? ', p. '.$best->page : '').')' : '')." :\n\n".$extract;
        if ($best->url) {
            $text .= "\n\nPour en savoir plus : ".$best->url;
        }

        return ['type' => 'doc', 'text' => $text, 'score' => round($bestScore, 2)];
    }

    /** Les 1 à 3 phrases du passage qui répondent le mieux, dans leur ordre d'origine (450 caractères au plus). */
    private function bestSentences(string $body, array $qt): string
    {
        $sentences = preg_split('/(?<=[.!?;:])\s+|\R+/u', trim($body)) ?: [];
        $scored = [];
        foreach ($sentences as $i => $sentence) {
            $sentence = trim($sentence);
            if (mb_strlen($sentence) < 15) {
                continue;
            }
            $set = array_flip($this->tokens($sentence));
            $s = 0.0;
            foreach ($qt as $t) {
                if (isset($set[$t])) {
                    $s += $this->weight($t);
                }
            }
            if ($s > 0) {
                $scored[] = [$i, $s, $sentence];
            }
        }

        if ($scored === []) {
            return '';
        }

        usort($scored, fn ($a, $b) => $b[1] <=> $a[1]);
        $keep = [];
        $len = 0;
        foreach ($scored as [$i, , $sentence]) {
            if (count($keep) >= 3 || ($keep !== [] && $len + mb_strlen($sentence) > 450)) {
                break;
            }
            $keep[$i] = $sentence;
            $len += mb_strlen($sentence);
        }
        ksort($keep);

        return mb_strimwidth(implode(' ', $keep), 0, 480, "\u{2026}");
    }

    private function eventAnswer(string $query): ?string

    {

        // jnuaf-s48

        $n = ' '.$this->normalize($query).' ';

        $intent = false;

        foreach (['quand', 'date', 'dates', 'jour', 'lieu', 'adresse', 'horaire', 'horaires', 'heure', 'edition', 'evenement', 'prochaine'] as $w) {

            if (str_contains($n, ' '.$w.' ')) {

                $intent = true;

                break;

            }

        }

        if (! $intent) {

            return null;

        }



        $generic = ['jnuaf', 'journee', 'numerique', 'feminin', 'edition', 'evenement', 'campus', 'universite', 'ecole', 'saint', 'sainte', 'ville'];

        $words = fn (string $label): array => array_values(array_filter(

            explode(' ', $this->normalize($label)),

            fn ($w) => strlen($w) >= 4 && ! ctype_digit($w) && ! in_array($w, $generic, true)

        ));

        $asked = fn (array $ws): bool => count(array_filter($ws, fn ($w) => str_contains($n, ' '.$w))) > 0;



        $events = Event::query()->where('is_published', true)->where('starts_at', '>=', now()->subDay())->with('territory')->orderBy('starts_at')->get();



        $matched = $events->filter(fn ($e) => $asked($words(($e->territory?->name ?? '').' '.$e->title)));

        if ($matched->isNotEmpty()) {

            return $matched->take(3)->map(fn ($e) => $this->describeEvent($e))->implode("\n");

        }



        foreach (Territory::active()->get() as $t) {

            if ($asked($words((string) $t->name))) {

                return "Aucune \u{e9}dition n'est encore programm\u{e9}e pour ".$t->name.' pour le moment.';

            }

        }



        if ($events->isEmpty()) {

            return null;

        }



        return "Voici les prochaines \u{e9}ditions :\n".$events->take(5)->map(fn ($e) => '- '.$this->describeEvent($e, true))->implode("\n");

    }




    private function describeEvent(Event $e, bool $short = false): string

    {

        $text = $this->describeEventBase($e, $short);

        if ($e->slug) {

            $url = url('evenements/' . $e->slug);

            if ($e->registration_open) {

                $text .= $short ? ' - Inscription : ' . $url : ' Inscrivez-vous ici : ' . $url;

            } elseif (! $short) {

                $text .= " Plus d'informations : " . $url;

            }

        }



        return $text;

    }



    private function describeEventBase(Event $e, bool $short = false): string

    {

        $d = $e->starts_at;

        $when = $d->copy()->locale('fr')->translatedFormat('l j F Y')." \u{e0} ".$d->format('H\hi');

        $text = $e->title.' : '.$when;

        if ($e->location) {

            $text .= ' - '.$e->location;

        }

        if (! $short) {

            $text .= $e->registration_open ? '. Les inscriptions sont ouvertes.' : ". Les inscriptions ne sont pas ouvertes pour le moment.";

        }



        return $text;

    }



    public function recordUnanswered(string $query): void

    {

        $tokens = $this->tokens($query);

        if ($tokens === []) {

            return;

        }

        sort($tokens);

        $norm = mb_substr(implode(' ', $tokens), 0, 250);

        $now = now();

        $row = DB::table('chatbot_unanswered')->where('normalized', $norm)->first();

        if ($row) {

            DB::table('chatbot_unanswered')->where('id', $row->id)->update(['occurrences' => $row->occurrences + 1, 'last_seen_at' => $now, 'updated_at' => $now]);

        } else {

            DB::table('chatbot_unanswered')->insert(['normalized' => $norm, 'sample' => mb_substr($query, 0, 500), 'occurrences' => 1, 'status' => 'open', 'last_seen_at' => $now, 'created_at' => $now, 'updated_at' => $now]);

        }

    }

}

