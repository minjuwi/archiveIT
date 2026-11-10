<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** Roles can't be changed on the website: whoever runs the server sets them here. */
class SetUserRole extends Command
{
    protected $signature = 'archiveit:role {email : The account\'s email address} {role : student, librarian or admin}';
    protected $description = 'Make an account a student, librarian or admin (roles cannot be changed on the website)';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $role = Str::lower(trim((string) $this->argument('role')));

        if (! array_key_exists($role, User::ROLES)) {
            $this->error('The role must be one of: ' . implode(', ', array_keys(User::ROLES)) . '.');

            return self::FAILURE;
        }
        $user = User::where('email', $email)->first();
        if (! $user) {
            $this->error("No account uses the email {$email}.");

            return self::FAILURE;
        }
        // Someone must always be able to open Users, Settings and Backup.
        if ($user->role === 'admin' && $role !== 'admin' && User::where('role', 'admin')->count() === 1) {
            $this->error("{$email} is the only admin. Make someone else an admin first, so nobody is locked out of the admin panel.");

            return self::FAILURE;
        }

        $old = $user->role;
        $user->forceFill(['role' => $role])->save();
        AuditLog::record('user.role', $user, "{$email}: {$old} → {$role} (server command)");
        $label = strtolower(User::ROLES[$role]);
        $this->info("{$email} is now " . (Str::startsWith($label, ['a', 'e', 'i', 'o', 'u']) ? 'an' : 'a') . " {$label}.");

        return self::SUCCESS;
    }
}
