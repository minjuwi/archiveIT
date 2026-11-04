@extends('layouts.public')
@section('title', $paper->title)
@section('content')
<article class="wrap section detail">
  @unless ($paper->published)
    <p class="notice">Not public yet ({{ strtolower($paper->status_label) }}). Only library staff{{ $paper->submitted_by ? ' and the student who submitted it' : '' }} can see this page.
      @if (config('archiveit.submissions'))
        @if ($paper->submitted_by && auth()->user()?->isStaff()) <a href="{{ route('reviews.show', $paper) }}">Open review</a>@endif
        @if ($paper->editableBy(auth()->user())) <a href="{{ route('submissions.edit', $paper) }}">Edit submission</a>@endif
      @endif
      @if (auth()->user()?->isStaff()) <a href="{{ route('admin.papers.edit', $paper) }}">Edit paper</a>@endif
    </p>
  @endunless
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
    @if ($paper->call_number || $paper->copy_status)
      <div><dt>Printed copy</dt><dd>{{ $paper->copy_status ? \App\Models\Paper::COPY_STATUSES[$paper->copy_status] : 'In the library' }}@if ($paper->call_number)<span class="muted small"> · Shelf {{ $paper->call_number }}</span>@endif</dd></div>
    @endif
    @if ($paper->published)<div><dt>Views</dt><dd>{{ number_format($paper->views) }}</dd></div><div><dt>Downloads</dt><dd>{{ number_format($paper->downloads) }}</dd></div>@endif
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
    <h2>Cite</h2>
    <table class="cite-table">
      @foreach (['APA' => [$paper->apa(true), $paper->apa()], 'MLA' => [$paper->mla(true), $paper->mla()], 'IEEE' => [$paper->ieee(true), $paper->ieee()]] as $style => [$html, $plain])
        <tr><th scope="row">{{ $style }}</th><td class="ref">{!! $html !!}</td><td><button type="button" class="chip-btn" data-copy="{{ $plain }}">Copy</button></td></tr>
      @endforeach
      <tr><th scope="row">BibTeX</th><td><pre class="bib">{{ $paper->bibtex() }}</pre></td><td><button type="button" class="chip-btn" data-copy="{{ $paper->bibtex() }}">Copy</button></td></tr>
    </table>
    <div class="actions">
      <a class="btn btn-ghost btn-small" href="{{ route('cite.paper', [$paper, 'bib']) }}">Download BibTeX</a>
      <a class="btn btn-ghost btn-small" href="{{ route('cite.paper', [$paper, 'ris']) }}">Download RIS (EndNote, Zotero, Mendeley)</a>
      <form method="dialog"><button class="btn">Close</button></form>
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
