@extends('layouts.public')
@section('title', 'Bibliography')
@section('content')
<section class="wrap section">
  <p><a href="{{ route('library.index', ['folder' => $folder?->id]) }}">‹ Back to my library</a></p>
  <div class="page-head"><h1>{{ $heading }}</h1>
    <p class="muted">{{ $papers->count() }} {{ Str::plural('paper', $papers->count()) }} from {{ $folder ? "the folder “{$folder->name}”" : 'your whole library' }}, in alphabetical order.</p></div>
  <nav class="tools" aria-label="Citation style">
    <span class="muted">Style</span>
    @foreach (['apa' => 'APA 7', 'mla' => 'MLA 9', 'ieee' => 'IEEE'] as $k => $l)
      <a @class(['on' => $style === $k]) href="{{ route('library.bibliography', ['folder' => $folder?->id, 'style' => $k]) }}">{{ $l }}</a>
    @endforeach
  </nav>
  @if ($entries->isEmpty())
    @include('partials.empty', ['title' => 'Nothing to list yet', 'body' => 'Save papers to your library first, then come back here.'])
  @else
    <div class="form-actions bib-actions">
      <button type="button" class="btn" id="copy-bib">Copy all</button>
      <a class="btn btn-ghost" href="{{ route('library.bibliography', ['folder' => $folder?->id, 'style' => $style, 'download' => 'doc']) }}">Download for Word</a>
      <a class="btn btn-ghost" href="{{ route('library.bibliography', ['folder' => $folder?->id, 'style' => $style, 'download' => 'txt']) }}">Download as text</a>
      <span id="copy-status" class="muted small" role="status"></span>
    </div>
    <ol class="bibliography">
      @foreach ($entries as $e)<li>{!! $e['html'] !!}</li>@endforeach
    </ol>
    <textarea id="bib-text" hidden>{{ $entries->pluck('text')->join("\n\n") }}</textarea>
  @endif
</section>
@endsection
@push('scripts')
<script>
(function () {
  var b = document.getElementById('copy-bib');
  if (!b) return;
  b.addEventListener('click', function () {
    navigator.clipboard.writeText(document.getElementById('bib-text').value).then(function () {
      document.getElementById('copy-status').textContent = 'Copied. Paste it into your document.';
    });
  });
})();
</script>
@endpush
