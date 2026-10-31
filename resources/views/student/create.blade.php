@extends('layouts.app')
@section('title', 'Submit Thesis / Capstone Project')
@section('content')
<form class="card" style="max-width:820px" method="post" action="{{ route('submissions.store') }}" enctype="multipart/form-data">@csrf
  <label>Research Title</label><input type="text" name="title" value="{{ old('title') }}" required>
  <div class="row"><div><label>Program / Department</label><input type="text" name="department" value="{{ old('department', auth()->user()->department) }}" required></div>
    <div><label>School Year</label><input type="text" name="school_year" placeholder="2026-2027" value="{{ old('school_year') }}" required></div>
    <div><label>Type</label><select name="research_type"><option>Capstone</option><option>Thesis</option></select></div></div>
  <label>Author(s)</label><input type="text" name="authors" value="{{ old('authors', auth()->user()->name) }}" required>
  <label>Adviser</label><select name="adviser_id" required>@foreach($advisers as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
  <label>Abstract</label><textarea name="abstract" required>{{ old('abstract') }}</textarea>
  <div class="row"><div><label>Upload Manuscript (PDF, max 20 MB)</label><input type="file" name="manuscript" accept="application/pdf" required></div>
    <div><label>Keywords (comma-separated)</label><input type="text" name="keywords" value="{{ old('keywords') }}"></div></div>
  @if($errors->any())<div class="err">@foreach($errors->all() as $e){{ $e }}<br>@endforeach</div>@endif
  <p style="text-align:right;margin-bottom:0"><a class="btn line" href="{{ route('student.dashboard') }}">Cancel</a> <button class="btn">Submit</button></p>
</form>
@endsection
