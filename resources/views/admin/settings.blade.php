@extends('layouts.admin')
@section('title', 'Settings')
@section('content')
<p class="muted">Switch site features on or off. Changes apply straight away for everyone; no need to edit <code>.env</code> or Render.</p>
<form class="form" method="POST" action="{{ route('admin.settings.save') }}">
  @csrf @method('PUT')
  @foreach ($options as $key => $o)
    <div class="field setting">
      <label class="check"><input type="checkbox" name="{{ $key }}" value="1" @checked($current[$key])> <strong>{{ $o['label'] }}</strong></label>
      <p class="muted small">{{ $o['help'] }}</p>
    </div>
  @endforeach
  <div class="form-actions"><button class="btn" type="submit">Save settings</button></div>
</form>
@endsection
