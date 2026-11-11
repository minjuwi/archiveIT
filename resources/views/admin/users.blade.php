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
    <input id="q" type="search" name="q" value="{{ $term }}" placeholder="Name or email">
    <select name="role" aria-label="Role"><option value="">All roles</option>@foreach (\App\Models\User::ROLES as $v => $l)<option value="{{ $v }}" @selected($role === $v)>{{ $l }}</option>@endforeach</select>
    <button class="btn btn-ghost" type="submit">Search</button>
  </form>
</div>
<details class="add-user" @if ($errors->hasAny(['name', 'email', 'role', 'current_password'])) open @endif>
  <summary class="btn btn-small">+ Add staff</summary>
  <form class="form add-user-form" method="POST" action="{{ route('admin.users.store') }}" novalidate>
    @csrf
    <p class="muted small">Creates a librarian or admin account with a temporary password, shown once. Give it to them privately; they choose their own password when they first sign in.</p>
    <div class="field-row">
      <div class="field"><label for="new-name">Full name</label><input id="new-name" type="text" name="name" value="{{ old('name') }}" maxlength="255" autocomplete="off" required>@error('name')<p class="error">{{ $message }}</p>@enderror</div>
      <div class="field"><label for="new-email">Email</label><input id="new-email" type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="off" required>@error('email')<p class="error">{{ $message }}</p>@enderror</div>
    </div>
    <fieldset class="field role-choice">
      <legend>Role</legend>
      <label><input type="radio" name="role" value="librarian" @checked(old('role', 'librarian') === 'librarian')> Librarian <span class="muted small">adds, edits and publishes papers</span></label>
      <label><input type="radio" name="role" value="admin" @checked(old('role') === 'admin')> Admin <span class="muted small">everything, including user accounts and the audit log</span></label>
      @error('role')<p class="error">{{ $message }}</p>@enderror
    </fieldset>
    {{-- Your own email, unseen, so a password manager fills in your password and not the new person's email. --}}
    <input type="email" value="{{ auth()->user()->email }}" autocomplete="username" hidden>
    <div class="field confirm-password"><label for="confirm-password">Your password <span class="muted">to confirm it's you</span></label><input id="confirm-password" type="password" name="current_password" autocomplete="current-password" required>@error('current_password')<p class="error">{{ $message }}</p>@enderror</div>
    <div class="form-actions"><button class="btn" type="submit">Create account</button></div>
  </form>
</details>
<p class="muted small">Students register themselves; add librarians and admins with <strong>Add staff</strong> (you confirm with your own password). Roles of existing accounts can't be changed here (whoever runs the server can, with <code>php artisan archiveit:role</code>). <strong>Delete</strong> removes a student's account for good; librarian and admin accounts can only be deactivated.
  <strong>Librarian</strong>: adds, edits and publishes papers and manages programs. <strong>Admin</strong>: everything, including deleting papers, user accounts and the audit log.</p>
@if ($users->isNotEmpty())
  <div class="table-wrap"><table>
    <thead><tr><th>Name</th><th>Program</th><th>Role</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
    @foreach ($users as $u)
      @php($self = $u->is(auth()->user()))
      <tr @class(['is-deactivated' => $u->isDeactivated()])>
        <td>{{ $u->name }}<div class="muted small">{{ $u->email }}</div></td>
        <td>{{ $u->department }}</td>
        <td><span class="role-badge role-{{ $u->role }}">{{ \App\Models\User::ROLES[$u->role] ?? ucfirst($u->role) }}</span></td>
        <td>
          @if ($u->isDeactivated())<span class="tag tag-bad">Deactivated</span><div class="muted small">{{ $u->deactivated_at->format('M j, Y') }}</div>
          @else<span class="tag tag-ok">Active</span>@endif
          @if ($u->must_change_password)<div class="muted small">Must set a new password</div>@endif
        </td>
        <td class="row-actions">
          @unless ($self)
            <form method="POST" action="{{ route('admin.users.reset-password', $u) }}" onsubmit="return confirm('Give {{ addslashes($u->name) }} a temporary password? Their current password stops working.')">@csrf<button class="linkbtn" type="submit">Reset password</button></form>
            <form method="POST" action="{{ route('admin.users.active', $u) }}" @unless ($u->isDeactivated()) onsubmit="return confirm('Deactivate {{ addslashes($u->name) }}? They will be signed out and cannot sign in until reactivated.')" @endunless>@csrf<button class="linkbtn" type="submit">{{ $u->isDeactivated() ? 'Reactivate' : 'Deactivate' }}</button></form>
            @if ($u->role === 'student')
              @php($bag = $errors->getBag("delete-{$u->id}"))
              <button class="linkbtn linkbtn-danger" type="button" data-open="delete-{{ $u->id }}">Delete</button>
              {{-- The quick pop-up: what goes, then the admin's own password. Staff accounts can only be deactivated. --}}
              <dialog id="delete-{{ $u->id }}" class="confirm-box" aria-labelledby="delete-{{ $u->id }}-title" @if ($bag->any()) data-open-now @endif>
                <form method="POST" action="{{ route('admin.users.destroy', $u) }}">
                  @csrf
                  <h2 id="delete-{{ $u->id }}-title">Delete {{ $u->name }}'s account?</h2>
                  <p>Their saved papers, notes, folders and saved searches are deleted too. This can't be undone.</p>
                  <input type="email" value="{{ auth()->user()->email }}" autocomplete="username" hidden>
                  <label for="delete-{{ $u->id }}-password">Your password <span class="muted small">to confirm it's you</span></label>
                  <input id="delete-{{ $u->id }}-password" type="password" name="current_password" autocomplete="current-password" required>
                  @if ($bag->has('current_password'))<p class="error">{{ $bag->first('current_password') }}</p>@endif
                  <div class="confirm-actions"><button class="btn btn-danger" type="submit">Delete account</button><button class="btn btn-ghost" type="button" data-close>Cancel</button></div>
                </form>
              </dialog>
            @endif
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
  var open = e.target.closest('[data-open]');
  if (open) document.getElementById(open.dataset.open).showModal();
  var close = e.target.closest('dialog [data-close]');
  if (close) close.closest('dialog').close();
});
// A wrong password brings its pop-up straight back, with the message.
document.querySelectorAll('dialog[data-open-now]').forEach(function (d) { d.showModal(); });
</script>
@endsection
