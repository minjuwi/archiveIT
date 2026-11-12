<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Keyword;
use App\Models\Paper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The sample papers are made-up PDF manuscripts for demos, kept outside the project and uploaded through
 * Admin > Papers > Add paper like any paper. This command removes them again: every page of a sample PDF carries the
 * note below, so the papers made from them are found by their PDF text, whatever title they were given.
 */
class SamplePapers extends Command
{
    protected $signature = 'archiveit:sample-papers {--remove : Delete every paper made from a sample PDF, with its PDF file and the author names and keywords only those papers used}';
    protected $description = 'Remove the papers uploaded from the sample PDFs (with --remove)';

    public const MARKER = 'Sample manuscript for the ArchiveIT repository - made-up content, not a real study';

    public function handle(): int
    {
        if (! $this->option('remove')) {
            $this->line('Sample papers are added like any paper: upload the sample PDFs one by one through Admin > Papers > Add paper.');
            $this->line('To delete them again, run: php artisan archiveit:sample-papers --remove');

            return self::SUCCESS;
        }

        $papers = Paper::whereNull('submitted_by')->whereRaw('LOWER(full_text) LIKE ?', [Paper::needle(self::MARKER)])->get();
        $ids = $papers->modelKeys();
        $onlyThese = fn (string $model) => $model::whereHas('papers', fn ($q) => $q->whereIn('papers.id', $ids))
            ->whereDoesntHave('papers', fn ($q) => $q->whereNotIn('papers.id', $ids))->pluck('id');
        $authors = $onlyThese(Author::class);   // worked out before the papers (and their links) are gone
        $keywords = $onlyThese(Keyword::class);
        $disk = Storage::disk(config('archiveit.pdf_disk'));
        foreach ($papers as $paper) {
            if ($paper->pdf_path) {
                $disk->delete($paper->pdf_path);
            }
            AuditLog::record('paper.deleted', $paper, "{$paper->title} (sample paper)");
            $paper->delete(); // its citations go with it
        }
        Author::whereIn('id', $authors)->delete();
        Keyword::whereIn('id', $keywords)->delete();
        $n = $papers->count();
        $this->info("Removed {$n} sample " . Str::plural('paper', $n) . ", plus {$authors->count()} author names and {$keywords->count()} keywords no other paper uses.");

        return self::SUCCESS;
    }
}
