<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

/** Admins set roles here: registration only ever creates students, so this is how advisers become faculty. */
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
}
