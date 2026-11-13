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
      <p class="footer-small">© {{ now()->year }} {{ config('archiveit.campus') }}. <span aria-hidden="true">·</span> <a href="{{ route('privacy') }}" data-privacy>Privacy Notice</a></p>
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
{{-- The Abstract window: a paper card's Abstract button fills it from its card and opens it. --}}
<dialog id="abstract-viewer" class="abstract-viewer" aria-labelledby="av-title">
  <div class="av-body">
    <div class="av-head">
      <span class="av-label">Abstract</span>
      <button type="button" class="av-x" data-av-close aria-label="Close">&times;</button>
    </div>
    <h2 id="av-title" class="av-title"></h2>
    <p class="av-authors"></p>
    <p class="av-meta"></p>
    <p class="av-text"></p>
  </div>
  <div class="av-actions">
    <a class="btn" id="av-open" href="#">Read the full paper</a>
    <span id="av-pdf"></span>
    <button type="button" class="btn btn-ghost av-close" data-av-close>Close</button>
  </div>
</dialog>
<script>
// Abstract buttons on paper cards: open the reading window with the card's title, authors, details and abstract,
// plus "Read the full paper" and the card's own PDF button. It closes with ×, Close, Esc or a click outside it.
(function () {
  var d = document.getElementById('abstract-viewer');
  if (!d || !d.showModal) return;
  var q = function (sel) { return d.querySelector(sel); };
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-abs]');
    if (!b) return;
    var card = b.closest('.paper'), link = card.querySelector('h3 a'), authors = card.querySelector('.paper-authors');
    q('#av-title').textContent = link.textContent;
    q('#av-open').href = link.href;
    q('.av-authors').textContent = authors ? authors.textContent : '';
    var meta = q('.av-meta');
    meta.textContent = '';
    card.querySelectorAll('.paper-meta > span').forEach(function (s) {
      var pill = document.createElement('span');
      pill.className = s.classList.contains('tag') ? 'av-pill av-type' : 'av-pill';
      pill.textContent = s.textContent.trim();
      meta.appendChild(pill);
    });
    q('.av-text').textContent = document.getElementById(b.dataset.abs).querySelector('p').textContent;
    var pdf = q('#av-pdf'), own = card.querySelector('.card-actions [data-pdf], .card-actions .locked');
    pdf.textContent = '';
    if (own) pdf.appendChild(own.cloneNode(true));
    // The page's scrollbar is hidden while the window is open; keep its room so the page doesn't shift sideways.
    document.documentElement.style.setProperty('--scrollbar-gap', (window.innerWidth - document.documentElement.clientWidth) + 'px');
    d.showModal();
    q('.av-body').scrollTop = 0;
  });
  d.addEventListener('click', function (e) {
    // A click outside the window, on × or Close, or on View PDF (the PDF viewer opens in its place) closes it.
    if (e.target === d || e.target.closest('[data-av-close]') || e.target.closest('[data-pdf]')) d.close();
  });
})();
</script>
{{-- The Privacy Notice window: the Privacy Notice links (data-privacy, in the footer and on Sign up) open it over the
     page like the Abstract window, so nobody leaves the page they're on. Without JavaScript the links open /privacy. --}}
<dialog id="privacy-viewer" class="abstract-viewer privacy-viewer" aria-labelledby="pv-title">
  <div class="av-body">
    <div class="av-head">
      <span class="av-label">Privacy</span>
      <button type="button" class="av-x" data-pv-close aria-label="Close">&times;</button>
    </div>
    <h2 id="pv-title" class="av-title">Privacy Notice</h2>
    <div class="privacy">@include('partials.privacy-notice', ['level' => 3])</div>
  </div>
  <div class="av-actions">
    {{-- Sign up only: "I agree" ticks the form's Privacy Notice box and closes the window --}}
    @if (request()->routeIs('register'))<button type="button" class="btn" data-pv-agree>I agree</button>@endif
    <button type="button" class="btn btn-ghost av-close" data-pv-close>Close</button>
  </div>
</dialog>
<script>
// Privacy Notice links open the window above. It closes with ×, Close, Esc or a click outside it, and on Sign up with
// "I agree" too, which ticks the box. Ctrl/Cmd-click still opens the /privacy page in a new tab.
(function () {
  var d = document.getElementById('privacy-viewer');
  if (!d || !d.showModal) return;
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-privacy]');
    if (!a || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    // The page's scrollbar is hidden while the window is open; keep its room so the page doesn't shift sideways.
    document.documentElement.style.setProperty('--scrollbar-gap', (window.innerWidth - document.documentElement.clientWidth) + 'px');
    d.showModal();
    d.querySelector('.av-body').scrollTop = 0;
  });
  d.addEventListener('click', function (e) {
    var agree = e.target.closest('[data-pv-agree]'), box = document.querySelector('input[name=privacy]');
    if (agree && box) { box.checked = true; box.dispatchEvent(new Event('change', { bubbles: true })); }
    if (e.target === d || agree || e.target.closest('[data-pv-close]')) d.close();
  });
})();
</script>
@auth
{{-- Pop-up message at the bottom of the screen, e.g. "★ Saved to your library." after Save, with a My library link.
     Empty until there is something to say; role="status" lets screen readers read the message out. --}}
<div id="toast" class="toast" role="status" aria-live="polite" data-library="{{ route('library.index') }}"></div>
<script>
// Save / ★ Saved (paper cards and paper pages) saves without reloading, so you stay where you were, and the pop-up
// above says it worked. On My library a paper you remove leaves the list. If anything goes wrong (for example you
// were signed out in the meantime), the form is sent the normal way instead.
(function () {
  var toast = document.getElementById('toast');
  if (!toast || !window.fetch) return;
  var timer;
  function show(message) {
    toast.textContent = '';
    var text = document.createElement('span');
    text.textContent = message;
    toast.appendChild(text);
    if (location.pathname !== new URL(toast.dataset.library).pathname) {
      var link = document.createElement('a');
      link.href = toast.dataset.library;
      link.textContent = 'Open My library';
      toast.appendChild(link);
    }
    toast.classList.add('show');
    clearTimeout(timer);
    timer = setTimeout(function () {
      toast.classList.remove('show');
      timer = setTimeout(function () { toast.textContent = ''; }, 300); // emptied once it has faded out
    }, 4000);
  }
  document.addEventListener('submit', function (e) {
    var form = e.target.closest('form[data-save]');
    if (!form) return;
    e.preventDefault();
    var button = form.querySelector('button');
    if (button.disabled) return;
    button.disabled = true;
    button.textContent = button.classList.contains('saved') ? 'Removing…' : 'Saving…'; // at once, even if the site is slow
    fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (res) {
        // A paper can be on the page twice (Latest papers and Trending this month): all its Save buttons change.
        document.querySelectorAll('form[data-save]').forEach(function (f) {
          if (f.action !== form.action) return;
          var b = f.querySelector('button');
          b.textContent = res.saved ? '★ Saved' : '☆ Save';
          b.classList.toggle('saved', res.saved);
        });
        show((res.saved ? '★ ' : '') + res.message);
        // My library: the paper leaves the list with its note; when none are left, its empty message takes their place.
        var card = form.closest('.library .paper');
        if (card && !res.saved) {
          var note = card.nextElementSibling && card.nextElementSibling.matches('.lib-note') ? card.nextElementSibling : null;
          card.classList.add('leaving');
          if (note) note.classList.add('leaving');
          setTimeout(function () {
            card.remove();
            if (note) note.remove();
            var empty = document.getElementById('library-empty');
            if (empty && !document.querySelector('.library .paper')) empty.replaceWith(empty.content.cloneNode(true));
          }, 250);
        }
      })
      .catch(function () { form.submit(); })
      .then(function () { button.disabled = false; });
  });
})();
</script>
@endauth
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
