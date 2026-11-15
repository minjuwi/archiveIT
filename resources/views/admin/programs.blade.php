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
        <td><div class="row-actions">
          @php($editBag = $errors->getBag("edit-program-{$p->id}"))
          <button class="linkbtn" type="button" data-open="edit-program-{{ $p->id }}">Edit</button>
          {{-- Rename (a typo, or a new official name). The papers and students in it keep it; the web address stays. --}}
          <dialog id="edit-program-{{ $p->id }}" class="confirm-box" aria-labelledby="edit-program-{{ $p->id }}-title" @if ($editBag->any()) data-open-now @endif>
            <form method="POST" action="{{ route('admin.programs.update', $p) }}">
              @csrf @method('PUT')
              <h2 id="edit-program-{{ $p->id }}-title">Rename program</h2>
              <label for="edit-program-{{ $p->id }}-name">Program name</label>
              <input id="edit-program-{{ $p->id }}-name" type="text" name="new_name" value="{{ $editBag->any() ? old('new_name') : $p->name }}" maxlength="255" required>
              @if ($editBag->has('new_name'))<p class="error">{{ $editBag->first('new_name') }}</p>@endif
              <p class="muted small">Its papers stay in this program, and students who chose it will see the new name.</p>
              <div class="confirm-actions"><button class="btn" type="submit">Save name</button><button class="btn btn-ghost" type="button" data-close>Cancel</button></div>
            </form>
          </dialog>
          @php($bag = $errors->getBag("delete-program-{$p->id}"))
          <button class="linkbtn linkbtn-danger" type="button" data-open="delete-program-{{ $p->id }}">Delete</button>
          {{-- Like deleting a paper or an account: what happens, then the person's own password. --}}
          <dialog id="delete-program-{{ $p->id }}" class="confirm-box" aria-labelledby="delete-program-{{ $p->id }}-title" @if ($bag->any()) data-open-now @endif>
            <form method="POST" action="{{ route('admin.programs.destroy', $p) }}">
              @csrf @method('DELETE')
              <h2 id="delete-program-{{ $p->id }}-title">Delete “{{ $p->name }}”?</h2>
              <p>
                @if ($p->papers_count)
                  {{ $p->papers_count }} {{ Str::plural('paper', $p->papers_count) }} will be left without a program.
                @else
                  No papers use this program.
                @endif
                This can't be undone.
              </p>
              <input type="email" value="{{ auth()->user()->email }}" autocomplete="username" hidden>
              <label for="delete-program-{{ $p->id }}-password">Your password <span class="muted small">to confirm it's you</span></label>
              <input id="delete-program-{{ $p->id }}-password" type="password" name="current_password" autocomplete="current-password" required>
              @if ($bag->has('current_password'))<p class="error">{{ $bag->first('current_password') }}</p>@endif
              <div class="confirm-actions"><button class="btn btn-danger" type="submit">Delete program</button><button class="btn btn-ghost" type="button" data-close>Cancel</button></div>
            </form>
          </dialog>
        </div></td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
@else
  @include('partials.empty', ['title' => 'No programs yet', 'body' => 'Programs group papers on the “By program” menu. Add the programs your campus offers.'])
@endif
@endsection
