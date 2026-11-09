@extends('layouts.public')
@section('title', $heading)
@section('content')
@php($sort = $params['sort'] ?? ($term !== '' ? 'relevance' : 'newest'))
@php($hasQuery = collect($params)->except('sort')->isNotEmpty())
<section class="wrap section">
  <div class="page-head">
    <h1>{{ $heading }}</h1>
    @if ($sub)<p class="muted">{{ $sub }}</p>@endif
    @include('partials.search', ['inline' => true])
  </div>
  @if ($tools)
    <div class="tools">
      <span class="muted">Sort by</span>
      @foreach (['relevance' => 'Relevance', 'newest' => 'Newest', 'oldest' => 'Oldest'] as $k => $l)
        <a @class(['on' => $sort === $k]) href="{{ request()->fullUrlWithQuery(['sort' => $k, 'page' => null]) }}">{{ $l }}</a>
      @endforeach
      <span class="sep">|</span>
      <span class="muted">Since</span>
      <a @class(['on' => empty($params['since'])]) href="{{ request()->fullUrlWithQuery(['since' => null, 'page' => null]) }}">Any time</a>
      @foreach ([now()->year, now()->year - 1, now()->year - 4] as $y)
        <a @class(['on' => ($params['since'] ?? null) == $y]) href="{{ request()->fullUrlWithQuery(['since' => $y, 'page' => null]) }}">{{ $y }}</a>
      @endforeach
      <span class="sep">|</span>
      <a href="{{ route('search.advanced', $params) }}">Advanced search</a>
      @if ($papers->total())
        <span class="sep">|</span>
        <span class="muted">Export</span>
        <a href="{{ route('cite.search', ['bib'] + $params) }}">BibTeX</a>
        <a href="{{ route('cite.search', ['ris'] + $params) }}">RIS</a>
      @endif
      @if ($hasQuery)
        <span class="sep">|</span>
        @auth
          <form class="inline-form" method="POST" action="{{ route('saved-searches.store') }}">@csrf
            @foreach (collect($params)->except('sort') as $k => $v)<input type="hidden" name="params[{{ $k }}]" value="{{ $v }}">@endforeach
            <button class="linkbtn" type="submit">Save search &amp; email me new papers</button>
          </form>
        @else
          <a href="{{ route('login', ['next' => url()->full()]) }}">Sign in to get alerts for this search</a>
        @endauth
      @endif
    </div>
  @endif
  @if ($papers->isNotEmpty())
    <div class="paper-grid">@foreach ($papers as $paper) @include('partials.paper-card') @endforeach</div>
  @else
    @include('partials.empty', $hasQuery || $term
      ? ['title' => 'No matches', 'body' => 'Try a different title, author, adviser, keyword, or a wider year range.']
      : ['title' => 'No papers yet', 'body' => 'Published papers in this category will appear here.'])
  @endif
  @if ($papers->hasPages())
    <nav class="pager" aria-label="Pagination">
      @if ($papers->onFirstPage())<span class="muted">‹ Previous</span>@else<a href="{{ $papers->previousPageUrl() }}" rel="prev">‹ Previous</a>@endif
      <span class="muted small">Page {{ $papers->currentPage() }} of {{ $papers->lastPage() }}</span>
      @if ($papers->hasMorePages())<a href="{{ $papers->nextPageUrl() }}" rel="next">Next ›</a>@else<span class="muted">Next ›</span>@endif
    </nav>
  @endif
  <p class="result-count muted small">{{ $papers->total() }} {{ Str::plural('paper', $papers->total()) }}</p>
</section>
@endsection
