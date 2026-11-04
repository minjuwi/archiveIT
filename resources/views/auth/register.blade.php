@extends('layouts.public')
@section('title', 'Register')
@section('content')
<div class="auth-page auth-embed"><div class="auth-center">
<form class="signin" method="POST" action="{{ route('register') }}" novalidate>
  @csrf
  <h3>Register as Student</h3>
  @foreach ([['name', 'Full name', 'text'], ['email', 'Email', 'email'], ['id_number', 'Student ID', 'text'], ['department', 'Program', 'program'], ['password', 'Password (8+ characters, letters and numbers)', 'password'], ['password_confirmation', 'Confirm password', 'password']] as [$f, $label, $type])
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
  <p><button class="auth-btn auth-btn-full" type="submit">Create account</button></p>
  <div class="auth-links"><a href="{{ route('login') }}">Already registered? Sign in</a></div>
</form>
</div></div>
@endsection
