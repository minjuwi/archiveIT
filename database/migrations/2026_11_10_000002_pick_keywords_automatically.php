<?php

use App\Models\Keyword;
use App\Models\Paper;
use App\Services\KeywordPicker;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Keywords are now picked by ArchiveIT from each paper's title and abstract; staff no longer type them.
 * Replaces every paper's typed keywords with automatic ones, once. Nothing else changes.
 */
return new class extends Migration {
    public function up(): void
    {
        // The typed keywords go first, so no typed spelling ("PRICE", " web") is kept for an automatic keyword.
        DB::table('keyword_paper')->delete();
        Keyword::query()->delete();

        $corpus = KeywordPicker::corpus(); // worked out once, from every paper
        Paper::query()->select(['id', 'title', 'abstract'])->lazyById()->each(fn (Paper $paper) => $paper->pickKeywords($corpus));
    }

    public function down(): void
    {
        // The typed keywords cannot be put back; a backup from Admin > Backup taken before this ran has them.
    }
};
