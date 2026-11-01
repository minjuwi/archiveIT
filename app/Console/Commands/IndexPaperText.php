<?php

namespace App\Console\Commands;

use App\Models\Paper;
use App\Services\PdfText;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class IndexPaperText extends Command
{
    protected $signature = 'papers:index-text {--all : Re-index papers that already have text}';
    protected $description = 'Extract text from stored PDFs for full-text search and detect citations between papers';

    public function handle(): int
    {
        if (! class_exists(\Smalot\PdfParser\Parser::class)) {
            $this->error('Run "composer require smalot/pdfparser" first.');
            return self::FAILURE;
        }
        $disk = Storage::disk(config('archiveit.pdf_disk'));
        $query = Paper::whereNotNull('pdf_path')->when(! $this->option('all'), fn ($q) => $q->whereNull('full_text'));

        $n = 0;
        foreach ($query->cursor() as $paper) {
            if (! $disk->exists($paper->pdf_path)) {
                $this->warn("Missing file for #{$paper->id}");
                continue;
            }
            $text = PdfText::fromContent($disk->get($paper->pdf_path));
            $paper->forceFill(['full_text' => $text, 'abstract' => $paper->abstract ?: PdfText::abstract($text)])->save();
            $paper->autoCite();
            $n++;
        }
        $this->info("Indexed {$n} paper(s).");

        return self::SUCCESS;
    }
}
