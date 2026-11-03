@extends('layouts.public')
@section('title', 'Reviews')
@section('content')
<section class="wrap section">
  <div class="page-head"><h1>Reviews</h1>
    <p class="muted">{{ auth()->user()->isAdmin() ? 'Every student submission. Publish approved papers from their review page.' : 'Submissions from students who chose you as adviser.' }}</p></div>
  <nav class="tools" aria-label="Filter">
    @foreach (['pending' => 'Waiting for review', 'approved' => 'Approved', 'reviewed' => 'Returned or published', 'all' => 'All'] as $k => $l)
      <a @class(['on' => $filter === $k]) href="{{ route('reviews.index', ['filter' => $k]) }}">{{ $l }}</a>
    @endforeach
  </nav>
  @if ($papers->isNotEmpty())
    <div class="table-wrap"><table>
      <thead><tr><th>Title</th><th>Student</th>@if (auth()->user()->isAdmin())<th>Adviser</th>@endif<th>Status</th><th>Updated</th></tr></thead>
      <tbody>
      @foreach ($papers as $paper)
        <tr>
          <td><a href="{{ route('reviews.show', $paper) }}">{{ $paper->title }}</a><div class="muted small">{{ $paper->authors->pluck('name')->join(', ') }}</div></td>
          <td>{{ $paper->submitter?->name }}</td>
          @if (auth()->user()->isAdmin())<td>{{ $paper->adviserUser?->name ?? $paper->adviser }}</td>@endif
          <td>@include('partials.status-tag')</td>
          <td class="small">{{ $paper->updated_at->format('M j, Y') }}</td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
    @include('partials.pagination', ['paginator' => $papers])
  @else
    @include('partials.empty', ['title' => 'Nothing here', 'body' => $filter === 'pending' ? 'No submissions are waiting for your review.' : 'No submissions match this filter.'])
  @endif
</section>
@endsection
