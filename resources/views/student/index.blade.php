@extends('layouts.app')
@section('title', 'My Submissions')
@section('content')
@php $steps = ['Submitted', 'Adviser Review', 'Revisions', 'Approved', 'Published']; @endphp
@forelse($theses as $t)
  @php $at = ['submitted' => 1, 'revision' => 2, 'approved' => 3, 'published' => 4, 'declined' => 1][$t->status] ?? 1; @endphp
  <div class="card">
    <h3>{{ $t->title }} @if($t->status === 'declined')<span class="badge declined">Declined</span>@endif</h3>
    <div class="mute">Submitted: {{ $t->created_at->format('m/d/Y') }} | Adviser: {{ $t->adviser?->name }}</div>
    <div class="steps">@foreach($steps as $i => $s)<div class="step {{ $i <= $at ? 'done' : '' }}"><i></i>{{ $s }}</div>@endforeach</div>
    <div class="card" style="margin:14px 0 0;background:var(--warm)"><b style="color:var(--maroon)">Adviser Feedback</b>
      @forelse($t->reviews as $rv)<p style="margin:8px 0 0">{{ $rv->comments ?: 'No comment.' }} <span class="mute">- {{ $rv->reviewer->name }}, {{ $rv->created_at->format('m/d/Y') }}</span></p>
      @empty<p class="mute" style="margin:8px 0 0">No feedback yet.</p>@endforelse</div>
  </div>
@empty
  <p class="mute">Nothing submitted yet. <a href="{{ route('submissions.create') }}">Submit your research</a>.</p>
@endforelse
@endsection
