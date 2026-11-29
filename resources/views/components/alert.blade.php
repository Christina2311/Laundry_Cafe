@props(['type' => 'info', 'title', 'message', 'timeout' => 6000])

<div class="jlc-alert jlc-alert-{{ $type }}"
    role="{{ $type === 'error' ? 'alert' : 'status' }}"
    x-data="{ show: true }"
    x-init="if ({{ (int) $timeout }} > 0) setTimeout(() => show = false, {{ (int) $timeout }})"
    x-show="show">
    <div>
        <strong>{{ $title }}</strong>
        <p>{{ $message }}</p>
    </div>
    <button type="button" aria-label="Close alert" x-on:click="show = false">&times;</button>
</div>
