<?php

namespace App\Support;

use App\Models\Letter;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;

/** Lettre PDF sur UNE page : si le texte déborde, la mise en page se resserre automatiquement (police, interlignes). */
class LetterPdf
{
    public const STEPS = [[10.5, 1.5, 9], [10, 1.42, 8], [9.6, 1.36, 7], [9.2, 1.3, 6], [8.8, 1.25, 5], [8.4, 1.2, 4]];

    public static function render(Letter $letter, ?User $author = null): string
    {
        $logoPath = is_file(public_path('icons/logo-courrier.png')) ? public_path('icons/logo-courrier.png') : public_path('images/logo.jpg');
        $mime = str_ends_with($logoPath, '.png') ? 'image/png' : 'image/jpeg';
        $logo = is_file($logoPath) ? 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($logoPath)) : null;
        $sign = LetterTemplates::signature($author ?? $letter->author ?? new User(['name' => 'Pôle Partenariats']), $letter->country);

        $output = '';
        foreach (self::STEPS as [$size, $line, $gap]) {
            $pdf = Pdf::loadView('letters.pdf', [
                'letter' => $letter, 'logo' => $logo, 'sign' => $sign, 'today' => now()->translatedFormat('j F Y'),
                'fs' => $size, 'lh' => $line, 'gap' => $gap,
            ])->setPaper('a4');
            $output = $pdf->output();
            if ($pdf->getDomPDF()->getCanvas()->get_page_count() <= 1) {
                break;
            }
        }

        return $output;
    }
}
