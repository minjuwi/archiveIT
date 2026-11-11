@extends('layouts.public')
@section('title', 'Advanced search')
@section('content')
<section class="wrap section">
  <div class="page-head"><h1>Advanced search</h1><p class="muted">Combine any of these. Words are matched in titles, abstracts, keywords and the full text of uploaded PDFs.</p></div>
  <form class="form adv-form" action="{{ route('search') }}" method="GET">
    <div class="field"><label for="q">With the words</label><input id="q" name="q" value="{{ $params['q'] ?? '' }}"></div>
    <div class="field"><label for="author">Author</label><input id="author" name="author" value="{{ $params['author'] ?? '' }}" placeholder="For example Dela Cruz"></div>
    <div class="field-row">
      <div class="field"><label for="type">Publication type</label>
        <select id="type" name="type"><option value="">Any</option>
          <option value="thesis" @selected(($params['type'] ?? '') === 'thesis')>Thesis</option>
          <option value="capstone" @selected(($params['type'] ?? '') === 'capstone')>Capstone project</option></select></div>
      <div class="field"><label for="program">Program</label>
        <select id="program" name="program"><option value="">Any</option>
          @foreach ($programs as $p)<option value="{{ $p->slug }}" @selected(($params['program'] ?? '') === $p->slug)>{{ $p->name }}</option>@endforeach</select></div>
    </div>
    <div class="field-row">
      <div class="field"><label for="from">Published from year</label><select id="from" name="from"><option value="">Any year</option>@foreach ($years as $y)<option value="{{ $y }}" @selected(($params['from'] ?? null) == $y)>{{ $y }}</option>@endforeach</select></div>
      <div class="field"><label for="to">to year</label><select id="to" name="to"><option value="">Any year</option>@foreach ($years as $y)<option value="{{ $y }}" @selected(($params['to'] ?? null) == $y)>{{ $y }}</option>@endforeach</select></div>
    </div>
    <div class="field"><label for="sort">Sort by</label>
      <select id="sort" name="sort">
        <option value="">Relevance (newest when no words)</option>
        <option value="newest" @selected(($params['sort'] ?? '') === 'newest')>Newest first</option>
        <option value="oldest" @selected(($params['sort'] ?? '') === 'oldest')>Oldest first</option>
      </select></div>
    <div class="form-actions"><button class="btn" type="submit">Search</button><a class="btn btn-ghost" href="{{ route('home') }}">Cancel</a></div>
  </form>
</section>
@endsection
