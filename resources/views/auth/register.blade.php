@extends('layouts.public')
@section('title', 'Register')
@section('content')
<div class="auth-page auth-embed"><div class="auth-center">
<form class="signin" method="POST" action="{{ route('register') }}" novalidate>
  @csrf
  <h3>Register as Student</h3>
  @foreach ([['name', 'Full name', 'text'], ['email', 'Email', 'email'], ['department', 'Program', 'program'], ['password', 'Password (8+ characters, letters and numbers)', 'password'], ['password_confirmation', 'Confirm password', 'password']] as [$f, $label, $type])
    <div>
      <label for="{{ $f }}">{{ $label }}</label>
      @if ($type === 'password')
        @include('partials.password-input', ['id' => $f, 'name' => $f, 'autocomplete' => 'new-password'])
      @elseif ($type === 'program' && $programs->isNotEmpty())
        {{-- The campus programs from Admin > Programs --}}
        <select id="{{ $f }}" name="{{ $f }}" required>
          <option value="" disabled @selected(! old($f))>Choose your program</option>
          @foreach ($programs as $program)<option value="{{ $program }}" @selected(old($f) === $program)>{{ $program }}</option>@endforeach
        </select>
      @elseif ($type === 'program')
        <input id="{{ $f }}" type="text" name="{{ $f }}" value="{{ old($f) }}" autocomplete="off" required>
      @else
        <input id="{{ $f }}" type="{{ $type }}" name="{{ $f }}" value="{{ old($f) }}" autocomplete="off" required>
      @endif
      @error($f)<p class="err" role="alert">{{ $message }}</p>@enderror
    </div>
  @endforeach
  {{-- Data Privacy Act: the account is only made once this is ticked (AuthController::register). The link opens the
       notice in a window over the form, with an "I agree" button that ticks this box (layouts/public); without
       JavaScript it opens in a new tab. Either way the half-filled form stays as it is. --}}
  <label class="auth-remember auth-agree"><input type="checkbox" name="privacy" value="1" required @checked(old('privacy'))> <span>I have read and agree to the <a href="{{ route('privacy') }}" target="_blank" rel="noopener" data-privacy>Privacy Notice</a>.</span></label>
  @error('privacy')<p class="err" role="alert">{{ $message }}</p>@enderror
  <p><button class="auth-btn auth-btn-full" type="submit">Create account</button></p>
  <div class="auth-links"><a href="{{ route('login') }}">Already registered? Sign in</a></div>
</form>
</div></div>
@endsection
