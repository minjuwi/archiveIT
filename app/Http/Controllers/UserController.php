<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Admin > Users: find accounts, add staff (librarians and admins), reset passwords, deactivate. Roles of existing accounts are
 * shown but not changeable here: whoever runs the server sets them with `php artisan archiveit:role`.
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        $role = array_key_exists($request->query('role'), User::ROLES) ? $request->query('role') : '';
        $users = User::query()
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereRaw('LOWER(name) LIKE ?', [\App\Models\Paper::needle($term)])
                ->orWhereRaw('LOWER(email) LIKE ?', [\App\Models\Paper::needle($term)])
                ->orWhere('id_number', $term)))
            ->when($role !== '', fn ($q) => $q->where('role', $role))
            ->orderBy('name')->paginate(30)->withQueryString();

        return view('admin.users', compact('users', 'term', 'role'));
    }

    /**
     * Add staff: a new librarian or admin account with a temporary password, shown to the admin once, that the
     * new person must change at their first sign-in. The admin confirms with their own password first, so someone
     * using a computer left signed in cannot add staff. An email that already has an account is refused (no role changes).
     */
    public function store(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'role' => 'required|in:librarian,admin',
            'current_password' => 'required|current_password',
        ], [
            'name.required' => 'Enter their full name.',
            'email.required' => 'Enter their email address.',
            'email.email' => 'Enter a valid email address.',
            'email.unique' => 'This email already has an account. Roles of existing accounts can\'t be changed on the website.',
            'role.required' => 'Choose Librarian or Admin.',
            'role.in' => 'Choose Librarian or Admin.',
            'current_password.required' => 'Enter your own password to confirm it\'s you.',
            'current_password.current_password' => 'That isn\'t your password.',
        ]);

        $label = User::ROLES[$data['role']];
        $temporary = Str::password(12, symbols: false);
        $user = new User(['name' => trim($data['name']), 'email' => $data['email'], 'department' => 'Library']);
        $user->forceFill(['role' => $data['role'], 'password' => $temporary, 'must_change_password' => true])->save();
        AuditLog::record('user.created', $user, "{$label} account created for {$user->email}");

        return redirect()->route('admin.users.index')
            ->with('status', "{$label} account created for {$user->name}.")
            ->with('temporary_password', ['name' => $user->name, 'email' => $user->email, 'password' => $temporary]);
    }

    /**
     * For someone who forgot their password: a temporary one, shown to the admin once, that the user must
     * change at their next sign-in. Their other signed-in browsers are signed out (the password changed).
     */
    public function resetPassword(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, 'Use “Change password” for your own account.');
        $temporary = Str::password(12, symbols: false);
        $user->forceFill(['password' => $temporary, 'must_change_password' => true, 'remember_token' => Str::random(60)])->save();
        AuditLog::record('user.password', $user, "Admin reset the password of {$user->email}");

        return back()->with('temporary_password', ['name' => $user->name, 'email' => $user->email, 'password' => $temporary]);
    }

    /**
     * Delete a student's or librarian's account for good, once the admin confirms with their own password. Their saved
     * papers, notes, folders, saved searches and recently viewed go with it (the database deletes them); papers are not
     * affected (a librarian's papers just lose the "submitted by" link) and the Audit log keeps their name. Admin accounts
     * can only be deactivated.
     */
    public function destroy(Request $request, User $user)
    {
        abort_unless($user->isDeletable(), 403, 'Admin accounts can\'t be deleted. Deactivate them instead.');
        $request->validateWithBag("delete-{$user->id}", ['current_password' => 'required|current_password'], [
            'current_password.required' => 'Enter your own password to confirm it\'s you.',
            'current_password.current_password' => 'That isn\'t your password.',
        ]);

        try {
            DB::transaction(function () use ($user) {
                AuditLog::record('user.deleted', $user, "Account deleted: {$user->name} ({$user->email})");
                DB::table('sessions')->where('user_id', $user->id)->delete(); // signed out everywhere
                $user->delete();
            });
        } catch (QueryException) {
            // A record from ArchiveIT's first version (an old thesis review) still points at this account and the
            // database refuses; nothing was changed, so say so in the pop-up instead of showing an error page.
            return back()->withErrors(['account' => 'This account is still linked to old records, so it can\'t be deleted. Deactivate it instead.'], "delete-{$user->id}");
        }

        return redirect()->route('admin.users.index')->with('status', "{$user->name}'s account was deleted.");
    }

    /** Deactivated accounts cannot sign in (spam, graduated students); nothing they made is deleted. */
    public function toggleActive(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, 'You cannot deactivate your own account.');
        $deactivate = ! $user->isDeactivated();
        $user->forceFill(['deactivated_at' => $deactivate ? now() : null])->save();
        AuditLog::record($deactivate ? 'user.deactivated' : 'user.reactivated', $user, $user->email);

        return back()->with('status', $deactivate
            ? "{$user->name} is deactivated and can no longer sign in."
            : "{$user->name} can sign in again.");
    }
}
