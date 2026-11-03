<?php

namespace App\Services;

use App\Models\User;
use setasign\Fpdi\Fpdi;

/**
 * Stamps "Downloaded by <name> on <date>" along the bottom of every page.
 * The free FPDI parser cannot open some PDFs (compressed cross-reference streams);
 * for those it returns null and the original file is sent unchanged.
 */
class PdfWatermark
{
    public static function apply(string $pdf, User $user): ?string
    {
        if (! class_exists(Fpdi::class)) {
            return null;
        }
        try {
            $doc = new Fpdi();
            $pages = $doc->setSourceFile(\setasign\Fpdi\PdfParser\StreamReader::createByString($pdf));
            $text = self::latin1('Downloaded by ' . $user->name . ' (' . $user->email . ') on ' . now()->format('M j, Y g:i A') . ' - ArchiveIT, ' . config('archiveit.campus'));
            for ($i = 1; $i <= $pages; $i++) {
                $tpl = $doc->importPage($i);
                $size = $doc->getTemplateSize($tpl);
                $doc->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $doc->useTemplate($tpl);
                $doc->SetFont('Helvetica', '', 7);
                $doc->SetTextColor(150, 150, 150);
                $doc->SetXY(0, $size['height'] - 7);
                $doc->Cell($size['width'], 4, $text, 0, 0, 'C');
            }

            return $doc->Output('S');
        } catch (\Throwable) {
            return null; // unsupported PDF: send it unstamped
        }
    }

    private static function latin1(string $s): string
    {
        return @iconv('UTF-8', 'windows-1252//TRANSLIT', $s) ?: $s;
    }
}
