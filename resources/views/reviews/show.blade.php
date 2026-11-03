@extends('layouts.public')
@section('title', 'Review: ' . $paper->title)
@section('content')
<article class="wrap section detail">
  <p><a href="{{ route('reviews.index') }}">‹ Back to reviews</a></p>
  <p class="paper-meta">@include('partials.status-tag')<span class="tag tag-type">{{ $paper->type_label }}</span><span>{{ $paper->year }}</span>@if ($paper->program)<span>{{ $paper->program->name }}</span>@endif</p>
  <h1>{{ $paper->title }}</h1>
  <p class="paper-authors">{{ $paper->authors->pluck('name')->join(', ') }}</p>
  <dl class="facts">
    <div><dt>Submitted by</dt><dd>{{ $paper->submitter?->name }}{{ $paper->submitter?->id_number ? " ({$paper->submitter->id_number})" : '' }}</dd></div>
    <div><dt>Adviser</dt><dd>{{ $paper->adviserUser?->name ?? $paper->adviser }}</dd></div>
    <div><dt>First sent</dt><dd>{{ $paper->created_at->format('M j, Y') }}</dd></div>
  </dl>
  @if ($paper->pdf_path)<p><button type="button" class="btn" data-pdf="{{ route('papers.pdf', $paper) }}" data-title="{{ $paper->title }}">Open manuscript</button></p>@endif

  <h2>Overlap check</h2>
  @if ($paper->similarity === null)
    <p class="muted">No overlap check yet. It runs when a PDF with readable text is uploaded.</p>
  @elseif (empty($paper->similarity))
    <p>No other paper in the repository shares more than 5% of this manuscript's phrases.</p>
  @else
    <p class="muted small">Share of this manuscript's 5-word phrases that also appear in another paper. A high number is a reason to look closer, not proof of copying.</p>
    <ul class="overlap">
      @foreach ($paper->similarity as $hit)
        <li><span @class(['overlap-score', 'high' => $hit['score'] >= 0.25])>{{ round($hit['score'] * 100) }}%</span> <a href="{{ route('papers.show', $hit['id']) }}">{{ $hit['title'] }}</a></li>
      @endforeach
    </ul>
  @endif

  <h2>Abstract</h2>
  <p class="abstract">{{ $paper->abstract }}</p>
  @if ($paper->keywords->isNotEmpty())<p class="chips">@foreach ($paper->keywords as $k)<span class="tag">{{ $k->name }}</span>@endforeach</p>@endif

  @include('partials.review-history')

  @if ($paper->status === 'approved' && auth()->user()->isAdmin())
    <h2>Publish</h2>
    <form method="POST" action="{{ route('reviews.publish', $paper) }}">@csrf<p>Approved by the adviser. Publishing makes it visible to everyone.</p><button class="btn btn-gold" type="submit">Publish to repository</button></form>
  @endif
  @unless ($paper->published)
    <h2>Your decision</h2>
    <form class="form" method="POST" action="{{ route('reviews.decide', $paper) }}" novalidate>
      @csrf
      <div class="field"><label for="comments">Comments to the student <span class="muted">Needed when you ask for revision or decline</span></label>
        <textarea id="comments" name="comments" rows="5">{{ old('comments') }}</textarea>@error('comments')<p class="error">{{ $message }}</p>@enderror</div>
      <div class="form-actions">
        <button class="btn" name="decision" value="approved" type="submit">Approve</button>
        <button class="btn btn-gold" name="decision" value="revision" type="submit">Request revision</button>
        <button class="btn btn-ghost" name="decision" value="declined" type="submit" onclick="return confirm('Decline this submission?')">Decline</button>
      </div>
    </form>
  @endunless
</article>
@endsection
