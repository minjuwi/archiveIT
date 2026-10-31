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
}
