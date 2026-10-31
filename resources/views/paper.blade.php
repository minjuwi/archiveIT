@extends('layouts.public')
@section('title', $paper->title)
@section('content')
<article class="wrap section detail">
  @unless ($paper->published)<p class="notice">This paper is a draft. Only admins can see it.</p>@endunless
  <p class="paper-meta">
    <span class="tag tag-type">{{ $paper->type_label }}</span>
    <span>{{ $paper->year }}</span>
    @if ($paper->program)<a href="{{ route('browse.program', $paper->program->slug) }}">{{ $paper->program->name }}</a>@endif
  </p>
  <h1>{{ $paper->title }}</h1>
  <p class="paper-authors">@foreach ($paper->authors as $a)<a href="{{ route('author', $a->slug) }}">{{ $a->name }}</a>{{ $loop->last ? '' : ', ' }}@endforeach</p>
  <dl class="facts">
    @if ($paper->adviser)<div><dt>Adviser</dt><dd>{{ $paper->adviser }}</dd></div>@endif
    <div><dt>Year</dt><dd>{{ $paper->year }}</dd></div>
    <div><dt>Campus</dt><dd>{{ config('archiveit.campus') }}</dd></div>
  </dl>
  @if ($paper->pdf_path)<p><a class="btn" href="{{ route('papers.pdf', $paper) }}">View PDF</a></p>@endif
  <h2>Abstract</h2>
  @if ($paper->abstract)<p class="abstract">{{ $paper->abstract }}</p>@else<p class="muted">No abstract was provided for this paper.</p>@endif
  @if ($paper->keywords->isNotEmpty())
    <h2>Keywords</h2>
    <p class="chips">@foreach ($paper->keywords as $k)<a class="tag" href="{{ route('browse.keyword', $k->slug) }}">{{ $k->name }}</a>@endforeach</p>
  @endif
</article>
@endsection
