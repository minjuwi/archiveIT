@extends('layouts.public')
@section('title', 'Authors')
@section('content')
<section class="wrap section">
  <div class="page-head">
    <h1>Authors</h1>
    <p class="muted">The authors of each published paper, grouped together. Click a name to see all of that author's papers.</p>
    <form class="search search-inline author-search" action="{{ route('browse.authors') }}" method="GET" role="search">
      <label class="sr-only" for="author-q">Search an author's name</label>
      <input id="author-q" type="search" name="q" value="{{ $term }}" placeholder="Search an author's name" autocomplete="off">
      @if ($sort !== 'newest')<input type="hidden" name="sort" value="{{ $sort }}">@endif
      <button type="submit" class="btn">Search</button>
    </form>
  </div>
  <div class="tools">
    <span class="muted">Sort by</span>
    @foreach (['newest' => 'Newest', 'oldest' => 'Oldest', 'az' => 'A to Z'] as $k => $l)
      <a @class(['on' => $sort === $k]) href="{{ request()->fullUrlWithQuery(['sort' => $k === 'newest' ? null : $k, 'page' => null]) }}">{{ $l }}</a>
    @endforeach
    @if ($term !== '')
      <span class="sep">|</span>
      <span>{{ $papers->total() }} {{ Str::plural('paper', $papers->total()) }} by “{{ $term }}”</span>
      <a href="{{ request()->fullUrlWithQuery(['q' => null, 'page' => null]) }}">Clear</a>
    @endif
  </div>
  @if ($papers->isNotEmpty())
    <ul class="author-groups">
      @foreach ($papers as $p)
        <li class="author-group">
          <h3><a href="{{ route('papers.show', $p) }}">{{ $p->title }}</a></h3>
          <p class="author-group-meta">{{ $p->type_label }} · {{ $p->year }}</p>
          <p class="author-group-names">@foreach ($p->authors as $a)@php($match = $words && collect($words)->every(fn ($w) => str_contains(mb_strtolower($a->name), $w)))<a href="{{ route('author', $a->slug) }}">@if ($match)<strong>{{ $a->name }}</strong>@else{{ $a->name }}@endif</a>@unless ($loop->last)<span class="sep" aria-hidden="true"> · </span>@endunless @endforeach</p>
        </li>
      @endforeach
    </ul>
    @include('partials.pagination', ['paginator' => $papers])
  @elseif ($term !== '')
    @include('partials.empty', ['title' => "No author matches “{$term}”", 'body' => 'Check the spelling, or search one part of the name, such as the surname.'])
  @else
    @include('partials.empty', ['title' => 'No authors yet', 'body' => 'Authors are listed once their papers are published.'])
  @endif
</section>
@endsection
