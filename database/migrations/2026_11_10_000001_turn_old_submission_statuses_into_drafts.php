<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Student submissions were removed, so a paper is now either a draft or published. Papers still marked
 * with a step of the old review (submitted, revision, approved, declined) become drafts, or "published"
 * if they are public. Nothing is deleted, published or taken down.
 */
return new class extends Migration {
    public function up(): void
    {
        DB::table('papers')->where('published', true)->where('status', '<>', 'published')->update(['status' => 'published']);
        DB::table('papers')->where('published', false)->where('status', '<>', 'draft')->update(['status' => 'draft']);
    }

    public function down(): void
    {
        // The old review steps no longer exist, so there is nothing to put back.
    }
};
