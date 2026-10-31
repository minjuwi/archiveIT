@php
  $u = auth()->user(); $f = request('filter');
  $menu = match($u->role) {
    'student' => [['Dashboard', route('student.dashboard'), request()->routeIs('student.dashboard')], ['Submit Research', route('submissions.create'), request()->routeIs('submissions.create')], ['My Submissions', route('submissions.index'), request()->routeIs('submissions.index')], ['Browse Repository', route('repository'), false]],
    'faculty' => [['Pending Reviews', route('reviews.index', ['filter' => 'pending']), request()->routeIs('reviews.*') && $f !== 'reviewed'], ['Reviewed', route('reviews.index', ['filter' => 'reviewed']), $f === 'reviewed'], ['Browse Repository', route('repository'), false]],
    default => [['Dashboard', route('admin.dashboard'), request()->routeIs('admin.dashboard')], ['Manage Submissions', route('reviews.index'), request()->routeIs('reviews.*')], ['Repository', route('repository'), false]],
  };
@endphp
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') | ArchiveIT</title>@include('partials.style')</head>
<body><div class="app">
<aside class="sb"><div class="logo"><img src="{{ asset('images/archiveit-logo-cropped.png') }}" alt="ArchiveIT"></div>
  @foreach($menu as [$label, $url, $on])<a href="{{ $url }}" class="{{ $on ? 'on' : '' }}">{{ $label }}</a>@endforeach</aside>
<div class="main">
  <header class="bar"><span>@yield('title')</span>
    <nav><small>{{ $u->name }}{{ $u->department ? ' | '.$u->department : '' }}</small>
      <form method="post" action="{{ route('logout') }}">@csrf<button>Sign out</button></form></nav></header>
  <div class="content">@if(session('ok'))<div class="ok">{{ session('ok') }}</div>@endif @yield('content')</div>
</div></div></body></html>
