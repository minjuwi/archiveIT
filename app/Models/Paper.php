<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Models\SearchAlert;
use App\Notifications\PaperMatchedAlert;
use App\Services\PaperSearch;
use Illuminate\Support\Str;

class Paper extends Model
{
    protected $fillable = [
        'title', 'type', 'year', 'adviser', 'program_id', 'abstract', 'pdf_path',
        'published', 'full_text', 'title_key',
    ];

    protected function casts(): array
    {
        return ['published' => 'boolean'];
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
        foreach ([[$authors, '/\R/', Author::class, 'authors'], [$keywords, '/,/', Keyword::class, 'keywords']] as [$text, $split, $model, $rel]) {
            $ids = [];
            foreach (collect(preg_split($split, $text))->map('trim')->filter()->unique()->values() as $i => $name) {
                $slug = Str::slug($name) ?: substr(sha1($name), 0, 12);
                $ids[$model::firstOrCreate(['slug' => $slug], ['name' => $name])->id] = ['position' => $i];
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

    public function apaAuthors(): string
    {
        $names = $this->authors->map(function ($a) {
            $n = trim($a->name);
            if (str_contains($n, ',')) {
                [$last, $first] = array_map('trim', explode(',', $n, 2));
            } else {
                $parts = preg_split('/\s+/', $n);
                $last = array_pop($parts);
                $first = implode(' ', $parts);
            }
            $initials = collect(preg_split('/[\s\-]+/', $first, -1, PREG_SPLIT_NO_EMPTY))
                ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)) . '.')->join(' ');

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
        $kind = $this->type === 'thesis' ? "Bachelor's thesis" : 'Capstone project';
        $e = fn ($v) => $html ? e($v) : $v;
        $title = $html ? '<em>' . e($this->title) . '</em>' : $this->title;

        return $e($this->apaAuthors()) . " ({$this->year}). {$title} [{$kind}, " . $e(config('archiveit.campus')) . ']. ArchiveIT. ' . $e(route('papers.show', $this));
    }

    /** Email everyone whose saved search matches this paper. Call once when a paper becomes published. */
    public function notifyAlerts(): void
    {
        foreach (SearchAlert::with('user')->get() as $alert) {
            if ($alert->user && PaperSearch::matches($this, $alert->params ?? [])) {
                try {
                    $alert->user->notify(new PaperMatchedAlert($this));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }
    }
}
