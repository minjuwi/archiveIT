@if (config('archiveit.pdf_requires_login') && ! auth()->check())
  <a class="{{ $class }} locked" href="{{ route('login', ['next' => url()->full()]) }}" title="Create an account or sign in to view the full PDF">
    <svg class="ico" viewBox="0 0 16 16" aria-hidden="true"><path fill="currentColor" d="M8 1a3 3 0 0 0-3 3v2H4a1 1 0 0 0-1 1v7a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1h-1V4a3 3 0 0 0-3-3Zm-1.5 3a1.5 1.5 0 1 1 3 0v2h-3V4Z"/></svg>
    Sign in to view PDF
  </a>
@else
  <button type="button" class="{{ $class }}" data-pdf="{{ route('papers.pdf', $paper) }}" data-title="{{ $paper->title }}">View PDF</button>
@endif
