<?php

namespace App\Http\Controllers\Admin;

use App\Console\Commands\SendLetterSamples;
use App\Console\Commands\SendMailSamples;
use App\Enums\Profile;
use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Mail\LetterMail;
use App\Models\PartnerDocument;
use App\Models\PartnerShare;
use App\Models\Registration;
use App\Models\Territory;
use App\Support\LetterTemplates;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

/**
 * « Coup d'œil » : voir, comme un visiteur, chaque page publique, chaque écran des espaces participant et
 * partenaire, et chaque e-mail du site — avec des données fictives, sans rien créer ni envoyer.
 */
class PreviewController extends Controller
{
    private function guard(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 404);
    }

    public static function publicPages(): array
    {
        return [
            'Accueil' => 'home', 'À propos' => 'v2.about', 'Éditions' => 'v2.editions', 'Programmes' => 'v2.programmes',
            'Intervenant(e)s' => 'v2.speakers', 'Équipe' => 'v2.team', 'Partenaires' => 'v2.partners', 'FAQ' => 'v2.faq',
            'Rejoindre le comité' => 'v2.committee', 'Boîte à CV' => 'v2.cvbox', 'Inscription' => 'v2.register',
            'Blog' => 'blog.index', 'Mon espace (connexion)' => 'account.show', 'Cookies' => 'cookies',
        ];
    }

    public static function screens(): array
    {
        return [
            'partner-login' => 'Espace partenaire · page d’accès',
            'partner-code' => 'Espace partenaire · saisie du code reçu',
            'partner-documents' => 'Espace partenaire · documents, logo, Boîte à CV',
            'partner-cvs' => 'Espace partenaire · Boîte à CV VIP',
            'partner-unavailable' => 'Espace partenaire · lien expiré ou révoqué',
            'manage-confirmed' => 'Espace participant · inscription confirmée',
            'manage-pending' => 'Espace participant · candidature en étude',
            'manage-waitlist' => 'Espace participant · liste d’attente',
            'account-sent' => 'Mon espace · « e-mail envoyé »',
            'account-password' => 'Mon espace · saisie du mot de passe (comité)',
            'error-404' => 'Page introuvable (404)',
            'error-500' => 'Erreur technique (500)',
        ];
    }

    public function index(Request $request): View
    {
        $this->guard($request);
        $mails = array_keys(SendMailSamples::samples());
        $letters = [];
        foreach (SendLetterSamples::samples() as $i => $s) {
            $letters[$i] = ($s['kind'] === 'invitation' ? 'Invitation · ' : 'Demande · ').($s['request_type'] ?? $s['audience']);
        }

        return view('admin.preview.index', ['pages' => self::publicPages(), 'screens' => self::screens(), 'mails' => $mails, 'letters' => $letters]);
    }

    private function banner(string $html, string $label): Response
    {
        $bar = '<div style="position:sticky;top:0;z-index:99999;background:#13281A;color:#fff;font:600 13px/1.4 Arial,sans-serif;padding:8px 14px;text-align:center">APERÇU · '.e($label).' · données fictives, aucun bouton n’agit réellement</div>';
        $html = preg_replace('/<body([^>]*)>/i', '<body$1>'.$bar, $html, 1) ?? $html;

        return response($html, 200, ['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex']);
    }

    private function registration(Profile $profile, RegistrationStatus $status): Registration
    {
        $t = Territory::where('is_active', true)->orderBy('position')->first() ?? new Territory(['city' => 'Abidjan', 'country' => "Côte d'Ivoire"]);
        $r = new Registration;
        $r->forceFill(['id' => 999001, 'first_name' => 'Aïcha', 'last_name' => 'KONÉ', 'email' => 'exemple@jnuaf.org', 'phone' => '+225 07 00 00 00 00',
            'edition' => (string) config('jnuaf.edition'), 'profile' => $profile, 'status' => $status, 'territory_id' => $t->id,
            'badge_code' => 'JNUAF27-ABJ-EXEMPL', 'qr_token' => str_repeat('x', 40), 'consent_data' => true, 'consent_image' => false, 'created_at' => now()]);
        $r->setRelation('territory', $t);
        $r->setRelation('event', null);

        return $r;
    }

    public function screen(Request $request, string $key): Response
    {
        $this->guard($request);
        abort_unless(isset(self::screens()[$key]), 404);
        $share = (new PartnerShare)->forceFill(['id' => 999999, 'name' => 'Société Exemple', 'email' => 'exemple@jnuaf.org', 'status' => 'active', 'generation' => 1, 'expires_at' => now()->addMonths(6)]);
        $token = str_repeat('a', 64);
        $docs = collect([
            (new PartnerDocument)->forceFill(['id' => 1, 'title' => 'Dossier de partenariat 2027', 'description' => 'Présentation, offres et contreparties.', 'bytes' => 2400000]),
            (new PartnerDocument)->forceFill(['id' => 2, 'title' => 'Bilan JNUAF Paris 2026', 'description' => 'Chiffres clés et retombées.', 'bytes' => 1800000]),
        ]);
        $html = match ($key) {
            'partner-login' => view('partner-portal.login', ['share' => $share, 'token' => $token, 'requested' => false, 'loginEmail' => null, 'expiry' => null, 'nextCode' => null, 'pending' => false, 'serverTime' => time()])->render(),
            'partner-code' => view('partner-portal.login', ['share' => $share, 'token' => $token, 'requested' => true, 'loginEmail' => 'exemple@jnuaf.org', 'expiry' => time() + 900, 'nextCode' => time() + 60, 'pending' => false, 'serverTime' => time()])->render(),
            'partner-documents' => view('partner-portal.documents', ['share' => $share, 'token' => $token, 'documents' => $docs])->render(),
            'partner-cvs' => view('partner-portal.cvs', ['share' => $share, 'token' => $token, 'items' => new LengthAwarePaginator([], 0, 25), 'access' => (object) ['countries' => null]])->render(),
            'partner-unavailable' => view('partner-portal.unavailable')->render(),
            'manage-confirmed' => view('registration.manage', ['registration' => $this->registration(Profile::Participante, RegistrationStatus::Confirmed), 'token' => $token])->render(),
            'manage-pending' => view('registration.manage', ['registration' => $this->registration(Profile::Benevole, RegistrationStatus::Pending), 'token' => $token])->render(),
            'manage-waitlist' => view('registration.manage', ['registration' => $this->registration(Profile::Participante, RegistrationStatus::Waitlisted), 'token' => $token])->render(),
            'account-sent' => view('account.request', ['sent' => true, 'expired' => false])->render(),
            'account-password' => view('account.password', ['token' => $token, 'maskedEmail' => 'a•••@jnuaf.org'])->render(),
            'error-404' => view('errors.404')->render(),
            'error-500' => view('errors.500')->render(),
        };

        return $this->banner($html, self::screens()[$key]);
    }

    public function mail(Request $request, string $key): Response
    {
        $this->guard($request);
        $samples = SendMailSamples::samples();
        abort_unless(isset($samples[$key]), 404);
        $mail = $samples[$key][1]();

        return $this->banner($mail->render(), 'E-mail · '.$key.' · objet : '.($mail->envelope()->subject ?? ''));
    }

    public function letter(Request $request, int $index): Response
    {
        $this->guard($request);
        $samples = SendLetterSamples::samples();
        abort_unless(isset($samples[$index]), 404);
        $country = (string) $request->query('pays', "Côte d'Ivoire");
        abort_unless(isset(config('jnuaf.letters.signatories')[$country]), 404);
        $letter = SendLetterSamples::build($samples[$index], $country);
        if ($request->query('format') === 'pdf') {
            return response(\App\Support\LetterPdf::render($letter), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="apercu.pdf"', 'Cache-Control' => 'no-store']);
        }
        $mail = new LetterMail($letter, '', LetterTemplates::signature($letter->author, $country));

        return $this->banner($mail->render(), 'Courrier · '.$letter->subject.' · '.$country);
    }
}
