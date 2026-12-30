@if($items->total() > 0)
@php
    $current = $items->currentPage();
    $last = $items->lastPage();
    $start = max(2, $current - 1);
    $end = min($last - 1, $current + 1);
@endphp
<nav class="pagination workspace-pagination" aria-label="{{ $paginationLabel ?? 'Pagination' }}">
    @if($items->isEmpty())
    <div class="pagination-summary"><span>This page is outside the available results.</span></div>
    <div class="pagination-pages"><a class="pagination-edge" href="{{ $items->url($last) }}">Go to last page</a></div>
    @else
    <div class="pagination-summary">
        <span>Showing <strong>{{ number_format($items->firstItem()) }}&ndash;{{ number_format($items->lastItem()) }}</strong> of <strong>{{ number_format($items->total()) }}</strong></span>
        @if($last > 1)<span class="pagination-page-count">Page <strong>{{ number_format($current) }}</strong> of <strong>{{ number_format($last) }}</strong></span>@endif
    </div>
    @if($last > 1)
    <div class="pagination-pages" aria-label="Page navigation">
        @if($items->previousPageUrl())<a class="pagination-edge is-previous" href="{{ $items->previousPageUrl() }}" rel="prev" aria-label="Previous page"><x-icon name="arrowLeft"/><span>Previous</span></a>@else<span class="pagination-edge is-previous is-disabled" aria-disabled="true"><x-icon name="arrowLeft"/><span>Previous</span></span>@endif
        <a class="pagination-number" href="{{ $items->url(1) }}" aria-label="Page 1" @if($current === 1) aria-current="page" @endif>1</a>
        @if($start > 2)<span class="pagination-ellipsis" aria-hidden="true">&hellip;</span>@endif
        @for($page = $start; $page <= $end; $page++)<a class="pagination-number" href="{{ $items->url($page) }}" aria-label="Page {{ $page }}" @if($current === $page) aria-current="page" @endif>{{ $page }}</a>@endfor
        @if($end < $last - 1)<span class="pagination-ellipsis" aria-hidden="true">&hellip;</span>@endif
        <a class="pagination-number" href="{{ $items->url($last) }}" aria-label="Page {{ $last }}" @if($current === $last) aria-current="page" @endif>{{ $last }}</a>
        @if($items->nextPageUrl())<a class="pagination-edge is-next" href="{{ $items->nextPageUrl() }}" rel="next" aria-label="Next page"><span>Next</span><x-icon name="arrow"/></a>@else<span class="pagination-edge is-next is-disabled" aria-disabled="true"><span>Next</span><x-icon name="arrow"/></span>@endif
    </div>
    @endif
    @endif
</nav>
@endif
