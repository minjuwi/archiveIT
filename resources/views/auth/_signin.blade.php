<form class="signin" method="post" action="{{ route('login') }}">@csrf
  <h3 style="color:var(--maroon)">{{ $heading }}</h3>
  <label for="login">{{ $label }}</label><input id="login" type="text" name="login" value="{{ old('login') }}" required>
  @error('login')<div class="err">{{ $message }}</div>@enderror
  <label for="password">Password</label><input id="password" type="password" name="password" required>
  <label style="font-weight:400"><input type="checkbox" name="remember" style="width:auto"> Keep me signed in</label>
  <p><button class="btn w">Log in</button></p>
  @isset($links)<div>{!! $links !!}</div>@endisset
</form>
