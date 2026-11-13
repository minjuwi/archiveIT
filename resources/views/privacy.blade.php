@extends('layouts.public')
@section('title', 'Privacy Notice')
@section('content')
{{-- The Privacy Notice as its own page, for links opened directly (a bookmark, a new tab, no JavaScript). The site's
     Privacy Notice links normally open the same text in a window over the page instead (layouts/public). --}}
@php
  // The Back buttons' link: the page before, when it's on this site and isn't this page; otherwise the home page.
  // (In the browser the script below goes back in history instead, so the page before comes back as it was.)
  $previous = url()->previous();
  $onSite = $previous === url('/') || str_starts_with($previous, url('/') . '/');
  $back = $onSite && parse_url($previous, PHP_URL_PATH) !== '/privacy' ? $previous : route('home');
@endphp
<section class="wrap section">
  <p class="privacy-back-top"><a class="btn btn-ghost btn-small" href="{{ $back }}" data-back>‹ Back</a></p>
  <div class="page-head"><h1>Privacy Notice</h1></div>
  <div class="privacy">
    @include('partials.privacy-notice', ['level' => 2])
    <p class="privacy-back"><a class="btn btn-ghost" href="{{ $back }}" data-back>‹ Back</a></p>
  </div>
</section>
@endsection

@push('scripts')
<script>
// Back: when the page before is on this site, go back in the browser, so that page comes back as it was. In a new tab
// that Sign up opened there is nothing to go back to, so close the tab: Sign up is still open, half filled, in the tab
// before. If neither happens (the browser won't close the tab), the button's own link is used.
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-back]');
  if (!b || document.referrer.indexOf(location.origin + '/') !== 0) return;
  e.preventDefault();
  var fallback = setTimeout(function () { location.href = b.href; }, 400);
  addEventListener('pagehide', function () { clearTimeout(fallback); }, { once: true });
  if (history.length > 1) history.back(); else window.close();
});
</script>
@endpush
