<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Student submissions + adviser review, usage stats, PDF access rules,
 * library folders/notes, saved-search alerts and the admin audit log.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('papers', function (Blueprint $t) {
            // draft | submitted | revision | approved | declined | published (the `published` flag still controls visibility)
            $t->string('status', 20)->default('draft')->index();
            $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('adviser_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedInteger('views')->default(0);
            $t->unsignedInteger('downloads')->default(0);
            $t->date('embargo_until')->nullable();      // PDF hidden until this date (abstract stays public)
            $t->string('access', 20)->nullable();       // null = site default | public | members | private
            $t->json('similarity')->nullable();         // [{id, title, score}] from the overlap check at upload
            $t->timestamp('published_at')->nullable();
        });
        DB::table('papers')->where('published', true)->update(['status' => 'published', 'published_at' => DB::raw('updated_at')]);

        Schema::create('paper_reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('paper_id')->constrained()->cascadeOnDelete();
            $t->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $t->string('decision', 20); // revision | approved | declined | submitted (resubmission note)
            $t->text('comments')->nullable();
            $t->timestamps();
        });

        Schema::create('paper_stats', function (Blueprint $t) {
            $t->foreignId('paper_id')->constrained()->cascadeOnDelete();
            $t->date('day');
            $t->unsignedInteger('views')->default(0);
            $t->unsignedInteger('downloads')->default(0);
            $t->primary(['paper_id', 'day']);
            $t->index('day');
        });

        Schema::create('library_folders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->timestamps();
        });
        Schema::table('library_items', function (Blueprint $t) {
            $t->foreignId('folder_id')->nullable()->constrained('library_folders')->nullOnDelete();
            $t->text('note')->nullable();
        });

        Schema::create('saved_searches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name', 120);
            $t->json('params');
            $t->boolean('alerts')->default(true);
            $t->timestamp('last_checked_at')->nullable();
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 40)->index();
            $t->string('subject_type', 40)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('summary');
            $t->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('saved_searches');
        Schema::table('library_items', function (Blueprint $t) {
            $t->dropConstrainedForeignId('folder_id');
            $t->dropColumn('note');
        });
        Schema::dropIfExists('library_folders');
        Schema::dropIfExists('paper_stats');
        Schema::dropIfExists('paper_reviews');
        Schema::table('papers', function (Blueprint $t) {
            $t->dropConstrainedForeignId('submitted_by');
            $t->dropConstrainedForeignId('adviser_id');
            $t->dropColumn(['status', 'views', 'downloads', 'embargo_until', 'access', 'similarity', 'published_at']);
        });
    }
};
