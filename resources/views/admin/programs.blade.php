@extends('layouts.admin')
@section('title', 'Programs')
@section('content')
<form class="search search-inline" method="POST" action="{{ route('admin.programs.store') }}" novalidate>
  @csrf
  <label class="sr-only" for="name">Program name</label>
  <input id="name" name="name" value="{{ old('name') }}" placeholder="Program name" required>
  <button class="btn" type="submit">Add program</button>
</form>
@error('name')<p class="error" role="alert">{{ $message }}</p>@enderror
@if ($programs->isNotEmpty())
  <div class="table-wrap"><table>
    <thead><tr><th>Program</th><th>Papers</th><th><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
    @foreach ($programs as $p)
      <tr>
        <td>{{ $p->name }}</td><td>{{ $p->papers_count }}</td>
        <td><div class="row-actions"><form method="POST" action="{{ route('admin.programs.destroy', $p) }}" onsubmit="return confirm('Delete this program? Its papers will have no program.')">@csrf @method('DELETE')<button class="linkbtn" type="submit">Delete</button></form></div></td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
@else
  @include('partials.empty', ['title' => 'No programs yet', 'body' => 'Programs group papers on the “By program” menu. Add the programs your campus offers.'])
@endif
@endsection
