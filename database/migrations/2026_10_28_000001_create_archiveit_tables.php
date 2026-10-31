<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('student'); // student | faculty | admin
            $t->string('student_id')->nullable();
            $t->string('department')->nullable();
        });

        Schema::create('theses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('adviser_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title');
            $t->string('authors');
            $t->string('department');
            $t->string('school_year', 9);
            $t->string('research_type')->default('Capstone');
            $t->text('abstract');
            $t->string('keywords')->nullable();
            $t->string('file_path');
            $t->string('status')->default('submitted'); // submitted | revision | approved | published | declined
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });

        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('thesis_id')->constrained()->cascadeOnDelete();
            $t->foreignId('reviewer_id')->constrained('users');
            $t->string('decision'); // revision | approved | declined
            $t->text('comments')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('theses');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'student_id', 'department']));
    }
};
