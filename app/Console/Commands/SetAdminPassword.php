<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class SetAdminPassword extends Command
{
    protected $signature = 'archiveit:admin-password';
    protected $description = 'Set the admin account (ADMIN_EMAIL) to the password in ADMIN_PASSWORD';

    public function handle(): int
    {
        $email = config('archiveit.admin_email');
        $password = (string) config('archiveit.admin_password');
        if (Validator::make(['password' => $password], ['password' => ['required', Password::defaults()]])->fails()) {
            $this->error('Set ADMIN_PASSWORD in .env first: at least 8 characters, with letters and numbers.');

            return self::FAILURE;
        }
        $admin = User::where('email', $email)->where('role', 'admin')->first();
        if (! $admin) {
            $this->error("No admin account with the email {$email}. Run php artisan db:seed to create it.");

            return self::FAILURE;
        }
        // A new remember token signs out "Keep me signed in" devices that used the old password.
        $admin->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        AuditLog::record('user.password', $admin, "Admin password set from ADMIN_PASSWORD ({$email})");
        $this->info("Password updated for {$email}.");

        return self::SUCCESS;
    }
}
