<form class="search {{ ($inline ?? false) ? 'search-inline' : '' }}" action="{{ route('search') }}" method="GET" role="search">
  <label class="sr-only" for="q">Search the repository</label>
  <input id="q" type="search" name="q" value="{{ $term ?? '' }}" placeholder="Search by title, author, adviser, or keyword" autocomplete="off">
  @php($cameraIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M9 3 7.2 5H4a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-3.2L15 3H9Zm3 5a5 5 0 1 1 0 10 5 5 0 0 1 0-10Zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z"/></svg>')
  @auth
    <button type="button" class="img-btn" data-ocr data-url="{{ route('search.image') }}" title="Search by image: take or upload a photo of text" aria-label="Search by image">{!! $cameraIcon !!}</button>
    <input type="file" accept="image/*" hidden data-ocr-file>
  @else
    <a class="img-btn" href="{{ route('login', ['next' => url()->full()]) }}" title="Sign in to search by image" aria-label="Sign in to search by image">{!! $cameraIcon !!}</a>
  @endauth
  <button type="submit" class="btn {{ ($inline ?? false) ? '' : 'btn-gold' }}">Search</button>
</form>
<p class="ocr-status" role="status" hidden></p>
@unless ($inline ?? false)<p class="adv"><a href="{{ route('search.advanced') }}">Advanced search</a> · <a href="{{ route('title-check') }}">Check a title</a></p>@endunless
