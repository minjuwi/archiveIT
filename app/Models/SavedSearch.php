<?php

namespace App\Models;

use App\Services\PaperSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A search a signed-in user saved; with `alerts` on they get an email when new papers match. */
class SavedSearch extends Model
{
    protected $fillable = ['name', 'params', 'alerts', 'last_checked_at', 'last_seen_at'];

    protected function casts(): array
    {
        return ['params' => 'array', 'alerts' => 'boolean', 'last_checked_at' => 'datetime', 'last_seen_at' => 'datetime'];
    }

    public function user() { return $this->belongsTo(User::class); }

    public function matches(): Builder
    {
        return PaperSearch::apply(Paper::published(), PaperSearch::params($this->params));
    }

    /** Papers published since the user last opened this search: the "3 new" badge (works without email). */
    public function newCount(): int
    {
        return $this->matches()->where('papers.published_at', '>', $this->last_seen_at ?? $this->created_at)->count();
    }

    public function url(): string
    {
        return route('search', $this->params);
    }

    /** "machine learning · Thesis · 2022–" */
    public static function describe(array $p): string
    {
        return collect([
            $p['q'] ?? null,
            isset($p['author']) ? "by {$p['author']}" : null,
            isset($p['type']) ? ($p['type'] === 'thesis' ? 'Theses' : 'Capstones') : null,
            isset($p['program']) ? Program::where('slug', $p['program'])->value('name') : null,
            ($p['from'] ?? $p['since'] ?? null) || isset($p['to']) ? ($p['from'] ?? $p['since'] ?? '') . '–' . ($p['to'] ?? '') : null,
        ])->filter()->join(' · ') ?: 'All papers';
    }
}
