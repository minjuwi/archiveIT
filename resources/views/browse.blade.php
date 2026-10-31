@extends('layouts.public')
@section('title', $heading)
@section('content')
<section class="wrap section">
  <div class="page-head">
    <h1>{{ $heading }}</h1>
    @if ($sub)<p class="muted">{{ $sub }}</p>@endif
    @include('partials.search', ['inline' => true])
  </div>
  @forelse ($papers as $paper)
    @include('partials.paper-card')
  @empty
    @include('partials.empty', $term
      ? ['title' => 'No matches', 'body' => 'Try a different title, author, adviser, or keyword.']
      : ['title' => 'No papers yet', 'body' => 'Published papers in this category will appear here.'])
  @endforelse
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
