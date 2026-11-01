@extends('layouts.public')
@section('title', 'My library')
@section('content')
<section class="wrap section">
  <div class="page-head"><h1>My library</h1><p class="muted">Papers you saved, newest first.</p></div>
  @forelse ($papers as $paper)
    @include('partials.paper-card')
  @empty
    @include('partials.empty', ['title' => 'Nothing saved yet', 'body' => 'Use Save on any paper to keep it here.'])
  @endforelse
</section>
@endsection
