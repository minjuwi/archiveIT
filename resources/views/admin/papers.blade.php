@extends('layouts.admin')
@section('title', 'Papers')
@section('content')
<div class="toolbar">
  <form class="search search-inline" method="GET" action="{{ route('admin.papers.index') }}">
    <label class="sr-only" for="q">Search titles</label>
    <input id="q" type="search" name="q" value="{{ $term }}" placeholder="Search titles">
    <button class="btn btn-ghost" type="submit">Search</button>
  </form>
  <a class="btn" href="{{ route('admin.papers.create') }}">Add paper</a>
</div>
@if ($term)<p class="muted small">Showing results for “{{ $term }}”. <a href="{{ route('admin.papers.index') }}">Clear search</a></p>@endif
@if ($papers->isNotEmpty())
  <div class="table-wrap"><table>
    <thead><tr><th>Title</th><th>Type</th><th>Year</th><th>Status</th><th>Views</th><th>Downloads</th><th><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
    @foreach ($papers as $paper)
      <tr>
        <td><a href="{{ route('papers.show', $paper) }}">{{ $paper->title }}</a><div class="muted small">{{ $paper->authors->pluck('name')->join(', ') }}</div></td>
        <td>{{ $paper->type_label }}</td>
        <td>{{ $paper->year }}</td>
        <td>@include('partials.status-tag')@if ($paper->underEmbargo())<div class="muted small">Embargo to {{ $paper->embargo_until->format('M j, Y') }}</div>@endif</td>
        <td>{{ number_format($paper->views) }}</td>
        <td>{{ number_format($paper->downloads) }}</td>
        <td class="row-actions">
          <a href="{{ route('admin.papers.edit', $paper) }}">Edit</a>
          <form method="POST" action="{{ route('admin.papers.destroy', $paper) }}" onsubmit="return confirm('Delete this paper? This cannot be undone.')">@csrf @method('DELETE')<button class="linkbtn" type="submit">Delete</button></form>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
  @if ($papers->hasPages())
    <nav class="pager" aria-label="Pagination">
      @if ($papers->onFirstPage())<span class="muted">‹ Previous</span>@else<a href="{{ $papers->previousPageUrl() }}">‹ Previous</a>@endif
      <span class="muted small">Page {{ $papers->currentPage() }} of {{ $papers->lastPage() }}</span>
      @if ($papers->hasMorePages())<a href="{{ $papers->nextPageUrl() }}">Next ›</a>@else<span class="muted">Next ›</span>@endif
    </nav>
  @endif
@else
  @include('partials.empty', ['title' => $term ? 'No matching papers' : 'No papers yet', 'body' => $term ? 'Try another title or clear the search.' : 'Add a thesis or capstone project to start building the repository.'])
@endif
@endsection
