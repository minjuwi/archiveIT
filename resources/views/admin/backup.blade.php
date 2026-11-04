@extends('layouts.admin')
@section('title', 'Backup')
@section('content')
<p>Download a copy of everything in the database: papers, authors, keywords, programs, accounts, libraries, saved searches, statistics, settings and the audit log. Keep it somewhere safe, such as Google Drive. Supabase is otherwise the only copy.</p>
<ul class="muted small">
  <li>It is a ZIP file with one JSON file per table.</li>
  <li>Passwords and sign-in tokens are <strong>not</strong> included.</li>
  <li>The PDF files themselves stay in storage; the backup lists where each one is.</li>
</ul>
<div class="table-wrap"><table>
  <thead><tr><th>Table</th><th>Rows</th></tr></thead>
  <tbody>@foreach ($tables as $t => $n)<tr><td><code>{{ $t }}</code></td><td>{{ number_format($n) }}</td></tr>@endforeach</tbody>
</table></div>
<form method="POST" action="{{ route('admin.backup.download') }}" class="form-actions">@csrf<button class="btn" type="submit">Download backup (ZIP)</button></form>
@endsection
