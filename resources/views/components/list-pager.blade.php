@props(['paginator'])

{{-- Same pager as the rest of the system, plus a "Showing x to y of z results" line. --}}
<div>
    <p class="px-1 pt-2 text-xs text-gray-600">
        Showing {{ $paginator->firstItem() ?? 0 }} to {{ $paginator->lastItem() ?? 0 }}
        of {{ $paginator->total() }} results
    </p>

    <x-dashboard.pager :paginator="$paginator">
        <span class="jlc-pages">
            @foreach ($paginator->onEachSide(1)->linkCollection()->slice(1, -1) as $link)
                @if ($link['url'])
                    <a href="{{ $link['url'] }}" @class(['is-current' => $link['active']])>{{ $link['label'] }}</a>
                @else
                    <span>&hellip;</span>
                @endif
            @endforeach
        </span>
    </x-dashboard.pager>
</div>
