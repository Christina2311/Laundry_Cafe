@props([
    'action',
    'active',
    'name',
    'note' => null,
    'blocked' => null,
])

@php
    $label = $active ? 'Archive' : 'Restore';
    $modal = 'status-' . md5($action);
@endphp

<div x-data class="inline-flex">
    @if ($blocked)
        <span class="jlc-icon-space cursor-not-allowed opacity-30" title="{{ $blocked }}">
            <img src="{{ asset('icons/icons_archive.png') }}" alt="{{ $blocked }}" class="h-5 w-5 [filter:brightness(0)]">
        </span>
    @else
        <button type="button" class="jlc-icon-button group"
            title="{{ $label }}"
            aria-label="{{ $label }} {{ $name }}"
            x-on:click="$dispatch('open-modal', '{{ $modal }}')">
            @if ($active)
                <img src="{{ asset('icons/icons_archive.png') }}" alt=""
                    class="h-5 w-5 [filter:brightness(0)] group-hover:[filter:brightness(0)_invert(1)]">
            @else
                <svg class="jlc-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5" /></svg>
            @endif
        </button>

        <x-modal :name="$modal" maxWidth="sm">
            <form method="POST" action="{{ $action }}" class="whitespace-normal p-6 text-left">
                @csrf
                @method('PATCH')

                <input type="hidden" name="is_active" value="{{ $active ? 0 : 1 }}">

                <h2 class="text-lg font-semibold text-gray-900">{{ $label }} this record?</h2>

                <p class="mt-2 text-sm font-normal text-gray-600">
                    <strong>{{ $name }}</strong> will be set to {{ $active ? 'Inactive' : 'Active' }}.
                    {{ $note }}
                </p>

                <div class="mt-6 flex justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                    <button type="submit" class="jlc-button">{{ $label }}</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>