<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LibraryFolder extends Model
{
    protected $fillable = ['name'];

    public function user() { return $this->belongsTo(User::class); }
}
