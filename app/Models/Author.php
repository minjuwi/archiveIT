<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Author extends Model
{
    protected $fillable = ['name', 'slug'];

    public function papers()
    {
        return $this->belongsToMany(Paper::class, 'author_paper');
    }

    /** Citation counts inside this repository: total, h-index and i10-index. */
    public static function metrics($papers): array
    {
        $counts = collect($papers)->pluck('cited_by_count')->map(fn ($c) => (int) $c)->sortDesc()->values();
        $h = 0;
        foreach ($counts as $i => $c) {
            if ($c >= $i + 1) { $h = $i + 1; }
        }

        return ['total' => $counts->sum(), 'h' => $h, 'i10' => $counts->filter(fn ($c) => $c >= 10)->count()];
    }
}
