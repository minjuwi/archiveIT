@extends('layouts.public')
@section('title', $paper ? 'Revise submission' : 'New submission')
@section('content')
<section class="wrap section">
  <div class="page-head"><h1>{{ $paper ? 'Revise submission' : 'New submission' }}</h1>
    <p class="muted">{{ $paper ? 'Make the changes your adviser asked for, then send it back.' : 'Your adviser reviews it first. Nothing is public until an admin publishes it.' }}</p></div>
  @if ($paper)@include('partials.review-history')@endif
  @if ($advisers->isEmpty())
    <p class="notice">No faculty advisers have accounts yet. Ask an admin to give your adviser a faculty account before you submit.</p>
  @endif
  <form class="form" method="POST" enctype="multipart/form-data" action="{{ $paper ? route('submissions.update', $paper) : route('submissions.store') }}" novalidate>
    @csrf
    @if ($paper) @method('PUT') @endif
    <div class="field-row">
      <div class="field"><label for="type">Type</label>
        <select id="type" name="type" required>
          @foreach (['thesis' => 'Thesis', 'capstone' => 'Capstone project'] as $v => $l)<option value="{{ $v }}" @selected(old('type', $paper->type ?? 'capstone') === $v)>{{ $l }}</option>@endforeach
        </select></div>
      <div class="field"><label for="year">Year</label><input id="year" type="number" name="year" min="1900" max="2100" value="{{ old('year', $paper->year ?? now()->year) }}" required>@error('year')<p class="error">{{ $message }}</p>@enderror</div>
    </div>
    <div class="field"><label for="title">Title</label><input id="title" name="title" value="{{ old('title', $paper->title ?? '') }}" required>@error('title')<p class="error">{{ $message }}</p>@enderror</div>
    <div class="field"><label for="authors">Authors <span class="muted">One per line, for example “Dela Cruz, Juan”</span></label>
      <textarea id="authors" name="authors" rows="4" required>{{ old('authors', $paper ? $paper->authors->pluck('name')->join("\n") : auth()->user()->name) }}</textarea>@error('authors')<p class="error">{{ $message }}</p>@enderror</div>
    <div class="field-row">
      <div class="field"><label for="adviser_id">Adviser</label>
        <select id="adviser_id" name="adviser_id" required>
          <option value="">Choose your adviser</option>
          @foreach ($advisers as $a)<option value="{{ $a->id }}" @selected((string) old('adviser_id', $paper->adviser_id ?? '') === (string) $a->id)>{{ $a->name }}{{ $a->department ? " – {$a->department}" : '' }}</option>@endforeach
        </select>@error('adviser_id')<p class="error">{{ $message }}</p>@enderror</div>
      <div class="field"><label for="program_id">Program</label>
        <select id="program_id" name="program_id">
          <option value="">No program</option>
          @foreach ($programs as $p)<option value="{{ $p->id }}" @selected((string) old('program_id', $paper->program_id ?? '') === (string) $p->id)>{{ $p->name }}</option>@endforeach
        </select></div>
    </div>
    <div class="field"><label for="abstract">Abstract</label><textarea id="abstract" name="abstract" rows="8" required>{{ old('abstract', $paper->abstract ?? '') }}</textarea>@error('abstract')<p class="error">{{ $message }}</p>@enderror</div>
    <div class="field"><label for="keywords">Keywords <span class="muted">Separated by commas</span></label><input id="keywords" name="keywords" value="{{ old('keywords', $paper?->keywords->pluck('name')->join(', ')) }}"></div>
    <div class="field"><label for="pdf">Manuscript PDF <span class="muted">Up to 20 MB{{ $paper ? '. Leave empty to keep the current file.' : '' }}</span></label>
      <input id="pdf" type="file" name="pdf" accept="application/pdf" {{ $paper ? '' : 'required' }}>@error('pdf')<p class="error">{{ $message }}</p>@enderror</div>
    @if ($paper)
      <div class="field"><label for="response">Note to your adviser <span class="muted">Optional. What did you change?</span></label><textarea id="response" name="response" rows="4">{{ old('response') }}</textarea></div>
    @endif
    <div class="form-actions"><button class="btn" type="submit">{{ $paper ? 'Send revision' : 'Submit for review' }}</button><a class="btn btn-ghost" href="{{ route('submissions.index') }}">Cancel</a></div>
  </form>
</section>
@endsection
