@extends('layouts.public')
@section('title', $a->name)
@section('content')
<section class="wrap section">
  <div class="page-head"><h1>{{ $a->name }}</h1><p class="muted">{{ config('archiveit.campus') }}</p></div>
  <dl class="facts">
    <div><dt>Papers</dt><dd>{{ $papers->count() }}</dd></div>
    <div><dt>Cited by</dt><dd>{{ $m['total'] }}</dd></div>
    <div><dt>h-index</dt><dd>{{ $m['h'] }}</dd></div>
    <div><dt>i10-index</dt><dd>{{ $m['i10'] }}</dd></div>
  </dl>
  <p class="muted small">Citation counts come from papers in this repository that cite each paper. Papers are sorted by citations, then year.</p>
  <h2>Papers</h2>
  <div class="paper-grid">@foreach ($papers as $paper) @include('partials.paper-card') @endforeach</div>
</section>
@endsection
