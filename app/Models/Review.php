<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One adviser/admin decision on a submitted paper. */
class Review extends Model
{
    protected $table = 'paper_reviews';
    protected $fillable = ['paper_id', 'reviewer_id', 'decision', 'comments'];

    public const DECISIONS = ['revision' => 'Revision requested', 'approved' => 'Approved', 'declined' => 'Declined', 'submitted' => 'Resubmitted'];

    public function paper() { return $this->belongsTo(Paper::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewer_id'); }

    public function getLabelAttribute(): string
    {
        return self::DECISIONS[$this->decision] ?? ucfirst($this->decision);
    }
}
