<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Paper extends Model
{
    protected $fillable = [
        'title', 'type', 'year', 'adviser', 'program_id', 'abstract', 'pdf_path',
        'published', 'full_text', 'title_key', 'status', 'submitted_by',
        'embargo_until', 'access', 'similarity', 'published_at', 'call_number', 'copy_status',
    ];

    /** Workflow states and the label shown for each. */
    public const STATUSES = [
        'draft' => 'Draft', 'submitted' => 'Awaiting review', 'revision' => 'Needs revision',
        'approved' => 'Approved', 'declined' => 'Declined', 'published' => 'Published',
    ];

    /** Who may open the full PDF. null on a paper means "use the site default". */
    public const ACCESS = ['public' => 'Anyone', 'members' => 'Signed-in users', 'private' => 'Library staff and the submitting student only'];

    /** The printed copy in the library. null = no printed copy recorded. */
    public const COPY_STATUSES = ['available' => 'Available on the shelf', 'borrowed' => 'Borrowed', 'missing' => 'Missing'];

    protected function casts(): array
    {
        return ['published' => 'boolean', 'embargo_until' => 'date', 'similarity' => 'array', 'published_at' => 'datetime'];
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function authors()
    {
        return $this->belongsToMany(Author::class, 'author_paper')->orderBy('author_paper.position');
    }

    public function keywords()
    {
        return $this->belongsToMany(Keyword::class, 'keyword_paper')->orderBy('keyword_paper.position');
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class)->latest()->latest('id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function isOwnedBy(?User $u): bool
    {
        return $u !== null && $this->submitted_by === $u->id;
    }

    /** Staff (admins and librarians) and the student who submitted it. */
    public function isInsider(?User $u): bool
    {
        return $u !== null && ($u->isStaff() || $this->isOwnedBy($u));
    }

    /** The student who submitted it can see a submission before it is public; staff see everything. */
    public function canView(?User $u): bool
    {
        return $this->published || $this->isInsider($u);
    }

    /** Students can change their own submission until it is approved. */
    public function editableBy(?User $u): bool
    {
        return $this->isOwnedBy($u) && in_array($this->status, ['submitted', 'revision', 'declined'], true);
    }

    public function effectiveAccess(): string
    {
        return $this->access ?: (config('archiveit.pdf_requires_login') ? 'members' : 'public');
    }

    public function underEmbargo(): bool
    {
        return $this->embargo_until !== null && $this->embargo_until->isFuture();
    }

    /** Why $u cannot open the PDF: null (allowed), 'login', 'embargo' or 'private'. */
    public function pdfLock(?User $u): ?string
    {
        if ($this->isInsider($u)) {
            return null;
        }
        if ($this->underEmbargo()) {
            return 'embargo';
        }

        return match ($this->effectiveAccess()) {
            'public' => null,
            'private' => 'private',
            default => $u ? null : 'login',
        };
    }

    /** Count a page view or PDF download, in the running total and in the per-day table. */
    public function recordHit(string $column): void
    {
        static::whereKey($this->id)->increment($column);
        $day = now()->toDateString();
        DB::table('paper_stats')->insertOrIgnore(['paper_id' => $this->id, 'day' => $day]);
        DB::table('paper_stats')->where(['paper_id' => $this->id, 'day' => $day])->increment($column);
    }

    /** Papers missing something a complete record should have (the librarian's "Needs attention" list). */
    public function scopeNeedsAttention(Builder $q): Builder
    {
        return $q->where(fn (Builder $w) => $w
            ->whereNull('papers.pdf_path')
            ->orWhereNull('papers.abstract')->orWhere('papers.abstract', '')
            ->orWhereNull('papers.program_id')
            ->orWhereNull('papers.adviser')->orWhere('papers.adviser', '')
            ->orWhereDoesntHave('keywords'));
    }

    /** What is missing, in words: ["PDF", "keywords", ...]. Needs keywords loaded or counted. */
    public function missingItems(): array
    {
        return array_keys(array_filter([
            'PDF' => ! $this->pdf_path,
            'abstract' => blank($this->abstract),
            'keywords' => isset($this->keywords_count) ? ! $this->keywords_count : $this->keywords->isEmpty(),
            'program' => ! $this->program_id,
            'adviser' => blank($this->adviser),
        ]));
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('papers.published', true);
    }

    public function scopeLatestFirst(Builder $q): Builder
    {
        return $q->orderByDesc('papers.year')->orderByDesc('papers.id');
    }

    public static function needle(string $term): string
    {
        return '%' . addcslashes(mb_strtolower($term), '\\%_') . '%';
    }

    public function scopeSearch(Builder $q, string $term): Builder
    {
        $n = self::needle($term);
        return $q->where(fn (Builder $w) => $w
            ->whereRaw('LOWER(papers.title) LIKE ?', [$n])
            ->orWhereRaw('LOWER(papers.abstract) LIKE ?', [$n])
            ->orWhereRaw('LOWER(papers.adviser) LIKE ?', [$n])
            ->orWhereRaw('LOWER(papers.full_text) LIKE ?', [$n])
            ->orWhereHas('authors', fn ($a) => $a->whereRaw('LOWER(authors.name) LIKE ?', [$n]))
            ->orWhereHas('keywords', fn ($k) => $k->whereRaw('LOWER(keywords.name) LIKE ?', [$n])));
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'thesis' ? 'Thesis' : 'Capstone project';
    }

    /** Sync one-per-line authors / comma-separated keywords, keeping the entered order. */
    public function syncNames(string $authors, string $keywords): void
    {
        // Surrounding and repeated spaces (including no-break spaces pasted from Word or a PDF) never become part of a name.
        $clean = fn (string $name) => trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $name) ?? $name);

        foreach ([[$authors, '/\R/', Author::class, 'authors'], [$keywords, '/,/', Keyword::class, 'keywords']] as [$text, $split, $model, $rel]) {
            $ids = [];
            foreach (collect(preg_split($split, $text))->map($clean)->filter() as $name) {
                $slug = Str::slug($name) ?: substr(sha1($name), 0, 12);
                $id = $model::firstOrCreate(['slug' => $slug], ['name' => $name])->id;
                $ids[$id] ??= ['position' => count($ids)]; // a repeat ("IoT" after "iot") keeps the first one's place
            }
            $this->$rel()->sync($ids);
        }
    }

    // ---- Scholar-style features -------------------------------------------------

    public function citedBy()
    {
        return $this->belongsToMany(Paper::class, 'paper_citations', 'cited_paper_id', 'citing_paper_id');
    }

    public function cites()
    {
        return $this->belongsToMany(Paper::class, 'paper_citations', 'citing_paper_id', 'cited_paper_id');
    }

    public static function titleKey(string $title): string
    {
        return preg_replace('/[^a-z0-9]+/', '', mb_strtolower($title)) ?: substr(sha1($title), 0, 16);
    }

    /** Papers that share keywords with this one, most shared first. */
    public function relatedQuery(): Builder
    {
        $ids = $this->keywords()->pluck('keywords.id');

        return static::query()->published()->where('papers.id', '!=', $this->id)
            ->whereHas('keywords', fn ($q) => $q->whereIn('keywords.id', $ids))
            ->withCount(['keywords as shared_keywords' => fn ($q) => $q->whereIn('keywords.id', $ids)])
            ->orderByDesc('shared_keywords');
    }

    /** Link papers automatically when one paper's PDF text mentions another paper's title. */
    public function autoCite(): void
    {
        if (mb_strlen($this->title) >= 15) {
            $citing = static::whereNotNull('full_text')->where('papers.id', '!=', $this->id)
                ->whereRaw('LOWER(papers.full_text) LIKE ?', [self::needle($this->title)])->pluck('papers.id');
            if ($citing->isNotEmpty()) {
                $this->citedBy()->syncWithoutDetaching($citing->all());
            }
        }
        $text = mb_strtolower((string) $this->full_text);
        if ($text === '') {
            return;
        }
        $ids = static::published()->where('papers.id', '!=', $this->id)->get(['papers.id', 'papers.title'])
            ->filter(fn ($p) => mb_strlen($p->title) >= 15 && str_contains($text, mb_strtolower($p->title)))->pluck('id');
        if ($ids->isNotEmpty()) {
            $this->cites()->syncWithoutDetaching($ids->all());
        }
    }

    /** "Dela Cruz, Juan" or "Juan Dela Cruz" -> ['Dela Cruz', 'Juan']. */
    public static function nameParts(string $name): array
    {
        $n = trim($name);
        if (str_contains($n, ',')) {
            return array_map('trim', explode(',', $n, 2));
        }
        $parts = preg_split('/\s+/', $n);
        $last = array_pop($parts);

        return [$last, implode(' ', $parts)];
    }

    private static function initials(string $first): string
    {
        return collect(preg_split('/[\s\-]+/', $first, -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)) . '.')->join(' ');
    }

    private function kind(): string
    {
        return $this->type === 'thesis' ? "Bachelor's thesis" : 'Capstone project';
    }

    public function apaAuthors(): string
    {
        $names = $this->authors->map(function ($a) {
            [$last, $first] = self::nameParts($a->name);
            $initials = self::initials($first);

            return trim($last . ($initials ? ', ' . $initials : ''));
        })->all();

        return match (count($names)) {
            0 => config('archiveit.campus'),
            1 => $names[0],
            2 => $names[0] . ', & ' . $names[1],
            default => implode(', ', array_slice($names, 0, -1)) . ', & ' . end($names),
        };
    }

    /** APA 7 reference. $html = true wraps the title in <em> and escapes everything. */
    public function apa(bool $html = false): string
    {
        $e = fn ($v) => $html ? e($v) : $v;
        $title = $html ? '<em>' . e($this->title) . '</em>' : $this->title;

        return $e($this->apaAuthors()) . " ({$this->year}). {$title} [{$this->kind()}, " . $e(config('archiveit.campus')) . ']. ArchiveIT. ' . $e(route('papers.show', $this));
    }

    /** MLA 9: first author inverted, "et al." from three authors. */
    public function mla(bool $html = false): string
    {
        $names = $this->authors->map(fn ($a) => self::nameParts($a->name))->values();
        $full = fn ($p) => trim($p[1] . ' ' . $p[0]);
        $first = $names->isEmpty() ? '' : trim($names[0][0] . ($names[0][1] !== '' ? ', ' . $names[0][1] : ''));
        $who = match ($names->count()) {
            0 => '',
            1 => $first . '. ',
            2 => $first . ', and ' . $full($names[1]) . '. ',
            default => $first . ', et al. ',
        };
        $e = fn ($v) => $html ? e($v) : $v;
        $title = $html ? '<em>' . e($this->title) . '</em>' : $this->title;

        return $e($who) . $title . '. ' . $e("{$this->year}. " . config('archiveit.campus') . ", {$this->kind()}. ArchiveIT, " . route('papers.show', $this) . '.');
    }

    /** IEEE: initials first, quoted title. */
    public function ieee(bool $html = false): string
    {
        $names = $this->authors->map(function ($a) {
            [$last, $first] = self::nameParts($a->name);

            return trim(self::initials($first) . ' ' . $last);
        })->values()->all();
        $who = match (count($names)) {
            0 => '',
            1, 2 => implode(' and ', $names),
            default => implode(', ', array_slice($names, 0, -1)) . ', and ' . end($names),
        };
        $text = ($who !== '' ? $who . ', ' : '') . "\u{201C}{$this->title},\u{201D} {$this->kind()}, " . config('archiveit.campus')
            . ", {$this->year}. [Online]. Available: " . route('papers.show', $this);

        return $html ? e($text) : $text;
    }

    public function bibtexKey(): string
    {
        $last = $this->authors->first() ? self::nameParts($this->authors->first()->name)[0] : 'archiveit';
        $word = collect(preg_split('/\W+/u', mb_strtolower($this->title)))->first(fn ($w) => mb_strlen($w) > 3) ?? 'paper';

        return Str::slug($last, '') . $this->year . Str::slug($word, '');
    }

    public function bibtex(): string
    {
        $esc = fn ($v) => str_replace(['{', '}'], ['\{', '\}'], (string) $v);
        $fields = array_filter([
            'author' => $this->authors->map(fn ($a) => implode(', ', array_filter(self::nameParts($a->name))))->join(' and '),
            'title' => '{' . $esc($this->title) . '}', // double braces keep the capitalisation
            'school' => $esc(config('archiveit.campus')),
            'type' => $this->kind(),
            'year' => (string) $this->year,
            'url' => route('papers.show', $this),
            'keywords' => $esc($this->keywords->pluck('name')->join(', ')),
            'abstract' => $esc($this->abstract),
        ], fn ($v) => $v !== '');

        return "@mastersthesis{{$this->bibtexKey()},\n"
            . collect($fields)->map(fn ($v, $k) => "  {$k} = {{$v}}")->join(",\n") . "\n}\n";
    }

    public function ris(): string
    {
        $rows = [['TY', 'THES']];
        foreach ($this->authors as $a) {
            $rows[] = ['AU', implode(', ', array_filter(self::nameParts($a->name)))];
        }
        array_push($rows, ['TI', $this->title], ['PY', (string) $this->year], ['PB', config('archiveit.campus')], ['M3', $this->kind()], ['UR', route('papers.show', $this)]);
        foreach ($this->keywords as $k) {
            $rows[] = ['KW', $k->name];
        }
        if ($this->abstract) {
            $rows[] = ['AB', preg_replace('/\s+/', ' ', $this->abstract)];
        }
        $rows[] = ['ER', ''];

        return collect($rows)->map(fn ($r) => rtrim("{$r[0]}  - {$r[1]}"))->join("\r\n") . "\r\n";
    }
}
