<?php

namespace Tests;

use App\Models\Paper;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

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
        $p->syncNames($authors, $keywords);

        return $p->fresh();
    }
}
