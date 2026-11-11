<?php

use App\Models\Paper;
use App\Services\KeywordPicker;
use Illuminate\Database\Migrations\Migration;

/**
 * Keywords can now be two words ("front desk", "QR code"). Picks every paper's keywords again, once, so papers
 * saved before this get them too. All keywords are automatic, so nothing typed by staff is lost.
 */
return new class extends Migration {
    public function up(): void
    {
        $corpus = KeywordPicker::corpus(); // worked out once, from every paper
        Paper::query()->select(['id', 'title', 'abstract'])->lazyById()->each(fn (Paper $paper) => $paper->pickKeywords($corpus));
    }

    public function down(): void
    {
        // Nothing to undo: the keywords are picked automatically.
    }
};
