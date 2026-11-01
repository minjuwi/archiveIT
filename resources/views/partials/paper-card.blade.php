<article class="paper">
  <h3><a href="{{ route('papers.show', $paper) }}">{{ $paper->title }}</a></h3>
  @if ($paper->authors->isNotEmpty())<p class="paper-authors">{{ $paper->authors->pluck('name')->join(', ') }}</p>@endif
  <p class="paper-meta">
    <span class="tag tag-type">{{ $paper->type_label }}</span>
    <span>{{ $paper->year }}</span>
    @if ($paper->program)<span>{{ $paper->program->name }}</span>@endif
  </p>
  @if ($paper->abstract)
    <details class="abs"><summary>Abstract</summary><p>{{ $paper->abstract }}</p></details>
  @endif
  <p class="paper-links">
    @if ($paper->pdf_path)@include('partials.pdf-button', ['paper' => $paper, 'class' => 'linkbtn'])@endif
    <a href="{{ route('papers.cited-by', $paper) }}">Cited by {{ $paper->cited_by_count ?? 0 }}</a>
    <a href="{{ route('papers.related', $paper) }}">Related articles</a>
    @auth
      <form class="inline-form" method="POST" action="{{ route('library.toggle', $paper) }}">@csrf<button type="submit" class="linkbtn">{{ in_array($paper->id, auth()->user()->savedIds()) ? 'Saved ✓' : 'Save' }}</button></form>
    @else
      <a href="{{ route('login') }}">Save</a>
    @endauth
  </p>
</article>
