@extends('layouts.public')
@section('title', $title)
@section('content')
<div class="auth-page auth-embed"><div class="auth-split">
  <div class="auth-intro">
    <img src="{{ asset('images/archiveit-logo-cropped.png') }}" alt="ArchiveIT Thesis &amp; Capstone Repository">
    <h2>Sto. Tomas Campus</h2>
    <p class="auth-sub">Digital Archive of Undergraduate Research</p>
    <p>Search and read the thesis and capstone projects of {{ config('archiveit.campus') }}, all in one place.</p>
  </div>
  <form class="signin" method="POST" action="{{ url()->current() }}" novalidate>
    @csrf
    <h3>{{ $heading }}</h3>
    @if (session()->has('url.intended') && ! $errors->any())<p class="notice" role="status">Please sign in to continue.</p>@endif
    <label for="login">Email</label>
    <input id="login" type="email" name="login" value="{{ old('login') }}" autocomplete="username" required>
    <label for="password">Password</label>
    @include('partials.password-input', ['id' => 'password', 'name' => 'password', 'autocomplete' => 'current-password'])
    <label class="auth-remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Keep me signed in</label>
    @if ($errors->any())<p class="err" role="alert">{{ $errors->first() }}</p>@endif
    <p><button class="auth-btn auth-btn-full" type="submit">Log in</button></p>
    <div class="auth-links">
      @if ($role === 'student')
        <a href="{{ route('register') }}">Create account</a>
        {{-- Small and grey, so students still see the main sign-in as the obvious one --}}
        <p class="auth-staff-row"><a class="auth-staff" href="{{ route('admin.login') }}">Staff sign in</a></p>
      @elseif ($role === 'admin')
        <a href="{{ route('home') }}">Back to the repository</a>
      @endif
    </div>
  </form>
</div></div>
@endsection
