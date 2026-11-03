@extends('layouts.admin')
@section('title', 'Bulk import')
@section('content')
@if ($report = session('report'))
  <p class="flash" role="status">Imported {{ $report['created'] }} {{ Str::plural('paper', $report['created']) }}.@if ($report['skipped']) Skipped {{ count($report['skipped']) }}:@endif</p>
  @if ($report['skipped'])<ul class="error-list">@foreach ($report['skipped'] as $s)<li>{{ $s }}</li>@endforeach</ul>@endif
@endif
<p>Add many old papers at once from a spreadsheet. Save it as CSV with one paper per row. <a href="{{ route('admin.import.template') }}">Download the template</a>.</p>
<div class="table-wrap"><table>
  <thead><tr><th>Column</th><th>What to put in it</th></tr></thead>
  <tbody>
    <tr><td><code>title</code>*</td><td>The paper's title.</td></tr>
    <tr><td><code>type</code>*</td><td><code>thesis</code> or <code>capstone</code>.</td></tr>
    <tr><td><code>year</code>*</td><td>Four-digit year, for example 2023.</td></tr>
    <tr><td><code>authors</code>*</td><td>Separated by semicolons: <code>Dela Cruz, Juan; Santos, Maria</code>.</td></tr>
    <tr><td><code>adviser</code></td><td>Adviser's name as it should be printed.</td></tr>
    <tr><td><code>program</code></td><td>Program name. New names are added to the program list.</td></tr>
    <tr><td><code>keywords</code></td><td>Separated by commas.</td></tr>
    <tr><td><code>abstract</code></td><td>Leave empty to take it from the PDF when one is attached.</td></tr>
    <tr><td><code>pdf</code></td><td>File name of the PDF, for example <code>attendance.pdf</code>. Upload the files below.</td></tr>
  </tbody>
</table></div>
<p class="muted small">* Required. Rows with a title and year that already exist are skipped, so you can safely run the same file again.</p>
<form class="form" method="POST" action="{{ route('admin.import.run') }}" enctype="multipart/form-data" novalidate>
  @csrf
  <div class="field"><label for="csv">CSV file</label><input id="csv" type="file" name="csv" accept=".csv,text/csv" required>@error('csv')<p class="error">{{ $message }}</p>@enderror</div>
  <div class="field"><label for="pdfs">PDF files <span class="muted">Optional. Select several at once (up to 200, 20 MB each).</span></label><input id="pdfs" type="file" name="pdfs[]" accept="application/pdf" multiple>@error('pdfs')<p class="error">{{ $message }}</p>@enderror @error('pdfs.*')<p class="error">{{ $message }}</p>@enderror</div>
  <label class="check"><input type="checkbox" name="published" value="1"> Publish the imported papers right away (otherwise they are saved as drafts)</label>
  <div class="form-actions"><button class="btn" type="submit">Import</button></div>
</form>
@endsection
