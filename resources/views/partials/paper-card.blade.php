<article class="paper">
  {{-- In the two-column lists long titles and author lists are cut short; the tooltip shows them in full. --}}
  <h3><a href="{{ route('papers.show', $paper) }}" title="{{ $paper->title }}">{{ $paper->title }}</a></h3>
  @if ($paper->authors->isNotEmpty())<p title="{{ $paper->authorsAtoZ()->pluck('name')->join(', ') }}" class="paper-authors">{{ $paper->authorsAtoZ()->pluck('name')->join(', ') }}</p>@endif
  <p class="paper-meta">
    <span class="tag tag-type">{{ $paper->type_label }}</span>
    <span>{{ $paper->year }}</span>
    @if ($paper->program)<span title="{{ $paper->program->name }}">{{ $paper->program->name }}</span>@endif
  </p>
  <div class="card-actions">
    @if ($paper->abstract)
      <button type="button" class="chip-btn" data-abs="abs-{{ $paper->id }}" aria-haspopup="dialog">Abstract</button>
    @endif
    @if ($paper->pdf_path)@include('partials.pdf-button', ['paper' => $paper, 'class' => 'chip-btn primary'])@endif
    <a class="chip-btn" href="{{ route('papers.cited-by', $paper) }}">Cited by {{ $paper->cited_by_count ?? 0 }}</a>
    <a class="chip-btn" href="{{ route('papers.related', $paper) }}">Related articles</a>
    @auth
      @php($saved = in_array($paper->id, auth()->user()->savedIds()))
      <form method="POST" action="{{ route('library.toggle', $paper) }}" data-save>@csrf<button type="submit" @class(['chip-btn', 'saved' => $saved])>{{ $saved ? '★ Saved' : '☆ Save' }}</button></form>
    @else
      <a class="chip-btn" href="{{ route('login') }}">☆ Save</a>
    @endauth
  </div>
  @if ($paper->abstract)
    {{-- Not shown here: the Abstract button shows it in the reading window (#abstract-viewer in layouts/public). --}}
    <div id="abs-{{ $paper->id }}" class="abs-panel" hidden><h4>Abstract</h4><p>{{ $paper->abstract }}</p></div>
  @endif
</article>
