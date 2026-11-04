@extends('layouts.public')
@section('title', 'My library')
@section('content')
<section class="wrap section library">
  <div class="page-head"><h1>My library</h1><p class="muted">Papers you saved, newest first. Sort them into folders and add private notes.</p></div>
  @if (($newTotal = $searches->sum('new_count')) > 0)
    <p class="notice" role="status"><strong>{{ $newTotal }} new {{ Str::plural('paper', $newTotal) }}</strong> {{ $newTotal === 1 ? 'matches' : 'match' }} your saved searches. Open a search below to see {{ $newTotal === 1 ? 'it' : 'them' }}.</p>
  @endif
  <div class="library-grid">
    <aside class="library-side">
      <h2>Folders</h2>
      <nav class="folder-list" aria-label="Folders">
        <a @class(['on' => ! $folder]) href="{{ route('library.index') }}">All saved papers</a>
        @foreach ($folders as $f)
          <a @class(['on' => $folder?->id === $f->id]) href="{{ route('library.index', ['folder' => $f->id]) }}">{{ $f->name }}</a>
        @endforeach
      </nav>
      <form class="mini-form" method="POST" action="{{ route('library.folders.store') }}">@csrf
        <label class="sr-only" for="folder-name">New folder name</label>
        <input id="folder-name" name="name" maxlength="80" placeholder="New folder" required>
        <button class="btn btn-ghost btn-small" type="submit">Add</button>
      </form>
      @error('name')<p class="error">{{ $message }}</p>@enderror
      @if ($folder)
        <form method="POST" action="{{ route('library.folders.destroy', $folder) }}" onsubmit="return confirm('Delete this folder? Its papers stay in your library.')">@csrf @method('DELETE')<button class="linkbtn small" type="submit">Delete “{{ $folder->name }}”</button></form>
      @endif

      @if ($papers->isNotEmpty())
        <h2>Reference list</h2>
        <p><a class="btn btn-small" href="{{ route('library.bibliography', ['folder' => $folder?->id]) }}">Make a bibliography</a></p>
        <p class="muted small">APA, MLA or IEEE, ready to paste into your RRL or download for Word.</p>
        <h2>Export</h2>
        <p class="small"><a href="{{ route('cite.library', ['bib', 'folder' => $folder?->id]) }}">BibTeX</a> · <a href="{{ route('cite.library', ['ris', 'folder' => $folder?->id]) }}">RIS</a></p>
      @endif

      <h2>Saved searches</h2>
      @forelse ($searches as $s)
        <div class="saved-search">
          <a href="{{ route('saved-searches.open', $s) }}">{{ $s->name }}</a>
          @if ($s->new_count)<span class="new-badge" title="Published since you last opened this search">{{ $s->new_count }} new</span>@endif
          <div class="small">
            <form class="inline-form" method="POST" action="{{ route('saved-searches.toggle', $s) }}">@csrf @method('PATCH')<button class="linkbtn" type="submit">{{ $s->alerts ? 'Alerts on' : 'Alerts off' }}</button></form>
            ·
            <form class="inline-form" method="POST" action="{{ route('saved-searches.destroy', $s) }}">@csrf @method('DELETE')<button class="linkbtn" type="submit">Remove</button></form>
          </div>
        </div>
      @empty
        <p class="muted small">Search for something, then use “Save search”. New papers that match it show up here.</p>
      @endforelse

      <h2>Recently viewed</h2>
      @forelse ($recent as $r)
        <p class="recent-item"><a href="{{ route('papers.show', $r) }}">{{ Str::limit($r->title, 70) }}</a> <span class="muted small">{{ \Illuminate\Support\Carbon::parse($r->pivot->viewed_at)->diffForHumans() }}</span></p>
      @empty
        <p class="muted small">Papers you open appear here, so you can find them again.</p>
      @endforelse
      @if ($recent->isNotEmpty())
        <form method="POST" action="{{ route('library.recent.clear') }}">@csrf @method('DELETE')<button class="linkbtn small" type="submit">Clear this list</button></form>
      @endif
    </aside>

    <div>
      @if ($folder)<h2>{{ $folder->name }}</h2>@endif
      @forelse ($papers as $paper)
        @include('partials.paper-card')
        <details class="lib-note" @if ($paper->pivot->note) open @endif>
          <summary>{{ $paper->pivot->note ? 'Your note' : 'Add a note or move to a folder' }}</summary>
          <form method="POST" action="{{ route('library.update', $paper) }}">@csrf @method('PATCH')
            <label class="sr-only" for="note-{{ $paper->id }}">Note</label>
            <textarea id="note-{{ $paper->id }}" name="note" rows="3" maxlength="2000" placeholder="Only you can see this">{{ $paper->pivot->note }}</textarea>
            <div class="lib-note-row">
              <label for="folder-{{ $paper->id }}" class="small">Folder</label>
              <select id="folder-{{ $paper->id }}" name="folder_id">
                <option value="">No folder</option>
                @foreach ($folders as $f)<option value="{{ $f->id }}" @selected($paper->pivot->folder_id === $f->id)>{{ $f->name }}</option>@endforeach
              </select>
              <button class="btn btn-small" type="submit">Save</button>
            </div>
          </form>
        </details>
      @empty
        @include('partials.empty', $folder
          ? ['title' => 'This folder is empty', 'body' => 'Open “Add a note or move to a folder” under any saved paper to put it here.']
          : ['title' => 'Nothing saved yet', 'body' => 'Use Save on any paper to keep it here.'])
      @endforelse
    </div>
  </div>
</section>
@endsection
