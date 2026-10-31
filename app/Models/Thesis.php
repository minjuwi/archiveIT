<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Thesis extends Model
{
    protected $guarded = [];
    protected $casts = ['published_at' => 'datetime'];

    public function scopePublished($q) { return $q->where('status', 'published'); }
    public function owner() { return $this->belongsTo(User::class, 'user_id'); }
    public function adviser() { return $this->belongsTo(User::class, 'adviser_id'); }
    public function reviews() { return $this->hasMany(Review::class)->latest(); }

    public function canView(?User $u): bool
    {
        return $this->status === 'published'
            || ($u && ($u->role === 'admin' || $u->id === $this->user_id || $u->id === $this->adviser_id));
    }

    public function getCitationAttribute(): string
    {
        return "{$this->authors} (" . substr($this->school_year, -4) . "). {$this->title}. "
            . "{$this->research_type} project, Pampanga State University – Sto. Tomas Campus.";
    }
}
