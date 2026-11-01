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

        // 2. Loop through the programs that are currently IN the database
        // This gets all programs, including the ones you just created above.
        foreach (Program::all() as $program) {
            
            // Example: Create a dummy student/user for each program
            // Adjust the fields to match your actual User model/table structure
            User::firstOrCreate(
                ['email' => Str::slug($program->name) . '@example.com'], // Unique email per program
                [
                    'name' => $program->name . ' Student',
                    'role' => 'student', 
                    // 'program_id' => $program->id, // <-- Uncomment if your user table links directly to programs
                    'password' => 'password', 
                ]
            );
        }

        // 3. Admin creation (your existing code)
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