<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Student accounts can now be deleted. The Audit log saves the name of whoever did something, so after an account is
 * deleted its entries still say who it was instead of "System". Older entries get the name of their account now.
 * Safe to run again: it only fills in names that are missing.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('audit_logs', 'user_name')) {
            Schema::table('audit_logs', fn (Blueprint $t) => $t->string('user_name')->nullable());
        }
        DB::statement('UPDATE audit_logs SET user_name = (SELECT users.name FROM users WHERE users.id = audit_logs.user_id) WHERE user_name IS NULL AND user_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::table('audit_logs', fn (Blueprint $t) => $t->dropColumn('user_name'));
    }
};
