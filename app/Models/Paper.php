<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Paper extends Model
{
    protected $fillable = [
    'title',
    'type',
    'year',
    'adviser',
    'program_id',
    'abstract',
    'pdf_path',
    'is_published'
];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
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
        return $q->where('papers.is_published', true);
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
}
