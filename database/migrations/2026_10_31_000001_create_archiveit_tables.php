<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'role')) { $t->string('role')->default('student')->index(); }
            if (! Schema::hasColumn('users', 'id_number')) { $t->string('id_number')->nullable()->unique(); }
            if (! Schema::hasColumn('users', 'department')) { $t->string('department')->nullable(); }
        });
        foreach (['programs', 'authors', 'keywords'] as $name) {
            Schema::create($name, function (Blueprint $t) {
                $t->id();
                $t->string('name');
                $t->string('slug')->unique();
                $t->timestamps();
            });
        }
        Schema::create('papers', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('type', 20)->index();
            $t->unsignedSmallInteger('year')->index();
            $t->string('adviser')->nullable();
            $t->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $t->text('abstract')->nullable();
            $t->string('pdf_path')->nullable();
            $t->boolean('published')->default(false)->index();
            $t->timestamps();
        });
        foreach (['author', 'keyword'] as $rel) {
            Schema::create("{$rel}_paper", function (Blueprint $t) use ($rel) {
                $t->foreignId("{$rel}_id")->constrained()->cascadeOnDelete();
                $t->foreignId('paper_id')->constrained()->cascadeOnDelete();
                $t->unsignedSmallInteger('position')->default(0);
                $t->primary(["{$rel}_id", 'paper_id']);
            });
        }
    }

    public function down(): void
    {
        foreach (['keyword_paper', 'author_paper', 'papers', 'keywords', 'authors', 'programs'] as $n) {
            Schema::dropIfExists($n);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'id_number', 'department']));
    }
};
