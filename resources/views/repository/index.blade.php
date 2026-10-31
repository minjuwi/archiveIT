@extends('layouts.public')
@section('title', 'Digital Repository')
@section('content')
<div class="wrap">
  <form method="get" action="{{ route('repository') }}">
    <div class="searchrow"><input type="text" name="q" value="{{ request('q') }}" placeholder="Search by title, author, or keyword..."><button class="btn">Search</button></div>
    <div class="filters">
      <select name="department" onchange="this.form.submit()"><option value="">Department</option>@foreach($departments as $d)<option @selected(request('department') === $d)>{{ $d }}</option>@endforeach</select>
      <select name="school_year" onchange="this.form.submit()"><option value="">School Year</option>@foreach($years as $y)<option @selected(request('school_year') === $y)>{{ $y }}</option>@endforeach</select>
      <select name="research_type" onchange="this.form.submit()"><option value="">Research Type</option>@foreach(['Thesis','Capstone'] as $t)<option @selected(request('research_type') === $t)>{{ $t }}</option>@endforeach</select>
    </div>
  </form>
  @forelse($theses as $t)
    <article class="hit"><div><h3><a href="{{ route('thesis.show', $t) }}">{{ $t->title }}</a></h3>
      <p>{{ $t->authors }} - {{ $t->department }}, {{ $t->school_year }}</p><p>{{ \Illuminate\Support\Str::limit($t->abstract, 200) }}</p></div>
      <a class="btn" href="{{ route('thesis.show', $t) }}">View</a></article>
  @empty
    <p class="mute">No published research found.</p>
  @endforelse
  {{ $theses->links('partials.pagination') }}
</div>
@endsection
