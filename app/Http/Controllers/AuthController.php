<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    private const PAGES = [
        'student' => ['Sign in', 'Sign In'],
        'admin' => ['Staff sign in', 'Admin & Librarian Sign In'],
    ];

    public function form(string $role)
    {
        // "Sign in to view PDF" sends people here with ?next=<page>; return them there after login.
        if (($next = request('next')) && is_string($next) && self::isOwnUrl($next)) {
            session(['url.intended' => $next]);
        }
        [$title, $heading] = self::PAGES[$role];
        return view('auth.login', compact('role', 'title', 'heading'));
    }

    public function attempt(Request $request, string $role)
    {
        $data = $request->validate(
            ['login' => 'required|string', 'password' => 'required|string'],
            ['required' => 'Enter your email and password.']
        );
        $email = Str::lower(trim($data['login']));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) { // accounts are found by email only, not by student ID number
            return back()->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Sign in with your email address.']);
        }

        // One page per kind of account: /login takes students only, /admin/login (Staff sign in) admins and librarians only.
        $staffRoles = ['admin', 'librarian'];
        $ok = Auth::attempt([
            'email' => $email,
            'password' => $data['password'],
            'role' => $role === 'admin' ? $staffRoles : ['student'],
        ], $request->boolean('remember'));

        // A staff account with the right password on the student page: point them to Staff sign in. Only after a
        // correct password, so this can't be used to find out which emails are staff accounts.
        if (! $ok && $role !== 'admin' && Auth::validate(['email' => $email, 'password' => $data['password'], 'role' => $staffRoles])) {
            return back()->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'This is a staff account. Use Staff sign in below.']);
        }
        if (! $ok) {
            return back()->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'These credentials do not match our records.']);
        }
        if ($request->user()->isDeactivated()) {
            Auth::logout();
            return back()->withInput($request->only('login'))
                ->withErrors(['login' => 'This account has been deactivated. Contact the library if you think this is a mistake.']);
        }
        $request->session()->regenerate();
        // A weak password, or a temporary one from an admin's reset: RequirePasswordChange keeps them on that page.
        if (self::isWeak($data['password']) || $request->user()->must_change_password) {
            $request->session()->put('must_change_password', true);
            return redirect()->route('account.password');
        }

        return $request->user()->isStaff()
            ? redirect()->intended(route('admin.dashboard'))
            : redirect()->intended(route('home'));
    }

    /** Only addresses on this site: "https://site" or "https://site/...", never "https://site.evil.com" or "https://site@evil.com". */
    public static function isOwnUrl(string $url): bool
    {
        $root = url('/');

        return $url === $root || str_starts_with($url, $root . '/');
    }

    /** Passwords that fail today's rule (8+ characters, letters and numbers), such as the old default "password". */
    public static function isWeak(string $password): bool
    {
        return Validator::make(['password' => $password], ['password' => Password::defaults()])->fails();
    }

    public function registerForm()
    {
        return view('auth.register', ['programs' => Program::orderBy('name')->pluck('name')]);
    }

    public function register(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            // The program comes from the dropdown (Admin > Programs); free text only while no programs exist yet.
            'department' => ['required', 'string', 'max:255', ...(Program::exists() ? [Rule::exists('programs', 'name')] : [])],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            // Data Privacy Act of 2012: no account until the student ticks "I agree to the Privacy Notice" (/privacy).
            'privacy' => 'accepted',
        ], [
            'department.required' => 'Choose your program.', 'department.exists' => 'Choose your program from the list.',
            'privacy.accepted' => 'Check the box to agree to the Privacy Notice.',
        ]);
        unset($data['privacy']);
        $user = new User($data);
        $user->role = 'student';
        $user->privacy_agreed_at = now(); // the time they agreed comes from the server, never from the form
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))->with('status', 'Your student account has been created.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
