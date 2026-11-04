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
      @if (config('archiveit.submissions'))<a href="{{ route('reviews.index') }}" @class(['active' => request()->routeIs('reviews.*')])>Submissions</a>@endif
      <a href="{{ route('admin.programs.index') }}" @class(['active' => request()->routeIs('admin.programs.*')])>Programs</a>
      <a href="{{ route('admin.taxonomy.index', 'keywords') }}" @class(['active' => request()->is('admin/keywords*')])>Keywords</a>
      <a href="{{ route('admin.taxonomy.index', 'authors') }}" @class(['active' => request()->is('admin/authors*')])>Authors</a>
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
      <div class="admin-top-actions">
        <a class="btn btn-ghost btn-small" href="{{ route('account.password') }}">Change password</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost btn-small" type="submit">Sign out</button></form>
      </div>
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
</script>
</body>
</html>
