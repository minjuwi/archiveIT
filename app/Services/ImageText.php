<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

/** Image to text (OCR). Messages from RuntimeException are safe to show to visitors. */
class ImageText
{
    public static function read(string $path): string
    {
        return match (config('archiveit.ocr.driver')) {
            'ocrspace' => self::ocrSpace($path),
            default => self::tesseract($path),
        };
    }

    private static function tesseract(string $path): string
    {
        $bin = config('archiveit.ocr.tesseract_path') ?: 'tesseract';
        $process = new Process([$bin, $path, 'stdout', '-l', config('archiveit.ocr.lang', 'eng')]);
        $process->setTimeout(40);

        try {
            $process->run();
        } catch (\Throwable $e) {
            throw new RuntimeException('Image search is not set up yet: Tesseract was not found. Set TESSERACT_PATH in .env.');
        }
        if (! $process->isSuccessful()) {
            report(new RuntimeException($process->getErrorOutput()));
            throw new RuntimeException('The image could not be read. Try a clearer, well-lit photo.');
        }

        return trim($process->getOutput());
    }

    private static function ocrSpace(string $path): string
    {
        $key = config('archiveit.ocr.ocrspace_key');
        if (! $key) {
            throw new RuntimeException('Image search is not set up yet: add OCRSPACE_API_KEY to .env.');
        }
        $res = Http::timeout(40)
            ->attach('file', file_get_contents($path), 'image.jpg')
            ->post('https://api.ocr.space/parse/image', [
                'apikey' => $key,
                'language' => config('archiveit.ocr.lang', 'eng'),
                'OCREngine' => 2,
                'scale' => 'true',
            ]);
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
