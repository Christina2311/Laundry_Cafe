@props(['paginator'])

<nav class="jlc-pager" aria-label="Pagination">
    @if ($paginator->onFirstPage())
        <span class="is-disabled">&larr; Previous</span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}">&larr; Previous</a>
    @endif

    {{ $slot }}

    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}">Next &rarr;</a>
    @else
        <span class="is-disabled">Next &rarr;</span>
    @endif
</nav>
