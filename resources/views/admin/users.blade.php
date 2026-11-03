@extends('layouts.admin')
@section('title', 'Users')
@section('content')
<div class="toolbar">
  <form class="search search-inline" method="GET" action="{{ route('admin.users.index') }}">
    <label class="sr-only" for="q">Search users</label>
    <input id="q" type="search" name="q" value="{{ $term }}" placeholder="Name, email or ID number">
    <select name="role" aria-label="Role"><option value="">All roles</option>@foreach (\App\Models\User::ROLES as $v => $l)<option value="{{ $v }}" @selected($role === $v)>{{ $l }}</option>@endforeach</select>
    <button class="btn btn-ghost" type="submit">Search</button>
  </form>
</div>
<p class="muted small">Students register themselves.@if (config('archiveit.submissions')) Change an adviser's role to <strong>Faculty</strong> so students can pick them when they submit.@else Make someone <strong>Admin</strong> to let them add and edit papers.@endif</p>
@if ($users->isNotEmpty())
  <div class="table-wrap"><table>
    <thead><tr><th>Name</th><th>ID number</th><th>Department</th><th>Role</th></tr></thead>
    <tbody>
    @foreach ($users as $u)
      <tr>
        <td>{{ $u->name }}<div class="muted small">{{ $u->email }}</div></td>
        <td>{{ $u->id_number }}</td>
        <td>{{ $u->department }}</td>
        <td>
          <form class="inline-form" method="POST" action="{{ route('admin.users.update', $u) }}">@csrf @method('PUT')
            <select name="role" aria-label="Role for {{ $u->name }}" onchange="this.form.submit()">
              @foreach (\App\Models\User::ROLES as $v => $l)<option value="{{ $v }}" @selected($u->role === $v)>{{ $l }}</option>@endforeach
            </select>
            <noscript><button class="btn btn-ghost btn-small" type="submit">Save</button></noscript>
          </form>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
  @include('partials.pagination', ['paginator' => $users])
@else
  @include('partials.empty', ['title' => 'No users found', 'body' => 'Try another name or clear the filters.'])
@endif
@endsection
