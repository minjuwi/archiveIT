{{-- The university/campus logo beside "ArchiveIT": public/images/campus-logo.(svg|png|webp|jpg), or the file named in archiveit.campus_logo. --}}
@php($campusLogo = config('archiveit.campus_logo') ?? collect(['svg', 'png', 'webp', 'jpg'])->map(fn ($ext) => "images/campus-logo.{$ext}")->first(fn ($p) => is_file(public_path($p))))
@if ($campusLogo && is_file(public_path($campusLogo)))
  <img class="campus-logo" src="{{ asset($campusLogo) }}?v={{ filemtime(public_path($campusLogo)) }}" alt="{{ config('archiveit.campus') }}" height="46">
  <span class="brand-divider" aria-hidden="true"></span>
@endif
