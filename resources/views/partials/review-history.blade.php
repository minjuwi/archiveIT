@if ($paper->reviews->isNotEmpty())
  <h2>Review history</h2>
  <ol class="timeline">
    @foreach ($paper->reviews as $rv)
      <li>
        <p><strong>{{ $rv->label }}</strong> <span class="muted small">by {{ $rv->reviewer?->name ?? 'a removed user' }} · {{ $rv->created_at->format('M j, Y g:i A') }}</span></p>
        @if ($rv->comments)<p class="timeline-note">{{ $rv->comments }}</p>@endif
      </li>
    @endforeach
  </ol>
@endif
