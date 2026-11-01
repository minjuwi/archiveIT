<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    // `role` is deliberately not fillable: it is only ever set server-side.
    protected $fillable = ['name', 'email', 'password', 'id_number', 'department'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    private ?array $savedIdsCache = null;

    public function library()
    {
        return $this->belongsToMany(Paper::class, 'library_items')->withTimestamps();
    }

    public function alerts()
    {
        return $this->hasMany(SearchAlert::class);
    }

    public function savedIds(): array
    {
        return $this->savedIdsCache ??= $this->library()->pluck('papers.id')->all();
    }
}
