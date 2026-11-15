<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#800000">
  @include('partials.favicons')
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,400;6..72,600&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/archiveit.css') }}?v={{ filemtime(public_path('css/archiveit.css')) }}">
  <title>@yield('title') – ArchiveIT admin</title>
</head>
<body>
<div class="admin-shell">
  <aside class="side">
    <a class="side-brand" href="{{ route('admin.dashboard') }}" aria-label="ArchiveIT admin dashboard">@include('partials.campus-logo')ArchiveIT</a>
    <nav aria-label="Admin">
      <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>Dashboard</a>
      <a href="{{ route('admin.papers.index') }}" @class(['active' => request()->routeIs('admin.papers.*')])>Papers</a>
      <a href="{{ route('admin.programs.index') }}" @class(['active' => request()->routeIs('admin.programs.*')])>Programs</a>
      @if (auth()->user()->isAdmin())
        <a href="{{ route('admin.users.index') }}" @class(['active' => request()->routeIs('admin.users.*')])>Users</a>
        <a href="{{ route('admin.audit') }}" @class(['active' => request()->routeIs('admin.audit')])>Audit log</a>
        <a href="{{ route('admin.settings') }}" @class(['active' => request()->routeIs('admin.settings*')])>Settings</a>
        <a href="{{ route('admin.backup') }}" @class(['active' => request()->routeIs('admin.backup*')])>Backup</a>
      @endif
      <a href="{{ route('home') }}">View site</a>
    </nav>
  </aside>
  <div class="admin-main">
    <header class="admin-top">
      <h1>@yield('title')</h1>
      <div class="admin-top-actions">@include('partials.account-menu', ['admin' => true])</div>
    </header>
    <div class="admin-body">
      @if (session('status'))<p class="flash" role="status">{{ session('status') }}</p>@endif
      @yield('content')
    </div>
  </div>
</div>
<script>
// Back after signing out must not bring an admin page back from the browser's memory.
window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
// Pop-ups that ask before a permanent step (Delete account on Users, Delete on Papers): a [data-open] button opens
// one, its [data-close] button closes it, and after a wrong password it opens again by itself with the message.
document.addEventListener('click', function (e) {
  var open = e.target.closest('[data-open]'), box = open && document.getElementById(open.dataset.open);
  if (box && box.showModal && !box.open) box.showModal();
  var close = e.target.closest('dialog [data-close]');
  if (close) close.closest('dialog').close();
});
document.querySelectorAll('dialog[data-open-now]').forEach(function (d) { if (d.showModal) d.showModal(); });
</script>
@include('partials.menu-script')
</body>
</html>
