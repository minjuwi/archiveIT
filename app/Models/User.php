<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = ['student' => 'Student', 'faculty' => 'Faculty', 'admin' => 'Admin'];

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

    public function isFaculty(): bool
    {
        return $this->role === 'faculty';
    }

    /** Faculty review their advisees; admins review everything. */
    public function canReview(): bool
    {
        return $this->isFaculty() || $this->isAdmin();
    }

    public function submissions()
    {
        return $this->hasMany(Paper::class, 'submitted_by');
    }

    public function folders()
    {
        return $this->hasMany(LibraryFolder::class)->orderBy('name');
    }

    public function savedSearches()
    {
        return $this->hasMany(SavedSearch::class)->latest();
    }

    private ?array $savedIdsCache = null;

    public function library()
    {
        return $this->belongsToMany(Paper::class, 'library_items')->withPivot(['folder_id', 'note'])->withTimestamps();
    }

    public function savedIds(): array
    {
        return $this->savedIdsCache ??= $this->library()->pluck('papers.id')->all();
    }
}
