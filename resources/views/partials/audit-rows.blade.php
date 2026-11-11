@if ($logs->isNotEmpty())
  <div class="table-wrap"><table>
    <thead><tr><th>When</th><th>Who</th><th>What</th><th>Details</th></tr></thead>
    <tbody>
    @foreach ($logs as $log)
      <tr>
        <td class="small">{{ $log->created_at?->format('M j, Y g:i A') }}</td>
        <td>{{ $log->user?->name ?? $log->user_name ?? 'System' }}</td>
        <td><code>{{ $log->action }}</code></td>
        <td>@if ($log->subject_type === 'Paper' && $log->action !== 'paper.deleted')<a href="{{ route('papers.show', $log->subject_id) }}">{{ $log->summary }}</a>@else{{ $log->summary }}@endif</td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
@else
  <p class="muted small">Nothing recorded yet.</p>
@endif
