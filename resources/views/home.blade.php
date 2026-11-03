@extends('layouts.public')
@section('title', 'Home')
@section('content')
<section class="hero">
  <div class="wrap hero-inner">
    <h1>Find the thesis and capstone work of our campus</h1>
    <p class="hero-sub">Search the research of {{ config('archiveit.campus') }} by title, author, adviser, or keyword.</p>
    @include('partials.search')
    @if ($popular->isNotEmpty())
      <p class="popular">Popular keywords: @foreach ($popular as $k)<a href="{{ route('browse.keyword', $k->slug) }}">{{ $k->name }}</a>@endforeach</p>
    @endif
  </div>
</section>

<section class="wrap section">
  <div class="section-head">
    <div><h2>Latest papers</h2><p class="muted">The most recent theses and capstone projects added to the repository.</p></div>
    <a class="link" href="{{ route('browse.all') }}">Browse all papers</a>
  </div>
  @forelse ($latest as $paper) @include('partials.paper-card') @empty @include('partials.empty') @endforelse
</section>

@if ($trending->isNotEmpty())
<section class="wrap section">
  <div class="section-head">
    <div><h2>Trending this month</h2><p class="muted">The papers opened most often in the last 30 days.</p></div>
  </div>
  @foreach ($trending as $paper) @include('partials.paper-card') @endforeach
</section>
@endif

<section class="wrap section">
  <div class="section-head">
    <div><h2>Authors with the most papers</h2><p class="muted">Students and researchers with the most published work in the repository.</p></div>
    <a class="link" href="{{ route('browse.authors') }}">Browse all authors</a>
  </div>
  @if ($topAuthors->isNotEmpty())
    @include('partials.author-list', ['authors' => $topAuthors])
  @else
    @include('partials.empty', ['title' => 'No authors yet', 'body' => 'Authors are listed once their papers are published.'])
  @endif
</section>
@endsection
