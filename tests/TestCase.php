<?php

namespace Tests;

use App\Models\Keyword;
use App\Models\Paper;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function user(string $role = 'student', array $attrs = []): User
    {
        $u = User::factory()->create($attrs);
        $u->forceFill(['role' => $role])->save();

        return $u;
    }

    protected function paper(array $attrs = [], string $authors = "Dela Cruz, Juan\nSantos, Maria", string $keywords = 'mobile, attendance'): Paper
    {
        $p = Paper::create($attrs + [
            'title' => 'Mobile Attendance Monitoring System', 'type' => 'capstone', 'year' => 2024,
            'abstract' => 'An app that records attendance.', 'published' => true, 'status' => 'published',
            'title_key' => Paper::titleKey($attrs['title'] ?? 'Mobile Attendance Monitoring System'),
        ]);
        $p->syncAuthors($authors);
        $this->tagKeywords($p, $keywords);

        return $p->fresh();
    }

    /** Gives a test paper exactly these keywords (comma-separated). Real papers get theirs from KeywordPicker. */
    protected function tagKeywords(Paper $paper, string $keywords): void
    {
        $ids = [];
        foreach (array_filter(array_map('trim', explode(',', $keywords))) as $name) {
            $ids[Keyword::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id] ??= ['position' => count($ids)];
        }
        $paper->keywords()->sync($ids);
    }
}
