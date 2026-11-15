@extends('layouts.admin')
@section('title', 'Papers')
@section('content')
<div class="toolbar">
  <form class="search search-inline" method="GET" action="{{ route('admin.papers.index') }}">
    <label class="sr-only" for="q">Search titles</label>
    <input id="q" type="search" name="q" value="{{ $term }}" placeholder="Search titles">
    <button class="btn btn-ghost" type="submit">Search</button>
  </form>
  <div class="admin-top-actions">
    <a class="btn btn-ghost" href="{{ route('admin.papers.report') }}" title="Every paper as a spreadsheet (opens in Excel)">Download report (CSV)</a>
    <a class="btn" href="{{ route('admin.papers.create') }}">Add paper</a>
  </div>
</div>
@if ($term)<p class="muted small">Showing results for “{{ $term }}”. <a href="{{ route('admin.papers.index') }}">Clear search</a></p>@endif
@if ($attention)<p class="notice">Showing papers that <strong>need attention</strong>: missing a PDF, abstract, program or adviser. <a href="{{ route('admin.papers.index') }}">Show all papers</a></p>@endif
@if ($papers->isNotEmpty())
  <div class="table-wrap"><table>
    <thead><tr><th>Title</th><th>Type</th><th>Year</th><th>Status</th><th>Views</th><th>Downloads</th><th><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
    @foreach ($papers as $paper)
      <tr>
        <td><a href="{{ route('papers.show', $paper) }}">{{ $paper->title }}</a><div class="muted small">{{ $paper->authorsAtoZ()->pluck('name')->join(', ') }}</div>
          @if ($missing = $paper->missingItems())<div class="small missing-items">Missing: {{ implode(', ', $missing) }}</div>@endif</td>
        <td>{{ $paper->type_label }}</td>
        <td>{{ $paper->year }}</td>
        <td>@include('partials.status-tag')@if ($paper->underEmbargo())<div class="muted small">Embargo to {{ $paper->embargo_until->format('M j, Y') }}</div>@endif</td>
        <td>{{ number_format($paper->views) }}</td>
        <td>{{ number_format($paper->downloads) }}</td>
        <td><div class="row-actions">
          <a href="{{ route('admin.papers.edit', $paper) }}">Edit</a>
          @if (auth()->user()->isAdmin())
            @php($bag = $errors->getBag("delete-paper-{$paper->id}"))
            <button class="linkbtn linkbtn-danger" type="button" data-open="delete-paper-{{ $paper->id }}">Delete</button>
            {{-- Like Delete account on the Users page: what happens, then the admin's own password. Deleting is permanent. --}}
            <dialog id="delete-paper-{{ $paper->id }}" class="confirm-box" aria-labelledby="delete-paper-{{ $paper->id }}-title" @if ($bag->any()) data-open-now @endif>
              <form method="POST" action="{{ route('admin.papers.destroy', $paper) }}">
                @csrf @method('DELETE')
                <h2 id="delete-paper-{{ $paper->id }}-title">Delete “{{ $paper->title }}”?</h2>
                <p>It's removed from ArchiveIT for everyone. @if ($paper->pdf_path) Its PDF file is erased too. @endif This can't be undone.</p>
                <input type="email" value="{{ auth()->user()->email }}" autocomplete="username" hidden>
                <label for="delete-paper-{{ $paper->id }}-password">Your password <span class="muted small">to confirm it's you</span></label>
                <input id="delete-paper-{{ $paper->id }}-password" type="password" name="current_password" autocomplete="current-password" required>
                @if ($bag->has('current_password'))<p class="error">{{ $bag->first('current_password') }}</p>@endif
                <div class="confirm-actions"><button class="btn btn-danger" type="submit">Delete paper</button><button class="btn btn-ghost" type="button" data-close>Cancel</button></div>
              </form>
            </dialog>
          @endif
        </div></td>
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
