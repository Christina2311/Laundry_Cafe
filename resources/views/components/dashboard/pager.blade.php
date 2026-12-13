@props(['paginator', 'compact' => false])

<nav class="jlc-pager" aria-label="Pagination">
    @if (! $compact && method_exists($paginator, 'total') && $paginator->total() > 0)
        <span class="jlc-pager-info">
            Showing {{ $paginator->firstItem() }}&ndash;{{ $paginator->lastItem() }} of {{ $paginator->total() }}
        </span>
    @endif

    <div class="jlc-pager-controls">
        @if ($paginator->onFirstPage())
            <span class="jlc-pager-btn is-disabled" aria-disabled="true">&larr; Previous</span>
        @else
            <a class="jlc-pager-btn" href="{{ $paginator->previousPageUrl() }}">&larr; Previous</a>
        @endif

        {{ $slot }}

        @if ($paginator->hasMorePages())
            <a class="jlc-pager-btn" href="{{ $paginator->nextPageUrl() }}">Next &rarr;</a>
        @else
            <span class="jlc-pager-btn is-disabled" aria-disabled="true">Next &rarr;</span>
        @endif
    </div>
</nav>
