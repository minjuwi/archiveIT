@extends('layouts.public')
@section('title', 'Alerts')
@section('content')
<section class="wrap section">
  <div class="page-head"><h1>Alerts</h1><p class="muted">You get an email when a newly published paper matches one of these searches. To add one, run a search and choose Create alert.</p></div>
  @forelse ($alerts as $alert)
    <div class="alert-row">
      <div><a href="{{ route('search', $alert->params) }}">{{ $alert->describe() }}</a><div class="muted small">Created {{ $alert->created_at->diffForHumans() }}</div></div>
      <form method="POST" action="{{ route('alerts.destroy', $alert) }}">@csrf @method('DELETE')<button class="linkbtn" type="submit">Delete</button></form>
    </div>
  @empty
    @include('partials.empty', ['title' => 'No alerts yet', 'body' => 'Search for a topic, then choose Create alert on the results page.'])
  @endforelse
</section>
@endsection
