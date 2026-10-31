<ul class="author-grid">
  @foreach ($authors as $a)
    <li><a href="{{ route('author', $a->slug) }}">{{ $a->name }}</a><span class="muted">{{ $a->papers_count }} {{ Str::plural('paper', $a->papers_count) }}</span></li>
  @endforeach
</ul>
