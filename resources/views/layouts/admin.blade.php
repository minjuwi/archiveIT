<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#800000">
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='8' fill='%23800000'/%3E%3Cpath d='M15 48 29 15h7l14 33h-9l-3-8H26l-3 8zm14-16h7l-3-9z' fill='%23D4AF37'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,400;6..72,600&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/archiveit.css') }}">
  <title>@yield('title') – ArchiveIT admin</title>
</head>
<body>
<div class="admin-shell">
  <aside class="side">
    <a class="side-brand" href="{{ route('admin.papers.index') }}">ArchiveIT</a>
    <nav aria-label="Admin">
      <a href="{{ route('admin.papers.index') }}" @class(['active' => request()->routeIs('admin.papers.*')])>Papers</a>
      <a href="{{ route('admin.programs.index') }}" @class(['active' => request()->routeIs('admin.programs.*')])>Programs</a>
      <a href="{{ route('home') }}">View site</a>
    </nav>
  </aside>
  <div class="admin-main">
    <header class="admin-top">
      <h1>@yield('title')</h1>
      <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost btn-small" type="submit">Sign out</button></form>
    </header>
    <div class="admin-body">
      @if (session('status'))<p class="flash" role="status">{{ session('status') }}</p>@endif
      @yield('content')
    </div>
  </div>
</div>
</body>
</html>
