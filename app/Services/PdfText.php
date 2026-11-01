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
