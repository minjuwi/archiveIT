@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
<div class="stat-grid">
  <a class="stat" href="{{ route('admin.papers.index') }}"><b>{{ number_format($totals['published']) }}</b><span>Published papers</span></a>
  <a class="stat" href="{{ route('admin.papers.index') }}"><b>{{ number_format($totals['drafts']) }}</b><span>Drafts (not public yet)</span></a>
  <a @class(['stat', 'stat-attention' => $attentionCount > 0]) href="{{ route('admin.papers.index', ['attention' => 1]) }}"><b>{{ number_format($attentionCount) }}</b><span>Need attention</span></a>
</div>

@if ($attention->isNotEmpty())
<section class="panel">
  <h2>Needs attention</h2>
  <p class="muted small">Papers missing a PDF, abstract, program or adviser. Fill these in so the papers are complete and easy to find.</p>
  <div class="table-wrap"><table>
    <thead><tr><th>Paper</th><th>Missing</th><th><span class="sr-only">Fix</span></th></tr></thead>
    <tbody>
    @foreach ($attention as $p)
      <tr>
        <td>{{ $p->title }}<div class="muted small">{{ $p->type_label }} · {{ $p->year }} · {{ $p->status_label }}</div></td>
        <td>@foreach ($p->missingItems() as $m)<span class="tag tag-warn">{{ $m }}</span> @endforeach</td>
        <td><div class="row-actions"><a href="{{ route('admin.papers.edit', $p) }}">Fix</a></div></td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
  @if ($attentionCount > $attention->count())<p><a href="{{ route('admin.papers.index', ['attention' => 1]) }}">See all {{ $attentionCount }} ›</a></p>@endif
</section>
@endif

<div class="panel-grid">
  <section class="panel"><h2>Published papers by program</h2>@include('partials.hbars', ['rows' => $byProgram])</section>
  <section class="panel"><h2>Published papers by year</h2>@include('partials.hbars', ['rows' => $byYear])</section>
  <section class="panel"><h2>Top keywords</h2>@include('partials.hbars', ['rows' => $keywords])</section>
  <section class="panel"><h2>Most viewed papers</h2>
    @if ($mostViewed->isNotEmpty() && $mostViewed->first()->views)
      <ol class="ranked">@foreach ($mostViewed as $p)<li><a href="{{ route('papers.show', $p) }}">{{ $p->title }}</a> <span class="muted small">{{ number_format($p->views) }} views · {{ number_format($p->downloads) }} downloads</span></li>@endforeach</ol>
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
