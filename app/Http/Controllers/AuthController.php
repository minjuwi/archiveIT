<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const PAGES = [
        'student' => ['Sign in', 'Sign In', 'Email / Student or Faculty ID'],
        'admin' => ['Admin sign in', 'Administrator Sign In', 'Email'],
    ];

    public function form(string $role)
    {
        // "Sign in to view PDF" sends people here with ?next=<page>; return them there after login.
        if (($next = request('next')) && is_string($next) && str_starts_with($next, url('/'))) {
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
            'role' => $role === 'student' ? ['student', 'faculty'] : $role, // students and faculty share this page
        ], $request->boolean('remember'));

        if (! $ok) {
            return back()->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'These credentials do not match our records.']);
        }
        $request->session()->regenerate();

        return $role === 'admin'
            ? redirect()->intended(route('admin.papers.index'))
            : redirect()->intended(route('home'));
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
            'password' => 'required|string|min:8|confirmed',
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
