@if (config('archiveit.pdf_requires_login') && ! auth()->check())
  <a class="{{ $class }}" href="{{ route('login') }}">Sign in to view PDF</a>
@else
  <button type="button" class="{{ $class }}" data-pdf="{{ route('papers.pdf', $paper) }}" data-title="{{ $paper->title }}">View PDF</button>
@endif
