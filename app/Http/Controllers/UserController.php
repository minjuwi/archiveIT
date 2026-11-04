<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Admins set roles here: registration only ever creates students, so this is how someone becomes a librarian or admin. */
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

    public function update(Request $request, User $user)
    {
        $data = $request->validate(['role' => 'required|in:' . implode(',', array_keys(User::ROLES))]);
        abort_if($user->is($request->user()) && $data['role'] !== 'admin', 422, 'You cannot remove your own admin role.');
        $old = $user->role;
        $user->forceFill(['role' => $data['role']])->save();
        AuditLog::record('user.role', $user, "{$user->email}: {$old} → {$data['role']}");

        return back()->with('status', "{$user->name} is now " . strtolower(User::ROLES[$data['role']]) . '.');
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
