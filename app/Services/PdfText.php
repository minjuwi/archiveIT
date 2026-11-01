<?php

namespace App\Services;

/** Pulls plain text out of a PDF so it can be searched. Needs: composer require smalot/pdfparser */
class PdfText
{
    public static function fromPath(string $path): ?string
    {
        return self::run(fn ($parser) => $parser->parseFile($path));
    }

    public static function fromContent(string $binary): ?string
    {
        return self::run(fn ($parser) => $parser->parseContent($binary));
    }

    /** Best-effort: the text between the "Abstract" heading and the next section (Keywords, Chapter 1, ...). */
    public static function abstract(?string $text): ?string
    {
        if (! $text) {
            return null;
        }
        $stop = 'key\s*words?|index\s+terms|acknowledg(?:e)?ments?|table\s+of\s+contents|dedication|list\s+of\s+(?:tables|figures)|chapter\s+(?:1|i|one)\b';
        if (! preg_match_all('/\babstract\b\s*[:.\-–—]?\s*(.+?)(?=\b(?:' . $stop . ')|$)/isu', $text, $m)) {
            return null;
        }
        foreach ($m[1] as $candidate) {
            $candidate = trim($candidate);
            if (mb_strlen($candidate) < 150) {
                continue; // a table-of-contents line, not the abstract
            }
            if (mb_strlen($candidate) > 3000) {
                $candidate = mb_substr($candidate, 0, 3000);
                $cut = mb_strrpos($candidate, '. ');
                if ($cut !== false && $cut > 1500) {
                    $candidate = mb_substr($candidate, 0, $cut + 1);
                }
            }

            return $candidate;
        }

        return null;
    }

    private static function run(callable $parse): ?string
    {
        if (! class_exists(\Smalot\PdfParser\Parser::class)) {
            return null;
        }
        try {
            $text = $parse(new \Smalot\PdfParser\Parser())->getText();
            $text = str_replace("\0", '', mb_convert_encoding($text, 'UTF-8', 'UTF-8'));
            $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

            return $text === '' ? null : mb_substr($text, 0, 1500000);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
