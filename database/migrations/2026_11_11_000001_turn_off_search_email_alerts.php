<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Saved searches no longer offer email alerts (the live site cannot send email; new matches show up on
 * My library instead), so the ones saved earlier stop asking for email too. If real email sending is set up
 * later, nobody gets emails they can no longer switch off.
 */
return new class extends Migration {
    public function up(): void
    {
        DB::table('saved_searches')->where('alerts', true)->update(['alerts' => false]);
    }

    public function down(): void
    {
        // Which searches had alerts on is not kept.
    }
};
