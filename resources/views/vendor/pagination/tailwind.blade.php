{{-- Every list that calls links() gets the same pager as Users, Laundry and Finance. --}}
<x-dashboard.pager :paginator="$paginator">
    <span class="jlc-pages">
        @foreach ($paginator->onEachSide(1)->linkCollection()->slice(1, -1) as $link)
            @if ($link['url'])
                <a href="{{ $link['url'] }}" @class(['is-current' => $link['active']])
                    @if ($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a>
            @else
                <span>&hellip;</span>
            @endif
        @endforeach
    </span>
</x-dashboard.pager>
