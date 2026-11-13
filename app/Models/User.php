<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = ['student' => 'Student', 'librarian' => 'Librarian', 'admin' => 'Admin'];

    // `role` is deliberately not fillable: it is only ever set server-side.
    protected $fillable = ['name', 'email', 'password', 'id_number', 'department'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        // privacy_agreed_at: when they ticked the Privacy Notice box on Sign up. Set by AuthController, never fillable.
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'must_change_password' => 'boolean', 'deactivated_at' => 'datetime', 'privacy_agreed_at' => 'datetime'];
    }

    /** "Ana Santos" -> "Ana" ("Santos, Ana" -> "Santos"): the account button in the top bar. */
    public function getFirstNameAttribute(): string
    {
        return preg_split('/[\s,]+/u', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY)[0] ?? 'Account';
    }

    /** Deactivated by an admin: cannot sign in, and any open session is ended. */
    public function isDeactivated(): bool
    {
        return $this->deactivated_at !== null;
    }

    /** New papers across all saved searches, for the badge on "My library". Cached briefly: it runs on every page. */
    public function newSearchMatches(): int
    {
        return (int) Cache::remember(self::alertsCacheKey($this->id), 600, fn () => $this->savedSearches()->get()->sum(fn (SavedSearch $s) => $s->newCount()));
    }

    public static function alertsCacheKey(int $userId): string
    {
        return "search-alerts:{$userId}";
    }

    /** Papers this user opened, newest first (see SiteController::show). */
    public function recentlyViewed()
    {
        return $this->belongsToMany(Paper::class, 'recent_views')->withPivot('viewed_at')->orderByPivot('viewed_at', 'desc');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isLibrarian(): bool
    {
        return $this->role === 'librarian';
    }

    /** Admins and librarians look after the paper collection (the admin panel). Only admins manage users and the audit log. */
    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->isLibrarian();
    }

    /** Admin > Users > Delete works on student and librarian accounts. Admin accounts can only be deactivated. */
    public function isDeletable(): bool
    {
        return in_array($this->role, ['student', 'librarian'], true);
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
