@extends('layouts.public')
@section('title', 'Faculty sign in')
@section('content')
<div class="wrap" style="max-width:420px;padding-top:50px">@include('auth._signin', ['heading' => 'Faculty / Adviser Sign In', 'label' => 'Faculty ID / Email'])</div>
@endsection
