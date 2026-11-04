<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** "Change password" for every signed-in user. Also where weak old passwords are sent after sign-in. */
class AccountController extends Controller
{
    public function passwordForm(Request $request)
    {
        $reset = (bool) $request->user()->must_change_password; // an admin set a temporary password

        return view('account.password', ['forced' => $reset || $request->session()->get('must_change_password'), 'reset' => $reset]);
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ], [
            'current_password.required' => 'Enter your current password.',
            'current_password.current_password' => 'Your current password is not correct.',
            'password.different' => 'Choose a password different from your current one.',
        ]);
        $user = $request->user();
        // A new remember token signs out "Keep me signed in" on other devices.
        $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60), 'must_change_password' => false])->save();
        $request->session()->forget('must_change_password');
        AuditLog::record('user.password', $user, "{$user->email} changed their password");

        return redirect()->intended(route($user->isStaff() ? 'admin.dashboard' : 'home'))
            ->with('status', 'Your password was changed.');
    }
}
