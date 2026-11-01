<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('papers', function (Blueprint $t) {
            $t->longText('full_text')->nullable();          // text pulled from the PDF (full-text search)
            $t->string('title_key')->nullable()->index();   // normalised title, groups "All versions"
        });
        foreach (DB::table('papers')->get(['id', 'title']) as $p) {
            DB::table('papers')->where('id', $p->id)->update(['title_key' => self::key($p->title)]);
        }

        Schema::create('paper_citations', function (Blueprint $t) {
            $t->foreignId('citing_paper_id')->constrained('papers')->cascadeOnDelete();
            $t->foreignId('cited_paper_id')->constrained('papers')->cascadeOnDelete();
            $t->primary(['citing_paper_id', 'cited_paper_id']);
        });
        Schema::create('library_items', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('paper_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->primary(['user_id', 'paper_id']);
        });
        Schema::create('search_alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('params');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_alerts');
        Schema::dropIfExists('library_items');
        Schema::dropIfExists('paper_citations');
        Schema::table('papers', fn (Blueprint $t) => $t->dropColumn(['full_text', 'title_key']));
    }

    private static function key(string $title): string
    {
        return preg_replace('/[^a-z0-9]+/', '', mb_strtolower($title)) ?: substr(sha1($title), 0, 16);
    }
};
