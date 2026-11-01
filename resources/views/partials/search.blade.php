<form class="search {{ ($inline ?? false) ? 'search-inline' : '' }}" action="{{ route('search') }}" method="GET" role="search">
  <label class="sr-only" for="q">Search the repository</label>
  <input id="q" type="search" name="q" value="{{ $term ?? '' }}" placeholder="Search by title, author, adviser, or keyword" autocomplete="off">
  <button type="submit" class="btn {{ ($inline ?? false) ? '' : 'btn-gold' }}">Search</button>
</form>
@unless ($inline ?? false)<p class="adv"><a href="{{ route('search.advanced') }}">Advanced search</a></p>@endunless
