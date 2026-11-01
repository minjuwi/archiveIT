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
  <link rel="stylesheet" href="{{ asset('css/scholar.css') }}">
  <title>@yield('title') – ArchiveIT</title>
</head>
<body>
<div class="public-site">
  <header class="topbar">
    <div class="wrap topbar-inner">
      <a class="brand" href="{{ route('home') }}" aria-label="ArchiveIT home">ArchiveIT</a>
      <nav class="nav" aria-label="Main">
        <a href="{{ route('browse.authors') }}">Authors</a>
        @auth
          <a href="{{ route('library.index') }}">My library</a>
          <a href="{{ route('alerts.index') }}">Alerts</a>
        @endauth
        @php($programs = \App\Models\Program::orderBy('name')->get())
        @php($onAuthPage = request()->routeIs('login', 'admin.login', 'register'))
        @if ($onAuthPage)
          <a href="{{ route('home') }}">Browse papers</a>
        @else
        <div class="menu" id="browse">
          <button type="button" class="menu-btn" aria-haspopup="true" aria-expanded="false" aria-controls="browse-menu">Browse papers <span aria-hidden="true">▾</span></button>
          <div class="menu-panel" id="browse-menu">
            <div>
              <h4>By type</h4>
              <a href="{{ route('browse.type', 'thesis') }}">Theses</a>
              <a href="{{ route('browse.type', 'capstone') }}">Capstone projects</a>
            </div>
            <div>
              <h4>Last 5 years</h4>
              @foreach (range(now()->year, now()->year - 4) as $y)
                <a href="{{ route('browse.year', $y) }}">{{ $y }}</a>
              @endforeach
            </div>
            <div>
              <h4>By program</h4>
              @forelse ($programs as $p)
                <a href="{{ route('browse.program', $p->slug) }}">{{ $p->name }}</a>
              @empty
                <span class="menu-empty">No programs yet</span>
              @endforelse
            </div>
            <div class="menu-all"><a href="{{ route('browse.all') }}">Browse all papers</a></div>
          </div>
        </div>
        @endif
        @auth
          @if (auth()->user()->isAdmin())<a href="{{ route('admin.papers.index') }}">Admin</a>@endif
          <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="menu-btn">Sign out</button></form>
        @else
          @unless (request()->routeIs('login', 'admin.login', 'register'))
            <a href="{{ route('login') }}">Sign in</a>
          @endunless
        @endauth
      </nav>
    </div>
  </header>

  <main>
    @if (session('status'))<div class="wrap section" style="padding-bottom:0"><p class="flash" role="status">{{ session('status') }}</p></div>@endif
    @yield('content')
  </main>

  <footer class="site-footer">
    <div class="wrap">
      <p class="footer-title">ArchiveIT</p>
      <p>The thesis and capstone repository of {{ config('archiveit.campus') }}.</p>
      <p class="footer-small">© {{ now()->year }} {{ config('archiveit.campus') }}.</p>
    </div>
  </footer>
</div>
<script>
(function () {
  var menu = document.getElementById('browse');
  if (!menu) return;
  var btn = menu.querySelector('.menu-btn');
  function set(o) { menu.classList.toggle('is-open', o); btn.setAttribute('aria-expanded', o ? 'true' : 'false'); }
  btn.addEventListener('click', function () { set(!menu.classList.contains('is-open')); });
  document.addEventListener('pointerdown', function (e) { if (!menu.contains(e.target)) set(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });
})();
</script>
@stack('scripts')
</body>
</html>
