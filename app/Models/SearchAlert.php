<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SearchAlert extends Model
{
    protected $fillable = ['user_id', 'params'];

    protected function casts(): array
    {
        return ['params' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function describe(): string
    {
        $p = $this->params ?? [];
        $bits = [];
        if (! empty($p['q'])) { $bits[] = '“' . $p['q'] . '”'; }
        if (! empty($p['author'])) { $bits[] = 'author: ' . $p['author']; }
        if (! empty($p['type'])) { $bits[] = $p['type'] === 'thesis' ? 'theses' : 'capstone projects'; }
        if (! empty($p['program'])) { $bits[] = 'program: ' . (Program::where('slug', $p['program'])->value('name') ?? $p['program']); }
        if (! empty($p['since'])) { $bits[] = 'since ' . $p['since']; }
        if (! empty($p['from'])) { $bits[] = 'from ' . $p['from']; }
        if (! empty($p['to'])) { $bits[] = 'to ' . $p['to']; }

        return $bits ? implode(' · ', $bits) : 'All papers';
    }
}
