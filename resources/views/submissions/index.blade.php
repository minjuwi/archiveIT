@extends('layouts.public')
@section('title', 'My submissions')
@section('content')
<section class="wrap section">
  <div class="page-head toolbar">
    <div><h1>My submissions</h1><p class="muted">Send your thesis or capstone project to the library. A librarian reviews it and publishes it to the repository.</p></div>
    <a class="btn" href="{{ route('submissions.create') }}">New submission</a>
  </div>
  @if ($papers->isNotEmpty())
    <div class="table-wrap"><table>
      <thead><tr><th>Title</th><th>Adviser</th><th>Status</th><th>Latest feedback</th><th><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
      @foreach ($papers as $paper)
        @php($last = $paper->reviews->firstWhere('decision', '!=', 'submitted'))
        <tr>
          <td><a href="{{ route('papers.show', $paper) }}">{{ $paper->title }}</a><div class="muted small">{{ $paper->type_label }} · {{ $paper->year }} · sent {{ $paper->created_at->format('M j, Y') }}</div></td>
          <td>{{ $paper->adviser }}</td>
          <td>@include('partials.status-tag')</td>
          <td class="small">@if ($last)<strong>{{ $last->label }}</strong>@if ($last->comments)<br>{{ Str::limit($last->comments, 140) }}@endif @else<span class="muted">None yet</span>@endif</td>
          <td class="row-actions">@if ($paper->editableBy(auth()->user()))<a href="{{ route('submissions.edit', $paper) }}">{{ $paper->status === 'submitted' ? 'Edit' : 'Revise and resubmit' }}</a>@endif</td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
  @else
    @include('partials.empty', ['title' => 'No submissions yet', 'body' => 'Use “New submission” to send your manuscript to the library for review.'])
  @endif
</section>
@endsection
