<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When a student ticked "I have read and agree to the Privacy Notice" on Sign up (Data Privacy Act of 2012).
 * Empty for accounts made before the notice existed, and for staff accounts an admin adds.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'privacy_agreed_at')) {
            Schema::table('users', fn (Blueprint $t) => $t->timestamp('privacy_agreed_at')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'privacy_agreed_at')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('privacy_agreed_at'));
        }
    }
};
