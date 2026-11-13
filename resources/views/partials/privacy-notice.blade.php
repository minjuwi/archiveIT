{{-- The Privacy Notice text (Data Privacy Act of 2012, RA 10173): on the /privacy page and in the Privacy Notice window
     of every public page (layouts/public). $level is the heading level of its sections: 2 on the page, 3 in the window.
     Keep it true to what the site saves: if a new feature saves something about people, add it here. --}}
@php($h = 'h' . ($level ?? 2))
<p class="privacy-intro">How ArchiveIT handles your personal information, following the Data Privacy Act of 2012 (Republic Act No. 10173). ArchiveIT is run by the library of {{ config('archiveit.campus') }}.</p>

<{{ $h }}>What we collect</{{ $h }}>
<ul>
  <li><strong>Your account:</strong> your full name, email, program and password. The password is saved scrambled, so nobody can read it, not even admins.</li>
  <li><strong>Your agreement:</strong> the date and time you agreed to this notice when you signed up.</li>
  <li><strong>Your library:</strong> the papers you save, your folders and notes, your saved searches, and the papers you opened recently. Only you can see these.</li>
  <li><strong>The audit log:</strong> a record of who added, changed or deleted papers, programs and accounts, and when. It also notes when a password is changed, but never the password itself.</li>
  <li><strong>Paper counts:</strong> how many times each paper was viewed or downloaded. These are totals only, not who opened them.</li>
</ul>

<{{ $h }}>Why we need it</{{ $h }}>
<p>To sign you in, keep your library, let signed-in users open full PDFs, and keep a record of changes to the archive.</p>

<{{ $h }}>Who can see it</{{ $h }}>
<ul>
  <li>You can see your own account and library.</li>
  <li>Admins can see your name, email and program so they can manage accounts. They can't see your password or your library.</li>
  <li>The names of authors and advisers are shown with each published paper.</li>
  <li>We don't sell your information or give it to anyone else, except the services below that run the website.</li>
</ul>

<{{ $h }}>Where it's kept</{{ $h }}>
<ul>
  <li>The website runs on Render. The database and the PDFs are kept in Supabase. PDFs are private and open only through ArchiveIT.</li>
  @if (config('archiveit.ocr.driver') === 'ocrspace')
    <li>If you search with a photo, the photo is sent to OCR.space to read its words. ArchiveIT doesn't keep the photo.</li>
  @else
    <li>If you search with a photo, its words are read on ArchiveIT's own server, and the photo isn't kept.</li>
  @endif
  <li>ArchiveIT uses cookies only to keep you signed in and to protect its forms. There are no ads and no tracking.</li>
</ul>

<{{ $h }}>How long we keep it</{{ $h }}>
<p>As long as your account is open. You can ask the library to delete your account, and your saved papers, notes and searches are deleted with it. The audit log keeps its records, so the history of the archive stays complete.</p>

<{{ $h }}>Your rights</{{ $h }}>
<p>You can ask to see, correct or delete your information, or ask questions about this notice. Contact the library of {{ config('archiveit.campus') }}. You can also file a complaint with the National Privacy Commission (privacy.gov.ph).</p>

<p class="privacy-updated">Last updated November 13, 2026.</p>
