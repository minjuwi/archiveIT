{{-- Horizontal bar list: $rows = [label => number]. Values are printed beside each bar, so it doubles as the table view. --}}
@php($max = max(1, (int) collect($rows)->max()))
@if (collect($rows)->isEmpty())
  <p class="muted small">No data yet.</p>
@else
  <ul class="hbars">
    @foreach ($rows as $label => $n)
      <li><span class="hbar-label">{{ $label }}</span><span class="hbar-track"><span class="hbar" style="width: {{ max(1, round($n / $max * 100)) }}%"></span></span><span class="hbar-value">{{ number_format($n) }}</span></li>
    @endforeach
  </ul>
@endif
