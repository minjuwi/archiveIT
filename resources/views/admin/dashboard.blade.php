@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
<div class="stat-grid">
  <a class="stat" href="{{ route('admin.papers.index') }}"><b>{{ number_format($totals['published']) }}</b><span>Published papers</span></a>
  @if (config('archiveit.submissions'))
    <a class="stat" href="{{ route('reviews.index', ['filter' => 'pending']) }}"><b>{{ number_format($totals['pending']) }}</b><span>Waiting for review</span></a>
    <a class="stat" href="{{ route('reviews.index', ['filter' => 'approved']) }}"><b>{{ number_format($totals['approved']) }}</b><span>Approved, ready to publish</span></a>
  @else
    <a class="stat" href="{{ route('admin.papers.index') }}"><b>{{ number_format($totals['drafts']) }}</b><span>Drafts (not public yet)</span></a>
  @endif
  <div class="stat"><b>{{ number_format($totals['views']) }}</b><span>Page views, all time</span></div>
  <div class="stat"><b>{{ number_format($totals['downloads']) }}</b><span>PDF opens, all time</span></div>
  <a @class(['stat', 'stat-attention' => $attentionCount > 0]) href="{{ route('admin.papers.index', ['attention' => 1]) }}"><b>{{ number_format($attentionCount) }}</b><span>Need attention</span></a>
</div>

@if ($attention->isNotEmpty())
<section class="panel">
  <h2>Needs attention</h2>
  <p class="muted small">Papers missing a PDF, abstract, keywords, program or adviser. Fill these in so the papers are complete and easy to find.</p>
  <div class="table-wrap"><table>
    <thead><tr><th>Paper</th><th>Missing</th><th><span class="sr-only">Fix</span></th></tr></thead>
    <tbody>
    @foreach ($attention as $p)
      <tr>
        <td>{{ $p->title }}<div class="muted small">{{ $p->type_label }} · {{ $p->year }} · {{ $p->status_label }}</div></td>
        <td>@foreach ($p->missingItems() as $m)<span class="tag tag-warn">{{ $m }}</span> @endforeach</td>
        <td class="row-actions"><a href="{{ route('admin.papers.edit', $p) }}">Fix</a></td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
  @if ($attentionCount > $attention->count())<p><a href="{{ route('admin.papers.index', ['attention' => 1]) }}">See all {{ $attentionCount }} ›</a></p>@endif
</section>
@endif

@php($peak = max(1, $daily->max('views')))
<section class="panel">
  <h2>Page views, last 30 days</h2>
  <p class="muted small">{{ number_format($daily->sum('views')) }} views and {{ number_format($daily->sum('downloads')) }} PDF opens in this period. Hover a bar for the day.</p>
  <div class="cols" role="img" aria-label="Daily page views for the last 30 days, peak {{ $peak }}">
    @foreach ($daily as $d)
      <span class="col" title="{{ \Illuminate\Support\Carbon::parse($d['day'])->format('D, M j') }}: {{ $d['views'] }} views, {{ $d['downloads'] }} PDF opens"><span class="col-bar" style="height: {{ $d['views'] ? max(2, round($d['views'] / $peak * 100)) : 0 }}%"></span></span>
    @endforeach
  </div>
  <div class="cols-axis muted small"><span>{{ \Illuminate\Support\Carbon::parse($daily->first()['day'])->format('M j') }}</span><span>Peak {{ number_format($peak) }}/day</span><span>Today</span></div>
</section>

<div class="panel-grid">
  <section class="panel"><h2>Published papers by program</h2>@include('partials.hbars', ['rows' => $byProgram])</section>
  <section class="panel"><h2>Published papers by year</h2>@include('partials.hbars', ['rows' => $byYear])</section>
  <section class="panel"><h2>Top keywords</h2>@include('partials.hbars', ['rows' => $keywords])</section>
  <section class="panel"><h2>Most viewed papers</h2>
    @if ($mostViewed->isNotEmpty() && $mostViewed->first()->views)
      <ol class="ranked">@foreach ($mostViewed as $p)<li><a href="{{ route('papers.show', $p) }}">{{ $p->title }}</a> <span class="muted small">{{ number_format($p->views) }} views · {{ number_format($p->downloads) }} PDF opens</span></li>@endforeach</ol>
    @else<p class="muted small">No views recorded yet.</p>@endif
  </section>
</div>

@if (auth()->user()->isAdmin())
<section class="panel">
  <h2>Recent activity</h2>
  @include('partials.audit-rows', ['logs' => $recent])
  <p><a href="{{ route('admin.audit') }}">Full audit log ›</a></p>
</section>
@endif
@endsection
