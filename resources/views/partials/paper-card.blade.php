<article class="paper">
  <h3><a href="{{ route('papers.show', $paper) }}">{{ $paper->title }}</a></h3>
  @if ($paper->authors->isNotEmpty())<p class="paper-authors">{{ $paper->authors->pluck('name')->join(', ') }}</p>@endif
  <p class="paper-meta">
    <span class="tag tag-type">{{ $paper->type_label }}</span>
    <span>{{ $paper->year }}</span>
    @if ($paper->program)<span>{{ $paper->program->name }}</span>@endif
  </p>
  @if ($paper->abstract)<p class="paper-snippet">{{ mb_strlen($paper->abstract) > 220 ? rtrim(mb_substr($paper->abstract, 0, 217)) . '…' : $paper->abstract }}</p>@endif
</article>
