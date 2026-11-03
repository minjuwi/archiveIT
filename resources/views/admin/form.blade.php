@extends('layouts.admin')
@section('title', $paper ? 'Edit paper' : 'Add paper')
@section('content')
<form class="form" method="POST" enctype="multipart/form-data" action="{{ $paper ? route('admin.papers.update', $paper) : route('admin.papers.store') }}" novalidate>
  @csrf
  @if ($paper) @method('PUT') @endif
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
  <div class="field"><label for="abstract">Abstract</label><textarea id="abstract" name="abstract" rows="8">{{ old('abstract', $paper->abstract ?? '') }}</textarea></div>
  <div class="field"><label for="keywords">Keywords <span class="muted">Separated by commas</span></label><input id="keywords" name="keywords" value="{{ old('keywords', $paper?->keywords->pluck('name')->join(', ')) }}"></div>
  <div class="field"><label for="cites">Papers cited by this paper <span class="muted">Optional. Hold Ctrl or Cmd to pick several. Citations are also found automatically from the PDF text.</span></label>
    <select id="cites" name="cites[]" multiple size="5">
      @foreach ($allPapers as $p)@continue($paper && $p->id === $paper->id)<option value="{{ $p->id }}" @selected(in_array($p->id, old('cites', $paper?->cites->pluck('id')->all() ?? [])))>{{ $p->title }} ({{ $p->year }})</option>@endforeach
    </select></div>
  <div class="field"><label for="pdf">PDF file <span class="muted">Up to 20 MB</span></label><input id="pdf" type="file" name="pdf" accept="application/pdf">
    <p class="small"><button type="button" class="btn btn-ghost btn-small" id="fill-abstract">Fill abstract from PDF</button> <span id="abstract-status" class="muted small"></span></p>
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
  var btn = document.getElementById('fill-abstract'), status = document.getElementById('abstract-status');
  if (!btn) return;
  btn.addEventListener('click', function () {
    var file = document.getElementById('pdf').files[0];
    if (!file) { status.textContent = 'Choose a PDF file first.'; return; }
    var form = btn.closest('form'), data = new FormData();
    data.append('pdf', file);
    data.append('_token', form.querySelector('input[name=_token]').value);
    status.textContent = 'Reading the PDF…';
    fetch('{{ route('admin.papers.abstract') }}', { method: 'POST', body: data, headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var box = document.getElementById('abstract');
        if (!j.ok) { status.textContent = j.message || 'Could not read the PDF.'; return; }
        if (box.value.trim() && !confirm('Replace the abstract you already typed?')) { status.textContent = ''; return; }
        box.value = j.abstract;
        status.textContent = 'Abstract filled in. Please check it before saving.';
      })
      .catch(function () { status.textContent = 'Could not read the PDF. Please type the abstract in.'; });
  });
})();
</script>
@endsection
