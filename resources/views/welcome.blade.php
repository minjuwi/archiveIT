@extends('layouts.public')
@section('brand', 'PSU-STC THESIS & CAPSTONE REPOSITORY')
@section('content')
<div class="split">
  <div>
    <img class="big" src="{{ asset('images/archiveit-logo-cropped.png') }}" alt="ArchiveIT">
    <h1>Sto. Tomas Campus</h1>
    <p class="mute" style="font-size:16px;margin-top:0">Digital Archive of Undergraduate Research</p>
    <p>Submit your thesis or capstone project, track its review, and search approved research from Pampanga State University - Sto. Tomas Campus, all in one place.</p>
  </div>
  <div>@include('auth._signin', ['heading' => 'Sign In', 'label' => 'Email / Student ID', 'links' => '<a href="'.route('register').'">Register as Student</a> | <a href="'.route('faculty.login').'">Faculty Login</a>'])</div>
</div>
@endsection
@section('footer')<a href="{{ route('repository') }}">Browse Repository (Public Access)</a>@endsection
