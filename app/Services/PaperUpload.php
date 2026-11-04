<?php

namespace App\Services;

use App\Models\Paper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Stores a paper's PDF and pulls its text, for the admin form and student submissions. */
class PaperUpload
{
    /**
     * Attributes to save on the paper: pdf_path, full_text and (if $attrs has none) an abstract from the PDF.
     * A scanned PDF (no text inside) is read with OCR, so it still gets an abstract and searchable text.
     */
    public static function attrs(UploadedFile $file, ?Paper $old = null, array $attrs = []): array
    {
        $disk = config('archiveit.pdf_disk');
        if ($old?->pdf_path) {
            Storage::disk($disk)->delete($old->pdf_path);
        }
        $text = PdfText::fromPath($file->getRealPath());
        $abstract = $text ? PdfText::abstract($text) : null;
        if (! $text && ! ImageText::sizeProblem($file->getSize())) {
            try {
                set_time_limit(150);
                $scanned = ImageText::read($file->getRealPath(), 'scan.pdf');
                $text = ImageText::toParagraphs($scanned) ?: null;
                $abstract = ImageText::abstractFrom($scanned);
            } catch (\RuntimeException $e) {
                report($e); // saving the paper matters more than its OCR text
            }
        }
        $out = ['full_text' => $text, 'pdf_path' => $file->store('papers', $disk)];
        if (blank($attrs['abstract'] ?? null) && $abstract) {
            $out['abstract'] = $abstract;
        }

        return $out;
    }

    /** Re-run the overlap check after the paper's text changed. */
    public static function checkSimilarity(Paper $paper): void
    {
        $paper->forceFill(['similarity' => $paper->full_text ? Similarity::check($paper) : null])->saveQuietly();
    }
}
