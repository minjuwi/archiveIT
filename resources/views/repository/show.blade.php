@extends('layouts.public')
@section('title', $thesis->title)
@section('content')
<div class="wrap"><div class="card" style="border-top:4px solid var(--maroon)">
  <h2>{{ $thesis->title }}</h2>
  <div class="mute">Authors: {{ $thesis->authors }}<br>Adviser: {{ $thesis->adviser?->name ?? 'N/A' }} | {{ $thesis->department }} | {{ $thesis->research_type }} | A.Y. {{ $thesis->school_year }}
    @if($thesis->status !== 'published') <span class="badge {{ $thesis->status }}">{{ $thesis->status }}</span>@endif</div>
  <h3 style="margin-top:18px">Abstract</h3><p style="line-height:1.6">{{ $thesis->abstract }}</p>
  <p><a class="btn" href="{{ route('thesis.download', $thesis) }}">Download PDF</a>
     <button class="btn gold" type="button" onclick="document.getElementById('cite').hidden=!document.getElementById('cite').hidden">Cite this work</button></p>
  <p id="cite" hidden class="card" style="background:var(--tint)">{{ $thesis->citation }}</p>
  @if($thesis->keywords)<div class="tags"><b>Keywords:</b> @foreach(explode(',', $thesis->keywords) as $k)<span>{{ trim($k) }}</span>@endforeach</div>@endif
</div></div>
@endsection
