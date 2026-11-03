<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Paper;
use App\Models\Program;
use App\Services\PaperUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Back-fill old theses from a spreadsheet: one CSV row per paper, plus the PDFs
 * named in its `pdf` column uploaded in the same form.
 */
class ImportController extends Controller
{
    private const COLUMNS = ['title', 'type', 'year', 'authors', 'adviser', 'program', 'keywords', 'abstract', 'pdf'];

    public function form()
    {
        return view('admin.import', ['columns' => self::COLUMNS]);
    }

    public function template()
    {
        $rows = [self::COLUMNS, [
            'Mobile Attendance Monitoring System', 'capstone', '2024', 'Dela Cruz, Juan; Santos, Maria', 'Prof. Reyes',
            'Bachelor of Science in Information Technology', 'attendance, mobile, QR code', 'This study…', 'attendance.pdf',
        ]];
        $out = fopen('php://temp', 'r+');
        foreach ($rows as $r) {
            fputcsv($out, $r);
        }
        rewind($out);

        return response(stream_get_contents($out), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="archiveit-import-template.csv"',
        ]);
    }

    public function run(Request $request)
    {
        $request->validate([
            'csv' => 'required|file|mimes:csv,txt|max:5120',
            'pdfs' => 'nullable|array|max:200',
            'pdfs.*' => 'file|mimes:pdf|max:20480',
        ], ['csv.required' => 'Choose the CSV file.']);

        $pdfs = collect($request->file('pdfs', []))->keyBy(fn ($f) => mb_strtolower($f->getClientOriginalName()));
        $rows = $this->readCsv($request->file('csv')->getRealPath());
        if (isset($rows['error'])) {
            return back()->withErrors(['csv' => $rows['error']]);
        }
        $publish = $request->boolean('published');
        $programs = Program::all()->keyBy(fn ($p) => mb_strtolower($p->name));
        $report = ['created' => 0, 'skipped' => []];

        foreach ($rows as $line => $row) {
            $problem = $this->problem($row);
            if (! $problem && Paper::where('title_key', Paper::titleKey($row['title']))->where('year', (int) $row['year'])->exists()) {
                $problem = 'a paper with this title and year already exists';
            }
            $file = ($row['pdf'] ?? '') !== '' ? $pdfs->get(mb_strtolower(basename($row['pdf']))) : null;
            if (! $problem && ($row['pdf'] ?? '') !== '' && ! $file) {
                $problem = "PDF “{$row['pdf']}” was not among the uploaded files";
            }
            if ($problem) {
                $report['skipped'][] = "Row {$line}: {$problem}.";
                continue;
            }

            $programName = trim($row['program'] ?? '');
            $program = $programName === '' ? null : ($programs[mb_strtolower($programName)] ??= Program::create(['name' => $programName, 'slug' => Str::slug($programName)]));
            $attrs = [
                'title' => trim($row['title']),
                'type' => mb_strtolower(trim($row['type'])),
                'year' => (int) $row['year'],
                'adviser' => trim($row['adviser'] ?? '') ?: null,
                'program_id' => $program?->id,
                'abstract' => trim($row['abstract'] ?? '') ?: null,
                'title_key' => Paper::titleKey($row['title']),
                'published' => $publish,
                'status' => $publish ? 'published' : 'draft',
                'published_at' => $publish ? now() : null,
            ];
            if ($file) {
                $attrs += PaperUpload::attrs($file, null, $attrs);
            }
            DB::transaction(function () use ($attrs, $row) {
                $paper = Paper::create($attrs);
                // Authors are separated by semicolons in the CSV ("Dela Cruz, Juan; Santos, Maria").
                $paper->syncNames(str_replace(';', "\n", $row['authors']), $row['keywords'] ?? '');
                $paper->autoCite();
            });
            $report['created']++;
        }
        AuditLog::record('import.csv', null, "Imported {$report['created']} paper(s), skipped " . count($report['skipped']));

        return redirect()->route('admin.import')->with('report', $report);
    }

    /** Rows keyed by their line number in the file, with lower-cased header names. */
    private function readCsv(string $path): array
    {
        $fh = fopen($path, 'r');
        $first = fgets($fh);
        rewind($fh);
        $delim = substr_count((string) $first, ';') > substr_count((string) $first, ',') ? ';' : ','; // Excel in some locales saves with ;
        $header = fgetcsv($fh, 0, $delim);
        if (! $header) {
            return ['error' => 'The CSV file is empty.'];
        }
        $header = array_map(fn ($h) => mb_strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $header);
        if ($missing = array_diff(['title', 'type', 'year', 'authors'], $header)) {
            return ['error' => 'The CSV is missing these columns: ' . implode(', ', $missing) . '. Download the template to see the layout.'];
        }
        $rows = [];
        $line = 1;
        while (($cells = fgetcsv($fh, 0, $delim)) !== false) {
            $line++;
            if (count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }
            $rows[$line] = array_combine($header, array_pad(array_slice($cells, 0, count($header)), count($header), ''));
        }
        fclose($fh);

        return $rows ?: ['error' => 'The CSV has a header row but no papers.'];
    }

    private function problem(array $row): ?string
    {
        return match (true) {
            trim($row['title'] ?? '') === '' => 'title is empty',
            mb_strlen($row['title']) > 255 => 'title is longer than 255 characters',
            ! in_array(mb_strtolower(trim($row['type'] ?? '')), ['thesis', 'capstone'], true) => 'type must be “thesis” or “capstone”',
            ! ctype_digit(trim($row['year'] ?? '')) || (int) $row['year'] < 1900 || (int) $row['year'] > 2100 => 'year must be a 4-digit year',
            trim($row['authors'] ?? '') === '' => 'authors is empty',
            default => null,
        };
    }
}
