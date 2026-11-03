@extends('layouts.admin')
@section('title', ucfirst($kind))
@section('content')
<div class="toolbar">
  <form class="search search-inline" method="GET" action="{{ route('admin.taxonomy.index', $kind) }}">
    <label class="sr-only" for="q">Search {{ $kind }}</label>
    <input id="q" type="search" name="q" value="{{ $term }}" placeholder="Search {{ $kind }}">
    <button class="btn btn-ghost" type="submit">Search</button>
  </form>
</div>
<p class="muted small">Rename a {{ $label }} to fix spelling. When the same {{ $label }} was typed two ways, merge one into the other: its papers move over and the duplicate is removed.</p>
@error('name')<p class="error" role="alert">{{ $message }}</p>@enderror @error('into')<p class="error" role="alert">{{ $message }}</p>@enderror
@if ($items->isNotEmpty())
  <datalist id="all-names">@foreach ($all as $a)<option value="{{ $a->name }}"></option>@endforeach</datalist>
  <div class="table-wrap"><table>
    <thead><tr><th>Name</th><th>Papers</th><th>Rename</th><th>Merge into</th><th><span class="sr-only">Delete</span></th></tr></thead>
    <tbody>
    @foreach ($items as $item)
      <tr>
        <td><a href="{{ $kind === 'authors' ? route('author', $item->slug) : route('browse.keyword', $item->slug) }}">{{ $item->name }}</a></td>
        <td>{{ $item->papers_count }}</td>
        <td><form class="inline-form" method="POST" action="{{ route('admin.taxonomy.rename', [$kind, $item->id]) }}">@csrf @method('PUT')
          <label class="sr-only" for="rn-{{ $item->id }}">New name for {{ $item->name }}</label>
          <input id="rn-{{ $item->id }}" name="name" value="{{ $item->name }}" required><button class="btn btn-ghost btn-small" type="submit">Save</button></form></td>
        <td><form class="inline-form" method="POST" action="{{ route('admin.taxonomy.merge', [$kind, $item->id]) }}" onsubmit="return confirm('Merge “{{ addslashes($item->name) }}” into the chosen {{ $label }}? This cannot be undone.')">@csrf
          <label class="sr-only" for="mg-{{ $item->id }}">Merge {{ $item->name }} into</label>
          <input id="mg-{{ $item->id }}" name="into" list="all-names" placeholder="Type a name" autocomplete="off" required>
          <button class="btn btn-ghost btn-small" type="submit">Merge</button></form></td>
        <td class="row-actions">@if ($item->papers_count === 0)<form method="POST" action="{{ route('admin.taxonomy.destroy', [$kind, $item->id]) }}">@csrf @method('DELETE')<button class="linkbtn" type="submit">Delete</button></form>@endif</td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
  @include('partials.pagination', ['paginator' => $items])
@else
  @include('partials.empty', ['title' => "No {$kind} found", 'body' => $term ? 'Try another search.' : ucfirst($kind) . ' are added when papers are saved.'])
@endif
@endsection
