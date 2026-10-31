@extends('layouts.public')
@section('title', 'Authors')
@section('content')
<section class="wrap section">
  <div class="page-head"><h1>Authors</h1><p class="muted">Everyone with at least one published paper, in alphabetical order.</p></div>
  @if ($authors->isNotEmpty())
    @include('partials.author-list')
  @else
    @include('partials.empty', ['title' => 'No authors yet', 'body' => 'Authors are listed once their papers are published.'])
  @endif
</section>
@endsection
