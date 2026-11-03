@extends('layouts.admin')
@section('title', 'Audit log')
@section('content')
<nav class="tools" aria-label="Filter">
  <a @class(['on' => $action === '']) href="{{ route('admin.audit') }}">Everything</a>
  @foreach ($groups as $k => $l)<a @class(['on' => $action === $k]) href="{{ route('admin.audit', ['action' => $k]) }}">{{ $l }}</a>@endforeach
</nav>
@include('partials.audit-rows', ['logs' => $logs])
@include('partials.pagination', ['paginator' => $logs])
@endsection
