@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('content')
<div class="stats">
  <div class="stat"><b>{{ $total }}</b><span>Total Repository</span></div>
  <div class="stat"><b>{{ $counts['revision'] ?? 0 }}</b><span>In Revision</span></div>
  <div class="stat"><b>{{ $counts['published'] ?? 0 }}</b><span>Published</span></div>
</div>
<h3>Recent Activity</h3>
<table><tr><th>Title</th><th>Department</th><th>Adviser</th><th>Status</th></tr>
@forelse($recent as $t)
  <tr><td><a href="{{ route('reviews.show', $t) }}">{{ \Illuminate\Support\Str::limit($t->title, 50) }}</a></td><td>{{ $t->department }}</td><td>{{ $t->adviser?->name }}</td><td><span class="badge {{ $t->status }}">{{ ucfirst($t->status) }}</span></td></tr>
@empty<tr><td colspan="4" class="mute">No activity yet.</td></tr>@endforelse</table>
@endsection
