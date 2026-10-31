@extends('layouts.app')
@section('title', 'Student Dashboard')
@section('content')
<div class="stats">
  <div class="stat"><b>{{ $theses->count() }}</b><span>Submitted</span></div>
</div>
<h3>My Submission Status</h3>
<table><tr><th>Title</th><th>Adviser</th><th>Date</th><th>Status</th></tr>
@forelse($theses as $t)
  <tr><td><a href="{{ route('submissions.index') }}">{{ \Illuminate\Support\Str::limit($t->title, 40) }}</a></td><td>{{ $t->adviser?->name }}</td><td>{{ $t->created_at->format('m/d/Y') }}</td><td><span class="badge {{ $t->status }}">{{ ucfirst($t->status) }}</span></td></tr>
@empty
  <tr><td colspan="4" class="mute">Nothing submitted yet. <a href="{{ route('submissions.create') }}">Submit your research</a>.</td></tr>
@endforelse</table>
@endsection
