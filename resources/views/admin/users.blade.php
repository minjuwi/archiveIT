@extends('layouts.admin')
@section('title', 'Users')
@section('content')
@if ($temp = session('temporary_password'))
  <div class="notice temp-password" role="alert">
    <p><strong>Temporary password for {{ $temp['name'] }}</strong> ({{ $temp['email'] }}):</p>
    <p class="temp-password-value"><code id="temp-pw">{{ $temp['password'] }}</code> <button type="button" class="btn btn-ghost btn-small" data-copy-temp>Copy</button></p>
    <p class="small">Give it to them privately. They must choose their own password when they sign in. <strong>It is shown only this once.</strong></p>
  </div>
@endif
<div class="toolbar">
  <form class="search search-inline" method="GET" action="{{ route('admin.users.index') }}">
    <label class="sr-only" for="q">Search users</label>
    <input id="q" type="search" name="q" value="{{ $term }}" placeholder="Name, email or ID number">
    <select name="role" aria-label="Role"><option value="">All roles</option>@foreach (\App\Models\User::ROLES as $v => $l)<option value="{{ $v }}" @selected($role === $v)>{{ $l }}</option>@endforeach</select>
    <button class="btn btn-ghost" type="submit">Search</button>
  </form>
</div>
<p class="muted small">Students register themselves.
  <strong>Librarian</strong>: adds, edits and publishes papers{{ config('archiveit.submissions') ? ', reviews student submissions' : '' }} and manages programs, keywords and authors. <strong>Admin</strong>: everything, including deleting papers, user roles and the audit log.</p>
@if ($users->isNotEmpty())
  <div class="table-wrap"><table>
    <thead><tr><th>Name</th><th>ID number</th><th>Program</th><th>Role</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
    @foreach ($users as $u)
      @php($self = $u->is(auth()->user()))
      <tr @class(['is-deactivated' => $u->isDeactivated()])>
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
        <td>
          @if ($u->isDeactivated())<span class="tag tag-bad">Deactivated</span><div class="muted small">{{ $u->deactivated_at->format('M j, Y') }}</div>
          @else<span class="tag tag-ok">Active</span>@endif
          @if ($u->must_change_password)<div class="muted small">Must set a new password</div>@endif
        </td>
        <td class="row-actions">
          @unless ($self)
            <form method="POST" action="{{ route('admin.users.reset-password', $u) }}" onsubmit="return confirm('Give {{ addslashes($u->name) }} a temporary password? Their current password stops working.')">@csrf<button class="linkbtn" type="submit">Reset password</button></form>
            <form method="POST" action="{{ route('admin.users.active', $u) }}" @unless ($u->isDeactivated()) onsubmit="return confirm('Deactivate {{ addslashes($u->name) }}? They will be signed out and cannot sign in until reactivated.')" @endunless>@csrf<button class="linkbtn" type="submit">{{ $u->isDeactivated() ? 'Reactivate' : 'Deactivate' }}</button></form>
          @else
            <span class="muted small">This is you</span>
          @endunless
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
  @include('partials.pagination', ['paginator' => $users])
@else
  @include('partials.empty', ['title' => 'No users found', 'body' => 'Try another name or clear the filters.'])
@endif
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-copy-temp]');
  if (b) navigator.clipboard.writeText(document.getElementById('temp-pw').textContent).then(function () { b.textContent = 'Copied'; });
});
</script>
@endsection
