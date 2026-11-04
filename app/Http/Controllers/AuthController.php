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
        'student' => ['Sign in', 'Sign In', 'Email / Student ID'],
        'admin' => ['Staff sign in', 'Admin & Librarian Sign In', 'Email'],
    ];

    public function form(string $role)
    {
        // "Sign in to view PDF" sends people here with ?next=<page>; return them there after login.
        if (($next = request('next')) && is_string($next) && self::isOwnUrl($next)) {
            session(['url.intended' => $next]);
        }
        [$title, $heading, $label] = self::PAGES[$role];
        return view('auth.login', compact('role', 'title', 'heading', 'label'));
    }

    public function attempt(Request $request, string $role)
    {
        $data = $request->validate(
            ['login' => 'required|string', 'password' => 'required|string'],
            ['required' => 'Enter your login and password.']
        );
        $login = trim($data['login']);
        $isEmail = filter_var($login, FILTER_VALIDATE_EMAIL);

        $ok = Auth::attempt([
            $isEmail ? 'email' : 'id_number' => $isEmail ? Str::lower($login) : $login,
            'password' => $data['password'],
            // The main page takes every account; /admin/login takes staff (admins and librarians) only.
            'role' => $role === 'admin' ? ['admin', 'librarian'] : array_keys(User::ROLES),
        ], $request->boolean('remember'));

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
            'id_number' => 'required|string|max:50|unique:users,id_number',
            // The program comes from the dropdown (Admin > Programs); free text only while no programs exist yet.
            'department' => ['required', 'string', 'max:255', ...(Program::exists() ? [Rule::exists('programs', 'name')] : [])],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ], ['department.required' => 'Choose your program.', 'department.exists' => 'Choose your program from the list.']);
        $user = new User($data);
        $user->role = 'student';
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
