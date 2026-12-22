@if($paginator->hasPages())
<nav class="pagination" aria-label="Pagination">
    @if($paginator->onFirstPage())<span class="tiny">Previous</span>@else<a class="button small" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>@endif
    <span>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
    @if($paginator->hasMorePages())<a class="button small" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>@else<span class="tiny">Next</span>@endif
</nav>
@endif
