<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Who changed what: written by AuditLog::record() from admin and account actions. The person's name is saved too,
 * so the log still says who did something after their account is deleted.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;
    protected $fillable = ['user_id', 'user_name', 'action', 'subject_type', 'subject_id', 'summary'];

    public function user() { return $this->belongsTo(User::class); }

    public static function record(string $action, ?Model $subject, string $summary): void
    {
        static::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()?->name,
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'summary' => mb_substr($summary, 0, 255),
        ]);
    }
}
