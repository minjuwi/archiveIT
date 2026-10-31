@extends('layouts.public')
@section('title', 'Register')
@section('content')
<div class="auth-page auth-embed"><div class="auth-center">
<form class="signin" method="POST" action="{{ route('register') }}" novalidate>
  @csrf
  <h3>Register as Student</h3>
  @foreach ([['name', 'Full name', 'text'], ['email', 'Email', 'email'], ['id_number', 'Student ID', 'text'], ['department', 'Program / Department', 'text'], ['password', 'Password', 'password'], ['password_confirmation', 'Confirm password', 'password']] as [$f, $label, $type])
    <div>
      <label for="{{ $f }}">{{ $label }}</label>
      <input id="{{ $f }}" type="{{ $type }}" name="{{ $f }}" value="{{ $type === 'password' ? '' : old($f) }}" autocomplete="{{ $type === 'password' ? 'new-password' : 'off' }}" required>
      @error($f)<p class="err" role="alert">{{ $message }}</p>@enderror
    </div>
  @endforeach
  <p><button class="auth-btn auth-btn-full" type="submit">Create account</button></p>
  <div class="auth-links"><a href="{{ route('login') }}">Already registered? Sign in</a></div>
</form>
</div></div>
@endsection
