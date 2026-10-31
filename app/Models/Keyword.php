<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Keyword extends Model
{
    protected $fillable = ['name', 'slug'];

    public function papers()
    {
        return $this->belongsToMany(Paper::class, 'keyword_paper');
    }
}
