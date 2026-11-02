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
  @if ($paper->pdf_path)<p>@include('partials.pdf-button', ['paper' => $paper, 'class' => 'btn'])</p>@endif
  <div class="actions">
    <button type="button" class="chip-btn" data-open="cite">Cite</button>
    @auth
      <form class="inline-form" method="POST" action="{{ route('library.toggle', $paper) }}">@csrf<button type="submit" @class(['chip-btn', 'saved' => $saved])>{{ $saved ? '★ Saved' : '☆ Save' }}</button></form>
    @else
      <a class="chip-btn" href="{{ route('login') }}">☆ Save</a>
    @endauth
    <a class="chip-btn" href="{{ route('papers.cited-by', $paper) }}">Cited by {{ $paper->cited_by_count }}</a>
    <a class="chip-btn" href="{{ route('papers.related', $paper) }}">Related articles</a>
    @if ($versions > 1)<a class="chip-btn" href="{{ route('papers.versions', $paper) }}">All {{ $versions }} versions</a>@endif
  </div>
  <dialog id="cite" class="cite-box">
    <h2>Cite (APA)</h2>
    <p class="ref">{!! $paper->apa(true) !!}</p>
    <div class="actions">
      <button type="button" class="btn" data-copy="{{ $paper->apa() }}">Copy</button>
      <form method="dialog"><button class="btn btn-ghost">Close</button></form>
    </div>
  </dialog>
  <h2>Abstract</h2>
  @if ($paper->abstract)<p class="abstract">{{ $paper->abstract }}</p>@else<p class="muted">No abstract was provided for this paper.</p>@endif
  @if ($paper->keywords->isNotEmpty())
    <h2>Keywords</h2>
    <p class="chips">@foreach ($paper->keywords as $k)<a class="tag" href="{{ route('browse.keyword', $k->slug) }}">{{ $k->name }}</a>@endforeach</p>
  @endif
</article>
@endsection
@push('scripts')
<script>
document.querySelectorAll('[data-open]').forEach(function (b) { b.addEventListener('click', function () { document.getElementById(b.dataset.open).showModal(); }); });
document.querySelectorAll('[data-copy]').forEach(function (b) { b.addEventListener('click', function () { navigator.clipboard.writeText(b.dataset.copy).then(function () { b.textContent = 'Copied'; }); }); });
</script>
@endpush
