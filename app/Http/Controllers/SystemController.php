<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\SiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Admin > Settings (site switches) and Admin > Backup (download the database as JSON files). */
class SystemController extends Controller
{
    /** Tables in the backup. Users leave out password hashes and sign-in tokens. */
    private const TABLES = [
        'programs', 'papers', 'authors', 'author_paper', 'keywords', 'keyword_paper', 'paper_citations', 'paper_reviews',
        'paper_stats', 'users', 'library_folders', 'library_items', 'saved_searches', 'recent_views', 'settings', 'audit_logs',
    ];

    public function settings()
    {
        return view('admin.settings', ['options' => SiteSettings::OPTIONS, 'current' => SiteSettings::current()]);
    }

    public function saveSettings(Request $request)
    {
        $changed = SiteSettings::save(collect(SiteSettings::OPTIONS)->keys()->mapWithKeys(fn ($k) => [$k => $request->boolean($k)])->all());
        if ($changed) {
            AuditLog::record('settings.updated', null, implode(', ', $changed));
        }

        return back()->with('status', $changed ? 'Settings saved: ' . implode(', ', $changed) . '.' : 'Nothing changed.');
    }

    public function backup()
    {
        return view('admin.backup', ['tables' => collect(self::TABLES)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])]);
    }

    /** A ZIP with one JSON file per table, plus a list of the PDF files (those stay in storage). */
    public function downloadBackup()
    {
        set_time_limit(180);
        $stamp = now()->format('Y-m-d_His');
        $zipPath = tempnam(sys_get_temp_dir(), 'archiveit-backup');
        $zip = new \ZipArchive();
        abort_unless($zip->open($zipPath, \ZipArchive::OVERWRITE) === true, 500, 'Could not create the backup file.');

        $counts = [];
        foreach (self::TABLES as $table) {
            $rows = DB::table($table)->get()->map(function ($row) use ($table) {
                $row = (array) $row;
                if ($table === 'users') {
                    unset($row['password'], $row['remember_token']); // never put passwords in a download
                }

                return $row;
            });
            $counts[$table] = $rows->count();
            $zip->addFromString("{$table}.json", $rows->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
        $pdfs = DB::table('papers')->whereNotNull('pdf_path')->orderBy('id')->get(['id', 'title', 'pdf_path'])
            ->map(fn ($p) => "{$p->id}\t{$p->pdf_path}\t{$p->title}")->join("\n");
        $zip->addFromString('pdf-files.txt', "paper id\tfile in storage (" . config('archiveit.pdf_disk') . ")\ttitle\n{$pdfs}\n");
        $zip->addFromString('README.txt', "ArchiveIT backup made " . now()->toDayDateTimeString() . "\n\n"
            . "One JSON file per database table. Password hashes and sign-in tokens are not included.\n"
            . "PDF files are not inside this ZIP; pdf-files.txt lists where each one is stored.\n\n"
            . collect($counts)->map(fn ($n, $t) => str_pad($t, 18) . "{$n} rows")->join("\n") . "\n");
        $zip->close();
        AuditLog::record('backup.downloaded', null, 'Backup downloaded (' . array_sum($counts) . ' rows)');

        return response()->download($zipPath, "archiveit-backup-{$stamp}.zip", ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }
}
