@extends('layouts.admin')
@section('title', $paper ? 'Edit paper' : 'Add paper')
@section('content')
<form class="form" method="POST" enctype="multipart/form-data" action="{{ $paper ? route('admin.papers.update', $paper) : route('admin.papers.store') }}" novalidate>
  @csrf
  @if ($paper) @method('PUT') @endif
  @if ($dupe = session('duplicate'))
    <div class="notice duplicate-warning" role="alert">
      <p><strong>This looks like a duplicate.</strong> <a href="{{ route('papers.show', $dupe['id']) }}" target="_blank" rel="noopener">“{{ $dupe['title'] }}” ({{ $dupe['year'] }})</a> is already in the repository ({{ strtolower($dupe['status']) }}). Nothing was saved.</p>
      <label class="check"><input type="checkbox" name="confirm_duplicate" value="1"> This is a different paper, save it anyway</label>
      <p class="muted small">If you attached a PDF, choose it again before saving.</p>
    </div>
  @endif
  <div class="field"><label for="type">Type</label>
    <select id="type" name="type" required>
      @foreach (['thesis' => 'Thesis', 'capstone' => 'Capstone project'] as $v => $l)<option value="{{ $v }}" @selected(old('type', $paper->type ?? 'thesis') === $v)>{{ $l }}</option>@endforeach
    </select>
  </div>
  <div class="field"><label for="title">Title</label><input id="title" name="title" value="{{ old('title', $paper->title ?? '') }}" required>@error('title')<p class="error">{{ $message }}</p>@enderror</div>
  <div class="field"><label for="authors">Authors <span class="muted">One per line, for example “Dela Cruz, Juan”</span></label>
    <textarea id="authors" name="authors" rows="4" required>{{ old('authors', $paper?->authors->pluck('name')->join("\n")) }}</textarea>@error('authors')<p class="error">{{ $message }}</p>@enderror</div>
  <div class="field-row">
    <div class="field"><label for="adviser">Adviser</label><input id="adviser" name="adviser" value="{{ old('adviser', $paper->adviser ?? '') }}"></div>
    <div class="field"><label for="year">Year</label><input id="year" type="number" name="year" min="1900" max="2100" value="{{ old('year', $paper->year ?? now()->year) }}" required>@error('year')<p class="error">{{ $message }}</p>@enderror</div>
  </div>
  <div class="field"><label for="program_id">Program</label>
    <select id="program_id" name="program_id">
      <option value="">No program</option>
      @foreach ($programs as $p)<option value="{{ $p->id }}" @selected((string) old('program_id', $paper->program_id ?? '') === (string) $p->id)>{{ $p->name }}</option>@endforeach
    </select>
  </div>
  <div class="field"><label for="abstract">Abstract <span class="muted">No typing needed: paste a screenshot, drop a photo, or choose the PDF below and it fills in by itself</span></label>
    <div class="abstract-drop" id="abstract-drop">
      <textarea id="abstract" name="abstract" rows="8" placeholder="Paste a screenshot of the abstract here (Ctrl+V), or drag a photo of the page onto this box. OCR types the text for you.">{{ old('abstract', $paper->abstract ?? '') }}</textarea>
      <div class="abstract-drop-hint" aria-hidden="true">Drop the photo or PDF to read its abstract</div>
    </div>
    <p class="small abstract-tools">
      <button type="button" class="btn btn-small" id="fill-abstract-image" title="Take or choose a photo, scan or screenshot of the abstract page; its text is read with OCR">Scan abstract from a photo</button>
      <button type="button" class="btn btn-ghost btn-small" id="fill-abstract">Fill from the PDF</button>
      <input type="file" id="abstract-image" accept="image/*" hidden>
      <span id="abstract-status" class="muted small" role="status"></span>
    </p>
  </div>
  {{-- Papers cited by this paper: a tick box per paper (title, year, authors). The script below adds the search box, the
       count and the chosen papers as chips with × to remove; without it the tick boxes still work on their own. --}}
  @php
    $citable = $allPapers->reject(fn ($p) => $paper && $p->id === $paper->id);
    $citedIds = array_map('intval', (array) old('cites', $paper?->cites->pluck('id')->all() ?? []));
  @endphp
  <fieldset class="field cite-picker" data-cite-picker>
    <legend>Papers cited by this paper <span class="muted">Optional. Search, then tick each paper this one cites. ArchiveIT also finds citations in the PDF text.</span></legend>
    @if ($citable->isEmpty())
      <p class="muted small">No other papers in ArchiveIT yet.</p>
    @else
      <div class="cite-chosen" data-chosen hidden></div>
      <input class="cite-search" type="search" placeholder="Search by title, author or year" aria-label="Search the papers to cite" autocomplete="off" data-search hidden>
      <p class="cite-count muted small" data-count aria-live="polite" hidden></p>
      <div class="cite-list">
        @foreach ($citable as $p)
          <label class="cite-option" data-text="{{ $p->title }} {{ $p->year }} {{ $p->authors->pluck('name')->join(' ') }}" data-chip="{{ trim(Str::before($p->title, ':')) }} ({{ $p->year }})">
            <input type="checkbox" name="cites[]" value="{{ $p->id }}" @checked(in_array($p->id, $citedIds, true))>
            <span><span class="cite-title">{{ $p->title }}</span><span class="cite-meta">{{ $p->year }}@if ($p->authors->isNotEmpty()) · {{ $p->authorsAtoZ()->pluck('name')->join(' · ') }}@endif</span></span>
          </label>
        @endforeach
        <p class="cite-none muted small" data-none hidden>No paper matches “<span data-term></span>”.</p>
      </div>
    @endif
  </fieldset>
  <div class="field"><label for="pdf">PDF file <span class="muted">Up to 20 MB. If the Abstract box is empty, it fills in from the PDF automatically (scanned PDFs are read with OCR).</span></label><input id="pdf" type="file" name="pdf" accept="application/pdf">
    @if ($paper?->pdf_path)<p class="muted small">A PDF is on file. Choose a new one to replace it.</p>@endif
    @error('pdf')<p class="error">{{ $message }}</p>@enderror</div>
  @if ($paper && $paper->similarity !== null)
    <div class="field">
      <label>Overlap check <span class="muted">Share of this PDF's 5-word phrases also found in another paper. A reason to look closer, not proof of copying.</span></label>
      @if (empty($paper->similarity))
        <p class="small">No other paper shares more than 5% of its phrases.</p>
      @else
        <ul class="overlap">
          @foreach ($paper->similarity as $hit)
            <li><span @class(['overlap-score', 'high' => $hit['score'] >= 0.25])>{{ round($hit['score'] * 100) }}%</span> <a href="{{ route('papers.show', $hit['id']) }}" target="_blank" rel="noopener">{{ $hit['title'] }}</a></li>
          @endforeach
        </ul>
      @endif
    </div>
  @endif
  <div class="field-row">
    <div class="field"><label for="access">Who can open the PDF</label>
      <select id="access" name="access">
        <option value="">Site default ({{ config('archiveit.pdf_requires_login') ? 'signed-in users' : 'anyone' }})</option>
        @foreach (\App\Models\Paper::ACCESS as $v => $l)<option value="{{ $v }}" @selected(old('access', $paper->access ?? '') === $v)>{{ $l }}</option>@endforeach
      </select></div>
    <div class="field"><label for="embargo_until">Embargo until <span class="muted">Optional. The abstract stays public; the PDF opens on this date.</span></label>
      <input id="embargo_until" type="date" name="embargo_until" value="{{ old('embargo_until', $paper?->embargo_until?->toDateString()) }}">@error('embargo_until')<p class="error">{{ $message }}</p>@enderror</div>
  </div>
  <label class="check"><input type="checkbox" name="published" value="1" @checked(old('published', $paper->published ?? false))> Publish this paper so it appears on the public site</label>
  <div class="form-actions"><button class="btn" type="submit">Save paper</button><a class="btn btn-ghost" href="{{ route('admin.papers.index') }}">Cancel</a></div>
</form>
<script>
(function () {
  var pdfBtn = document.getElementById('fill-abstract'), imgBtn = document.getElementById('fill-abstract-image');
  var imgInput = document.getElementById('abstract-image'), pdfInput = document.getElementById('pdf');
  var box = document.getElementById('abstract'), drop = document.getElementById('abstract-drop');
  var status = document.getElementById('abstract-status');
  if (!pdfBtn) return;
  var token = pdfBtn.closest('form').querySelector('input[name=_token]').value;
  var MAX_OCR_BYTES = 1024 * 1024; // the free OCR service refuses bigger files
  var busy = false;

  // Phone photos are often several MB: shrink them in the browser (JPEG, at most 2000 px) so the OCR service accepts them.
  function shrink(file) {
    if (file.size <= MAX_OCR_BYTES || !window.createImageBitmap) return Promise.resolve(file);
    return createImageBitmap(file).then(function (img) {
      function attempt(maxSide, quality) {
        var scale = Math.min(1, maxSide / Math.max(img.width, img.height));
        var c = document.createElement('canvas');
        c.width = Math.round(img.width * scale); c.height = Math.round(img.height * scale);
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
        return new Promise(function (ok) { c.toBlob(ok, 'image/jpeg', quality); }).then(function (blob) {
          if (blob.size > MAX_OCR_BYTES && maxSide > 1000) return attempt(maxSide - 400, quality - 0.1);
          return new File([blob], 'abstract.jpg', { type: 'image/jpeg' });
        });
      }
      return attempt(2000, 0.85);
    }).catch(function () { return file; }); // let the server explain if the browser cannot shrink it
  }

  // Sends the file, then puts the abstract it found into the Abstract box. OCR results get an extra "check the spelling" note.
  function fill(url, field, file, waiting, quiet) {
    if (busy) return;
    busy = true;
    status.textContent = waiting;
    pdfBtn.disabled = imgBtn.disabled = true;
    drop.classList.add('is-reading');
    (field === 'image' ? shrink(file) : Promise.resolve(file)).then(function (upload) {
      var data = new FormData();
      data.append(field, upload, upload.name || (field === 'image' ? 'abstract.png' : 'paper.pdf'));
      data.append('_token', token);
      return fetch(url, { method: 'POST', body: data, headers: { 'Accept': 'application/json' } });
    })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.ok) { status.textContent = j.message || (j.errors && j.errors[field] && j.errors[field][0]) || 'The file could not be read.'; return; }
        if (box.value.trim() && !quiet && !confirm('Replace the abstract that is already in the box?')) { status.textContent = ''; return; }
        box.value = j.abstract;
        status.textContent = j.ocr
          ? 'Abstract filled in with OCR. Check it carefully, as OCR can misread letters.'
          : 'Abstract filled in from the PDF. Please check it before saving.';
      })
      .catch(function () { status.textContent = 'The file could not be read. Please type the abstract in.'; })
      .then(function () { busy = false; pdfBtn.disabled = imgBtn.disabled = false; imgInput.value = ''; drop.classList.remove('is-reading'); });
  }

  function fromImage(file) { fill('{{ route('admin.papers.abstract-image') }}', 'image', file, 'Reading the image with OCR… this can take a little while.'); }
  function fromPdf(file, quiet) { fill('{{ route('admin.papers.abstract') }}', 'pdf', file, 'Reading the abstract from the PDF… (scanned PDFs are read with OCR, which can take up to a minute)', quiet); }

  pdfBtn.addEventListener('click', function () {
    if (!pdfInput.files[0]) { status.textContent = 'Choose the PDF file below first.'; pdfInput.focus(); return; }
    fromPdf(pdfInput.files[0]);
  });
  imgBtn.addEventListener('click', function () { imgInput.click(); });
  imgInput.addEventListener('change', function () { if (imgInput.files[0]) fromImage(imgInput.files[0]); });

  // Choosing the paper's PDF fills an empty Abstract box by itself.
  pdfInput.addEventListener('change', function () {
    if (!pdfInput.files[0]) return;
    if (box.value.trim()) { status.textContent = 'PDF chosen. Use “Fill from the PDF” if you want to replace the abstract with the one in the PDF.'; return; }
    fromPdf(pdfInput.files[0], true);
  });

  // Paste a screenshot straight into the box (Win+Shift+S, then Ctrl+V). Pasted text works as usual.
  box.addEventListener('paste', function (e) {
    var items = (e.clipboardData && e.clipboardData.files) || [];
    for (var i = 0; i < items.length; i++) {
      if (items[i].type.indexOf('image/') === 0) { e.preventDefault(); fromImage(items[i]); return; }
    }
  });

  // Drag a photo or the PDF onto the box.
  ['dragenter', 'dragover'].forEach(function (t) {
    drop.addEventListener(t, function (e) {
      if (e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') > -1) { e.preventDefault(); drop.classList.add('is-over'); }
    });
  });
  ['dragleave', 'drop'].forEach(function (t) { drop.addEventListener(t, function () { drop.classList.remove('is-over'); }); });
  drop.addEventListener('drop', function (e) {
    var file = e.dataTransfer && e.dataTransfer.files[0];
    if (!file) return;
    e.preventDefault();
    if (file.type.indexOf('image/') === 0) { fromImage(file); return; }
    if (file.type === 'application/pdf' || /\.pdf$/i.test(file.name)) {
      if (!pdfInput.files[0] && window.DataTransfer) { var dt = new DataTransfer(); dt.items.add(file); pdfInput.files = dt.files; } // also attach it as the paper's PDF
      fromPdf(file);
      return;
    }
    status.textContent = 'Drop a photo, screenshot or PDF of the abstract.';
  });
})();
</script>
<script>
// Papers cited by this paper: search as you type (title, author or year, words in any order), tick to add, and the
// chosen papers shown above the search box as chips with × to remove.
(function () {
  var box = document.querySelector('[data-cite-picker]');
  var search = box && box.querySelector('[data-search]');
  if (!search) return;
  var chosen = box.querySelector('[data-chosen]'), count = box.querySelector('[data-count]'), none = box.querySelector('[data-none]');
  var rows = [].slice.call(box.querySelectorAll('.cite-option'));
  var norm = function (s) { return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }; // "Muñoz" finds "munoz"
  rows.forEach(function (r) { r.searchText = norm(r.getAttribute('data-text')); });
  search.hidden = chosen.hidden = count.hidden = false;

  function refresh() {
    var words = norm(search.value).split(/[^a-z0-9]+/).filter(Boolean), shown = 0, picked = [];
    rows.forEach(function (r) {
      var match = words.every(function (w) { return r.searchText.indexOf(w) !== -1; });
      r.hidden = !match; // a ticked paper hidden by the search is still saved
      if (match) shown++;
      if (r.querySelector('input').checked) picked.push(r);
    });
    none.hidden = shown > 0;
    none.querySelector('[data-term]').textContent = search.value.trim();
    count.textContent = (words.length ? shown + ' of ' + rows.length + ' papers match' : rows.length + ' papers') + ' · ' + picked.length + ' chosen';

    chosen.textContent = '';
    if (!picked.length) {
      var empty = document.createElement('span');
      empty.className = 'muted small';
      empty.textContent = 'No papers chosen yet';
      chosen.appendChild(empty);
    }
    picked.forEach(function (r) {
      var input = r.querySelector('input'), title = r.querySelector('.cite-title').textContent;
      var chip = document.createElement('span'), x = document.createElement('button');
      chip.className = 'cite-chip';
      chip.title = title;
      chip.textContent = r.getAttribute('data-chip');
      x.type = 'button';
      x.textContent = '×';
      x.setAttribute('aria-label', 'Remove ' + title);
      x.addEventListener('click', function () { input.checked = false; refresh(); search.focus(); });
      chip.appendChild(x);
      chosen.appendChild(chip);
    });
  }

  search.addEventListener('input', refresh);
  search.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') e.preventDefault(); // Enter in the search box never saves the form
    if (e.key === 'Escape' && search.value) { e.preventDefault(); search.value = ''; refresh(); }
  });
  box.addEventListener('change', function (e) { if (e.target.name === 'cites[]') refresh(); });
  refresh();
})();
</script>
@endsection
