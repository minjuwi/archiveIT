<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Faculty role is gone (librarians review submissions now): faculty accounts become student accounts,
 * so they keep signing in and reading PDFs. Each change is written to the audit log.
 */
return new class extends Migration {
    public function up(): void
    {
        $faculty = DB::table('users')->where('role', 'faculty')->get(['id', 'email']);
        foreach ($faculty as $u) {
            DB::table('users')->where('id', $u->id)->update(['role' => 'student']);
            DB::table('audit_logs')->insert([
                'user_id' => null, 'action' => 'user.role', 'subject_type' => 'User', 'subject_id' => $u->id,
                'summary' => mb_substr("{$u->email}: faculty → student (Faculty role removed)", 0, 255), 'created_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Which accounts were faculty is in the audit log; roles are not changed back automatically.
    }
};
