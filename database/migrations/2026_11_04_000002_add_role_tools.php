<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin: password resets, deactivated accounts, site settings.
 * Librarian: where the printed copy is kept.
 * Student: recently viewed papers and in-app saved-search alerts.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('must_change_password')->default(false); // set by an admin's password reset
            $t->timestamp('deactivated_at')->nullable();          // set: cannot sign in
        });

        Schema::table('papers', function (Blueprint $t) {
            $t->string('call_number', 60)->nullable();  // where the printed copy is shelved
            $t->string('copy_status', 20)->nullable();  // available | borrowed | missing (null = no printed copy recorded)
        });

        Schema::table('saved_searches', function (Blueprint $t) {
            $t->timestamp('last_seen_at')->nullable(); // "new" badge counts papers published after this
        });

        Schema::create('recent_views', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('paper_id')->constrained()->cascadeOnDelete();
            $t->timestamp('viewed_at')->index();
            $t->primary(['user_id', 'paper_id']);
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 60)->primary();
            $t->string('value', 255)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('recent_views');
        Schema::table('saved_searches', fn (Blueprint $t) => $t->dropColumn('last_seen_at'));
        Schema::table('papers', fn (Blueprint $t) => $t->dropColumn(['call_number', 'copy_status']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['must_change_password', 'deactivated_at']));
    }
};
