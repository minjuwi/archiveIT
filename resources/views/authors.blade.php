@extends('layouts.public')
@section('title', 'Authors')
@section('content')
<section class="wrap section">
  <div class="page-head"><h1>Authors</h1><p class="muted">The authors of each published paper, grouped together, newest first. Click a name to see all of that author's papers.</p></div>
  @if ($papers->isNotEmpty())
    <ul class="author-groups">
      @foreach ($papers as $p)
        <li>
          <h3><a href="{{ route('papers.show', $p) }}">{{ $p->title }}</a></h3>
          <p class="author-group-meta">{{ $p->type_label }} · {{ $p->year }}</p>
          <p class="author-group-names">@foreach ($p->authors as $a)<a href="{{ route('author', $a->slug) }}">{{ $a->name }}</a>@unless ($loop->last)<span class="sep" aria-hidden="true"> · </span>@endunless @endforeach</p>
        </li>
      @endforeach
    </ul>
    @include('partials.pagination', ['paginator' => $papers])
  @else
    @include('partials.empty', ['title' => 'No authors yet', 'body' => 'Authors are listed once their papers are published.'])
  @endif
</section>
@endsection
