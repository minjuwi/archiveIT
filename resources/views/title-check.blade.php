@extends('layouts.public')
@section('title', 'Check a title')
@section('content')
<section class="wrap section">
  <div class="page-head">
    <h1>Check a title</h1>
    <p class="muted">Type the title you plan to propose. You will see the published papers whose titles are most like it, so you can tell before your title defense whether the topic has been done.</p>
  </div>
  <form class="search search-inline title-check" action="{{ route('title-check') }}" method="GET">
    <label class="sr-only" for="title">Your planned title</label>
    <input id="title" type="search" name="title" value="{{ $title }}" maxlength="255" autocomplete="off" required
      placeholder="For example: Mobile App for Monitoring Vegetable Prices in Public Markets">
    <button type="submit" class="btn">Check</button>
  </form>

  @if ($vague)
    @include('partials.empty', ['title' => 'Use more specific words', 'body' => 'Words like "a study of the" say nothing about the topic. Type the full title you plan to propose.'])
  @elseif ($title !== '' && ! $groups)
    @include('partials.empty', ['title' => 'No close matches', 'body' => 'No published paper in the archive has a title like this one. Your adviser may still know of similar work that is not uploaded yet.'])
  @endif

  @foreach ($groups as $heading => $matches)
    <h2 class="title-check-group">{{ $heading }}</h2>
    @foreach ($matches as $m)
      <article class="paper">
        <h3><a href="{{ route('papers.show', $m['paper']) }}">{{ $m['paper']->title }}</a></h3>
        <p class="paper-meta">
          <span @class(['tag', 'tag-bad' => $m['score'] >= \App\Services\TitleCheck::VERY_SIMILAR, 'tag-warn' => $m['score'] < \App\Services\TitleCheck::VERY_SIMILAR])>{{ $m['score'] }}% match</span>
          <span class="tag tag-type">{{ $m['paper']->type_label }}</span>
          <span>{{ $m['paper']->year }}</span>
          @if ($m['paper']->program)<span>{{ $m['paper']->program->name }}</span>@endif
        </p>
        <p class="muted small">Matching words: {{ implode(', ', $m['words']) }}</p>
      </article>
    @endforeach
  @endforeach

  @if ($groups)
    <p class="muted small title-check-note">The match is counted from the words in titles and keywords; words that few titles use count more. It is a guide, not a decision: your adviser or research coordinator decides whether a topic is too close.</p>
  @endif
</section>
@endsection
