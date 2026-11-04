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
        // 1. (Optional) Keep your program creation logic if you still want to ensure they exist
        foreach ([
            'Bachelor of Science in Business Administration',
            'Bachelor of Science in Information Technology',
            'Bachelor of Elementary Education',
            'Bachelor of Science in Hospitality Management',
        ] as $name) {
            Program::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        // 2. Librarians (manage the collection and review submissions).
        //    Passwords come from .env; existing accounts are never changed.
        foreach (['librarian' => config('archiveit.librarians', [])] as $role => $accounts) {
            foreach ($accounts as $t) {
                if (! $t['password']) {
                    $this->command?->warn("Set the password for {$t['email']} in .env to create that account.");
                    continue;
                }
                $u = User::firstOrNew(['email' => $t['email']]);
                if (! $u->exists) {
                    $u->forceFill(['name' => $t['name'], 'department' => $t['department'], 'role' => $role, 'password' => $t['password']])->save();
                }
            }
        }

        // 3. Admin account. There is deliberately no default password: it must come from ADMIN_PASSWORD.
        $password = config('archiveit.admin_password');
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