@extends('layouts.public')
@section('title', 'Home')
@section('content')
<section class="hero">
  <div class="wrap hero-inner">
    <h1>Find the thesis and capstone work of our campus</h1>
    <p class="hero-sub">Search the research of {{ config('archiveit.campus') }} by title, author, adviser, or keyword.</p>
    @include('partials.search')
    @if ($explore->isNotEmpty())
      {{-- One link per line, so there is a space between them: on a phone the keywords can then wrap onto the next line.
           Printed back to back they were one long word to the browser and ran off the right edge of the screen. --}}
      <p class="popular">Explore keywords:
        @foreach ($explore as $k)
          <a href="{{ route('browse.keyword', $k->slug) }}">{{ $k->name }}</a>
        @endforeach
      </p>
    @endif
  </div>
</section>

<section class="wrap section">
  <div class="section-head">
    <div><h2>Latest papers</h2><p class="muted">The most recent theses and capstone projects added to the repository.</p></div>
  </div>
  @if ($latest->isNotEmpty())
    <div class="paper-grid">@foreach ($latest as $paper) @include('partials.paper-card') @endforeach</div>
    <p class="section-more"><a class="btn btn-ghost" href="{{ route('browse.all') }}">Browse all papers</a></p>
  @else
    @include('partials.empty')
  @endif
</section>

@if ($trending->isNotEmpty())
<section class="wrap section">
  <div class="section-head">
    <div><h2>Trending this month</h2><p class="muted">The papers opened most often in the last 30 days.</p></div>
  </div>
  <div class="paper-grid">@foreach ($trending as $paper) @include('partials.paper-card') @endforeach</div>
</section>
@endif
@endsection
