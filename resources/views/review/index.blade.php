@extends('layouts.app')
@section('title', $heading)
@section('content')
<table><tr><th>Title</th><th>Author(s)</th><th>Date</th><th>Status</th><th>Action</th></tr>
@forelse($theses as $t)
  <tr><td>{{ $t->title }}</td><td>{{ $t->authors }}</td><td>{{ $t->created_at->format('m/d/Y') }}</td>
    <td><span class="badge {{ $t->status }}">{{ ucfirst($t->status) }}</span></td>
    <td><a class="btn" href="{{ route('reviews.show', $t) }}">{{ $t->status === 'submitted' ? 'Review' : 'Open' }}</a></td></tr>
@empty
  <tr><td colspan="5" class="mute">Nothing here yet.</td></tr>
@endforelse</table>
@endsection
