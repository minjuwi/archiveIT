<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    private const PAGES = [
        'student' => ['Sign in', 'Sign In', 'Email / Student or Faculty ID'],
        'admin' => ['Admin sign in', 'Administrator Sign In', 'Email'],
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
            // The main page takes every account (admins included); /admin/login takes admins only.
            'role' => $role === 'admin' ? 'admin' : ['student', 'faculty', 'admin'],
        ], $request->boolean('remember'));

        if (! $ok) {
            return back()->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'These credentials do not match our records.']);
        }
        $request->session()->regenerate();
        if (self::isWeak($data['password'])) {
            $request->session()->put('must_change_password', true); // RequirePasswordChange keeps them on that page
            return redirect()->route('account.password');
        }

        return $request->user()->isAdmin()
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
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'id_number' => 'required|string|max:50|unique:users,id_number',
            'department' => 'required|string|max:255',
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);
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
