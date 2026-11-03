<?php

namespace App\Console\Commands;

use App\Models\Paper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CheckPdfStorage extends Command
{
    protected $signature = 'papers:storage-check {--move-from= : Copy every paper PDF from this disk (e.g. local) to the PDF disk}';
    protected $description = 'Test that PDF storage works (write, read, delete), and optionally move existing PDFs onto it';

    public function handle(): int
    {
        $name = config('archiveit.pdf_disk');
        $disk = Storage::disk($name);
        $this->line("PDF disk: {$name}");
        try {
            $probe = 'papers/.storage-check-' . bin2hex(random_bytes(4));
            $disk->put($probe, 'ok');
            $read = $disk->get($probe);
            $disk->delete($probe);
        } catch (\Throwable $e) {
            $this->error('Storage is not working: ' . $e->getMessage());
            $this->line('Check the SUPABASE_STORAGE_* values in .env and that the bucket exists.');

            return self::FAILURE;
        }
        if ($read !== 'ok') {
            $this->error('Wrote a test file but read back something else.');

            return self::FAILURE;
        }
        $this->info('Write, read and delete all work.');

        if ($from = $this->option('move-from')) {
            $src = Storage::disk($from);
            $moved = $missing = 0;
            foreach (Paper::whereNotNull('pdf_path')->cursor() as $p) {
                if ($disk->exists($p->pdf_path)) {
                    continue;
                }
                if (! $src->exists($p->pdf_path)) {
                    $this->warn("#{$p->id}: {$p->pdf_path} is not on the {$from} disk");
                    $missing++;
                    continue;
                }
                $disk->writeStream($p->pdf_path, $src->readStream($p->pdf_path));
                $moved++;
            }
            $this->info("Copied {$moved} PDF(s) from {$from}; {$missing} missing. The originals were left in place.");
        }

        return self::SUCCESS;
    }
}
