<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#800000">
  @include('partials.favicons')
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,400;6..72,600&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/archiveit.css') }}?v={{ filemtime(public_path('css/archiveit.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/scholar.css') }}?v={{ filemtime(public_path('css/scholar.css')) }}">
  <title>@yield('title') – ArchiveIT</title>
</head>
<body>
<div class="public-site">
  <header class="topbar">
    <div class="wrap topbar-inner">
      <div class="brand-wrap">
        <a class="brand" href="{{ route('home') }}" aria-label="ArchiveIT home">@include('partials.campus-logo')ArchiveIT</a>
        @include('partials.role-badge')
      </div>
      <button type="button" class="nav-toggle" aria-label="Menu" aria-expanded="false" aria-controls="main-nav">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M3 6h18v2H3V6Zm0 5h18v2H3v-2Zm0 5h18v2H3v-2Z"/></svg>
      </button>
      <nav class="nav" id="main-nav" aria-label="Main">
        @php($programs = \App\Models\Program::orderBy('name')->get())
        @php($onAuthPage = request()->routeIs('login', 'admin.login', 'register'))
        {{-- Order: My library (signed in), Authors, Browse papers, then the staff button and account menu or Sign in. --}}
        @auth
          @php($newMatches = auth()->user()->newSearchMatches())
          <a href="{{ route('library.index') }}">My library @if ($newMatches)<span class="nav-badge" title="{{ $newMatches }} new {{ Str::plural('paper', $newMatches) }} match your saved searches">{{ $newMatches }}</span>@endif</a>
        @endauth
        <a href="{{ route('browse.authors') }}">Authors</a>
        @if ($onAuthPage)
          <a href="{{ route('home') }}">Browse papers</a>
        @else
        <div class="menu" id="browse">
          <a class="menu-btn" href="{{ route('home') }}" aria-haspopup="true" aria-controls="browse-menu">Browse papers <span aria-hidden="true">▾</span></a>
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
          {{-- Staff get an outlined button to the admin panel; Change password and Sign out are in the account menu. --}}
          @if (auth()->user()->isStaff())<a class="nav-btn" href="{{ route('admin.dashboard') }}">{{ auth()->user()->isAdmin() ? 'Admin' : 'Manage papers' }}</a>@endif
          @include('partials.account-menu')
        @else
          @unless ($onAuthPage)
            <a class="nav-btn nav-btn-gold" href="{{ route('login') }}">Sign in</a>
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
@include('partials.menu-script')
<dialog id="pdf-viewer" class="pdf-viewer" aria-label="PDF viewer">
  <header>
    <strong id="pdf-title">PDF</strong>
    <a class="btn btn-ghost btn-small" id="pdf-download" href="#">Download</a>
    <a class="btn btn-ghost btn-small" id="pdf-tab" href="#" target="_blank" rel="noopener">Open in new tab</a>
    <button type="button" class="btn btn-small" id="pdf-close">Close</button>
  </header>
  <iframe id="pdf-frame" title="PDF viewer"></iframe>
</dialog>
<script>
(function () {
  var d = document.getElementById('pdf-viewer');
  if (!d || !d.showModal) return;
  var f = document.getElementById('pdf-frame');
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-pdf]');
    if (!b) return;
    e.preventDefault();
    var u = b.dataset.pdf;
    document.getElementById('pdf-title').textContent = b.dataset.title || 'PDF';
    document.getElementById('pdf-download').href = u + (u.indexOf('?') > -1 ? '&' : '?') + 'download=1';
    document.getElementById('pdf-tab').href = u;
    f.src = u;
    d.showModal();
  });
  document.getElementById('pdf-close').addEventListener('click', function () { d.close(); });
  d.addEventListener('close', function () { f.src = 'about:blank'; });
  d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
})();
</script>
<script>
// Abstract buttons on paper cards. On wide screens the abstract opens in a panel over the cards below, so only one is
// open at a time, and a click anywhere else (or Esc) closes it.
(function () {
  function shut(panel) {
    panel.hidden = true;
    var b = document.querySelector('[data-abs="' + panel.id + '"]');
    if (b) { b.setAttribute('aria-expanded', 'false'); b.classList.remove('on'); }
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-abs]');
    document.querySelectorAll('.abs-panel:not([hidden])').forEach(function (p) {
      if (!p.contains(e.target) && (!b || b.dataset.abs !== p.id)) shut(p);
    });
    if (!b) return;
    var panel = document.getElementById(b.dataset.abs), open = panel.hidden;
    panel.hidden = !open;
    b.setAttribute('aria-expanded', open ? 'true' : 'false');
    b.classList.toggle('on', open);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.querySelectorAll('.abs-panel:not([hidden])').forEach(shut);
  });
})();
</script>
<script>
(function () {
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ocr]');
    if (b) b.closest('form').querySelector('[data-ocr-file]').click();
  });
  document.addEventListener('change', function (e) {
    var file = e.target.closest('[data-ocr-file]');
    if (!file || !file.files[0]) return;
    var form = file.closest('form'), btn = form.querySelector('[data-ocr]'), input = form.querySelector('input[name=q]');
    var status = form.nextElementSibling;
    var data = new FormData();
    data.append('image', file.files[0]);
    data.append('_token', document.querySelector('meta[name=csrf-token]').content);
    status.hidden = false; status.textContent = 'Reading the image…'; btn.disabled = true;
    fetch(btn.dataset.url, { method: 'POST', body: data, headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        if (res.ok && res.j.ok) {
          input.value = res.j.query; input.focus();
          status.textContent = 'Text found. Check the words, then press Search.';
        } else {
          var errs = res.j.errors && res.j.errors.image;
          status.textContent = res.j.message || (errs && errs[0]) || 'The image could not be read.';
        }
      })
      .catch(function () { status.textContent = 'The image could not be read. Please try again.'; })
      .then(function () { btn.disabled = false; file.value = ''; });
  });
})();
</script>
<script>
(function () {
  var bar = document.querySelector('.topbar'), t = document.querySelector('.nav-toggle');
  if (!bar || !t) return;
  t.addEventListener('click', function () {
    var open = bar.classList.toggle('nav-open');
    t.setAttribute('aria-expanded', open ? 'true' : 'false');
  });
})();
</script>
@auth
<script>
// Back after signing out must not bring a private page back from the browser's memory: reload it, and the site sends you to sign in.
window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
</script>
@endauth
@stack('scripts')
</body>
</html>
