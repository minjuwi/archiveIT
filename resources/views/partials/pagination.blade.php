@if($paginator->hasPages())
<div style="margin-top:16px">
  @if($paginator->onFirstPage())<span class="btn line" style="opacity:.4">Previous</span>@else<a class="btn line" href="{{ $paginator->previousPageUrl() }}">Previous</a>@endif
  <span class="mute" style="margin:0 12px">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
  @if($paginator->hasMorePages())<a class="btn" href="{{ $paginator->nextPageUrl() }}">Next</a>@else<span class="btn line" style="opacity:.4">Next</span>@endif
</div>
@endif
