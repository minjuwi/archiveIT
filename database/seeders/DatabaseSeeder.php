<?php

namespace Database\Seeders;

use App\Models\Program;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Replace the earlier placeholder programs with the campus course list.
        Program::whereIn('slug', [
            'bs-agricultural-and-biosystems-engineering', 'bs-computer-science', 'bs-information-technology',
            'bachelor-of-science-in-business-administration-major-in-marketing',
        ])->delete();

        foreach ([
            'Bachelor of Science in Business Administration',
            'Bachelor of Science in Information Technology',
            'Bachelor of Elementary Education',
            'Bachelor of Science in Hospitality Management',
        ] as $name) {
            Program::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        $password = config('archiveit.admin_password') ?? (app()->isProduction() ? null : 'password');
        if (! $password) {
            $this->command?->warn('Set ADMIN_PASSWORD in .env to create the admin account.');
            return;
        }
        $admin = User::firstOrNew(['email' => config('archiveit.admin_email')]);
        if (! $admin->exists) {
            $admin->forceFill(['name' => 'ArchiveIT Admin', 'role' => 'admin', 'password' => $password])->save();
        }
    }
}
