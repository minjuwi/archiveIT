@extends('layouts.app')
@section('title', 'Review Submission')
@section('content')
<div class="row" style="align-items:flex-start">
  <div class="card" style="flex:2"><h2>{{ $thesis->title }}</h2>
    <div class="mute">{{ $thesis->authors }} | {{ $thesis->department }} | A.Y. {{ $thesis->school_year }}</div>
    <h3 style="margin-top:16px">Abstract</h3><p style="line-height:1.6">{{ $thesis->abstract }}</p>
    <p><a class="btn" href="{{ route('thesis.download', $thesis) }}">Download manuscript (PDF)</a></p>
    @foreach($thesis->reviews as $rv)<p class="mute">{{ $rv->created_at->format('m/d/Y') }} - {{ $rv->reviewer->name }}: <b>{{ $rv->decision }}</b>{{ $rv->comments ? ' - '.$rv->comments : '' }}</p>@endforeach</div>
  <div class="card" style="flex:1"><b style="color:var(--maroon)">Reviewer Comments</b>
    <form method="post" action="{{ route('reviews.decide', $thesis) }}">@csrf
      <textarea name="comments" style="margin-top:8px"></textarea><label>Decision</label>
      <button class="btn gold w" name="decision" value="revision">Request Revision</button>
      <button class="btn w" name="decision" value="approved">Approve</button>
      <button class="btn line w" name="decision" value="declined">Decline</button></form>
    @if(auth()->user()->role === 'admin' && $thesis->status === 'approved')
      <form method="post" action="{{ route('reviews.publish', $thesis) }}">@csrf<button class="btn gold w">Publish to Repository</button></form>@endif</div>
</div>
@endsection
