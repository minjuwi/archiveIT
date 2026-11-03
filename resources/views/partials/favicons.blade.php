{{-- Browser tab, bookmark and home-screen icons, made from the campus logo (public/images/campus-logo.webp). --}}
@php($iconVersion = @filemtime(public_path('favicon.ico')) ?: 1)
<link rel="icon" href="{{ asset('favicon.ico') }}?v={{ $iconVersion }}" sizes="16x16 32x32 48x48">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/icons/icon-32.png') }}?v={{ $iconVersion }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/icons/icon-192.png') }}?v={{ $iconVersion }}">
<link rel="apple-touch-icon" href="{{ asset('images/icons/apple-touch-icon.png') }}?v={{ $iconVersion }}">
