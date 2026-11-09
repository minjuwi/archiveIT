{{-- The signed-in account's role at the top of every page (layouts/public, layouts/admin). Visitors see nothing. --}}
@auth
  @php($me = auth()->user())
  <span class="role-badge role-{{ $me->role }}" title="Signed in as {{ $me->name }} ({{ $me->email }})">{{ \App\Models\User::ROLES[$me->role] ?? ucfirst($me->role) }}</span>
@endauth
