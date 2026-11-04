@extends('layouts.public')
@section('title', 'Change password')
@section('content')
<section class="wrap section">
  <div class="page-head"><h1>Change password</h1>
    <p class="muted">Signed in as {{ auth()->user()->email }}.</p></div>
  @if ($reset)
    <p class="notice" role="alert">An admin reset your password. Enter the temporary password you were given as your current password, then choose your own.</p>
  @elseif ($forced)
    <p class="notice" role="alert">Your password is too easy to guess. Choose a new one to keep using ArchiveIT.</p>
  @endif
  <form class="form" method="POST" action="{{ route('account.password.update') }}" novalidate>
    @csrf @method('PUT')
    <div class="field"><label for="current_password">Current password</label>
      @include('partials.password-input', ['id' => 'current_password', 'name' => 'current_password', 'autocomplete' => 'current-password'])
      @error('current_password')<p class="error">{{ $message }}</p>@enderror</div>
    <div class="field"><label for="password">New password <span class="muted">At least 8 characters, with letters and numbers</span></label>
      @include('partials.password-input', ['id' => 'password', 'name' => 'password', 'autocomplete' => 'new-password'])
      @error('password')<p class="error">{{ $message }}</p>@enderror</div>
    <div class="field"><label for="password_confirmation">Confirm new password</label>
      @include('partials.password-input', ['id' => 'password_confirmation', 'name' => 'password_confirmation', 'autocomplete' => 'new-password'])</div>
    <div class="form-actions">
      <button class="btn" type="submit">Change password</button>
      @unless ($forced)<a class="btn btn-ghost" href="{{ route('home') }}">Cancel</a>@endunless
    </div>
  </form>
</section>
@endsection
