<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;
use Symfony\Component\Mime\Email;

/**
 * Lot 34 : finitions communes à tous les e-mails, juste avant l'envoi.
 * - Objet harmonisé : préfixe unique « JNUAF · » (au lieu de JNUAF :, JNUAF.ORG, #JNUAF.ORG…), sauf newsletter.
 * - Version texte générée à partir du HTML quand l'e-mail n'en a pas (meilleure délivrabilité et lisibilité).
 */
class PolishOutgoingMail
{
    public function handle(MessageSending $event): void
    {
        $message = $event->message;
        if (! $message instanceof Email) {
            return;
        }
        $isNewsletter = $message->getHeaders()->has('List-Unsubscribe');

        $subject = (string) $message->getSubject();
        if (! $isNewsletter && $subject !== '') {
            $message->subject(self::subject($subject));
        }

        if (! $message->getTextBody() && ($html = $message->getHtmlBody())) {
            $message->text(self::toText(is_resource($html) ? stream_get_contents($html) : (string) $html));
        }
    }

    public static function subject(string $s): string
    {
        $s = trim($s);
        if (str_starts_with($s, '[TEST]') || str_starts_with($s, 'JNUAF · ')) {
            return $s;
        }
        $s = (string) preg_replace('/^JNUAF admin\s*:\s*/iu', 'Admin : ', $s);
        $clean = preg_replace('/^#?JNUAF(\.ORG)?( 2027)?\s*[:·\-–]\s*/iu', '', $s, 1, $n);
        if ($n === 0) {
            // « Votre accès administrateur JNUAF.ORG » → « Votre accès administrateur »
            $clean = trim((string) preg_replace('/\s+#?JNUAF\.ORG\b/u', '', $s));
        }
        $clean = (string) $clean;
        // Pas de « JNUAF » en double : « Votre carte de membre JNUAF » → « Votre carte de membre ».
        $clean = trim((string) preg_replace(['/\s+JNUAF$/u', '/\s+JNUAF(?=\s*:)/u'], '', $clean));

        return 'JNUAF · '.mb_strtoupper(mb_substr($clean, 0, 1)).mb_substr($clean, 1);
    }

    public static function toText(string $html): string
    {
        $html = (string) preg_replace('#<(style|head|script)[^>]*>.*?</\1>#si', '', $html);
        $html = (string) preg_replace('#<div[^>]*data-preheader[^>]*>.*?</div>#si', '', $html);
        // Les retours à la ligne du code HTML ne sont pas des retours à la ligne du texte.
        $html = (string) preg_replace('/\s*[\r\n]+\s*/', ' ', $html);
        // Liens : « texte (adresse) ».
        $html = (string) preg_replace_callback('#<a\s[^>]*href="([^"]+)"[^>]*>(.*?)</a>#si', function ($m) {
            $label = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $url = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (str_starts_with($url, 'mailto:')) {
                return $label;
            }

            return $label === '' || $label === $url ? $url : $label.' ('.$url.')';
        }, $html);
        $html = (string) preg_replace('#<br\s*/?>#i', "\n", $html);
        $html = (string) preg_replace('#</(p|h[1-6]|table)>#i', "\n\n", $html);
        $html = (string) preg_replace('#</(div|tr|li)>#i', "\n", $html);
        $html = (string) preg_replace('#<li[^>]*>#i', '• ', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace("/[ \t\x{00A0}]+/u", ' ', $text);
        $text = (string) preg_replace("/ *\n */", "\n", $text);
        $text = (string) preg_replace("/\n{3,}/", "\n\n", $text);

        return trim($text)."\n";
    }
}
