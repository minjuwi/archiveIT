{{-- One account button for the signed-in person: on the site (layouts/public) it shows the first name, in the admin
     panel (layouts/admin, $admin = true) the full name and role. Inside: who is signed in, Change password, Sign out.
     It opens like "Browse papers" (partials/menu-script); on phones the site shows its items at the bottom of the ☰ list. --}}
@php($me = auth()->user())
<div class="menu account-menu">
  <button type="button" @class(['menu-btn', 'account-btn', 'admin-account-btn' => $admin ?? false]) aria-haspopup="true" aria-expanded="false" aria-controls="account-menu">
    @if ($admin ?? false)
      <span class="admin-who">{{ $me->name }}</span>
      @include('partials.role-badge')
    @else
      <span class="account-name">{{ $me->first_name }}</span>
    @endif
    <span class="caret" aria-hidden="true">▾</span>
  </button>
  <div class="menu-panel account-panel" id="account-menu">
    <p class="account-who">
      <strong>{{ $me->name }}</strong>
      <span>{{ $me->email }}</span>
    </p>
    <a href="{{ route('account.password') }}">Change password</a>
    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
  </div>
</div>
