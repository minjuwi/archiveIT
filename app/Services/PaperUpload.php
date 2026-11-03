<?php

namespace App\Services;

use App\Models\Paper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Stores a paper's PDF and pulls its text, for the admin form, student submissions and bulk import. */
class PaperUpload
{
    /** Attributes to save on the paper: pdf_path, full_text and (if $attrs has none) an abstract from the PDF. */
    public static function attrs(UploadedFile $file, ?Paper $old = null, array $attrs = []): array
    {
        $disk = config('archiveit.pdf_disk');
        if ($old?->pdf_path) {
            Storage::disk($disk)->delete($old->pdf_path);
        }
        $text = PdfText::fromPath($file->getRealPath());
        $out = ['full_text' => $text, 'pdf_path' => $file->store('papers', $disk)];
        if (blank($attrs['abstract'] ?? null) && $text) {
            $out['abstract'] = PdfText::abstract($text);
        }

        return $out;
    }

    /** Re-run the overlap check after the paper's text changed. */
    public static function checkSimilarity(Paper $paper): void
    {
        $paper->forceFill(['similarity' => $paper->full_text ? Similarity::check($paper) : null])->saveQuietly();
    }
}
