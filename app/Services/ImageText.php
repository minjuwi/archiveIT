<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

/** Image to text (OCR). Messages from RuntimeException are safe to show to visitors. */
class ImageText
{
    /** OCR.space's free plan rejects bigger files (and reads only the first 3 pages of a PDF). */
    public const OCRSPACE_FREE_MAX_BYTES = 1024 * 1024;

    /** $name is the original file name; its extension tells the OCR service what kind of file it is (image or PDF). */
    public static function read(string $path, string $name = 'image.jpg'): string
    {
        return match (config('archiveit.ocr.driver')) {
            'ocrspace' => self::ocrSpace($path, $name),
            default => self::tesseract($path, $name),
        };
    }

    /** A friendly reason the file is too big for the OCR service, or null when it is fine. */
    public static function sizeProblem(int $bytes): ?string
    {
        if (config('archiveit.ocr.driver') === 'ocrspace' && $bytes > self::OCRSPACE_FREE_MAX_BYTES) {
            return 'The OCR service only reads files up to 1 MB. Crop the photo to the abstract, or take a screenshot of just that page.';
        }

        return null;
    }

    /**
     * The abstract from OCR text: the part after an "Abstract" heading when there is one,
     * otherwise all the text, joined back into paragraphs. Null when there is barely any text.
     */
    public static function abstractFrom(string $text): ?string
    {
        $paragraphs = self::toParagraphs($text);
        if (mb_strlen($paragraphs) < 40) {
            return null;
        }

        return PdfText::abstract(preg_replace('/\s+/u', ' ', $paragraphs))
            ?? trim(preg_replace('/^\s*abstract\s*[:.\-–—]?\s*/iu', '', $paragraphs));
    }

    /** OCR returns one line per printed line: rejoin them, mend words split with a hyphen, keep blank-line paragraph breaks. */
    public static function toParagraphs(string $text): string
    {
        $text = preg_replace('/(\p{L})-\R\s*(\p{Ll})/u', '$1$2', str_replace("\r", '', $text)); // "informa-\ntion" -> "information"
        $paragraphs = preg_split('/\n\s*\n/u', $text);

        return trim(collect($paragraphs)
            ->map(fn ($p) => trim(preg_replace('/\s+/u', ' ', $p)))
            ->filter()->join("\n\n"));
    }

    private static function tesseract(string $path, string $name): string
    {
        if (str_ends_with(strtolower($name), '.pdf')) {
            throw new RuntimeException('Scanned PDFs can only be read with the OCR.space service (OCR_DRIVER=ocrspace). Use a photo or screenshot of the abstract page instead.');
        }
        $bin = config('archiveit.ocr.tesseract_path') ?: 'tesseract';
        $process = new Process([$bin, $path, 'stdout', '-l', config('archiveit.ocr.lang', 'eng')]);
        $process->setTimeout(40);

        try {
            $process->run();
        } catch (\Throwable $e) {
            throw new RuntimeException('Reading text from images is not set up yet: Tesseract was not found. Set TESSERACT_PATH in .env.');
        }
        if (! $process->isSuccessful()) {
            report(new RuntimeException($process->getErrorOutput()));
            throw new RuntimeException('The image could not be read. Try a clearer, well-lit photo.');
        }

        return trim($process->getOutput());
    }

    private static function ocrSpace(string $path, string $name): string
    {
        $key = config('archiveit.ocr.ocrspace_key');
        if (! $key) {
            throw new RuntimeException('Reading text from images is not set up yet: add OCRSPACE_API_KEY to .env.');
        }
        $isPdf = str_ends_with(strtolower($name), '.pdf');
        $res = Http::timeout($isPdf ? 90 : 40)
            ->attach('file', file_get_contents($path), $isPdf ? 'scan.pdf' : 'image.' . (pathinfo($name, PATHINFO_EXTENSION) ?: 'jpg'))
            ->post('https://api.ocr.space/parse/image', array_filter([
                'apikey' => $key,
                'language' => config('archiveit.ocr.lang', 'eng'),
                'OCREngine' => 2,
                'scale' => 'true',
                'filetype' => $isPdf ? 'PDF' : null,
            ]));
        if (! $res->ok() || $res->json('IsErroredOnProcessing')) {
            report(new RuntimeException('OCR.space: ' . json_encode($res->json('ErrorMessage'))));
            throw new RuntimeException('The image could not be read. Try a smaller or clearer photo.');
        }

        return trim(collect($res->json('ParsedResults', []))->pluck('ParsedText')->join("\n"));
    }

    /** Turn OCR output into a short search query: the longest of the first few lines, at most 10 words. */
    public static function toQuery(string $text): string
    {
        $lines = collect(preg_split('/\R/u', $text))
            ->map(fn ($l) => trim(preg_replace('/\s+/u', ' ', preg_replace('/[^\p{L}\p{N}\s\'\-:,&]/u', ' ', $l))))
            ->filter(fn ($l) => count(preg_split('/\s+/u', $l)) >= 2)
            ->take(8)->values();

        $best = $lines->sortByDesc(fn ($l) => count(preg_split('/\s+/u', $l)))->first()
            ?? trim(preg_replace('/\s+/u', ' ', $text));

        return Str::words($best, 10, '');
    }
}
