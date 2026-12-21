@props(['type' => 'info', 'title', 'message', 'timeout' => 3000])

<div class="jlc-alert jlc-alert-{{ $type }}"
    role="{{ $type === 'error' ? 'alert' : 'status' }}"
    x-data="{ show: true }"
    x-init="setTimeout(() => show = false, {{ (int) $timeout > 0 ? (int) $timeout : 3000 }})"
    x-show="show"
    x-transition.opacity.duration.250ms>
    <div>
        <strong>{{ $title }}</strong>
        <p>{{ $message }}</p>
    </div>
    <button type="button" aria-label="Close alert" x-on:click="show = false">&times;</button>
</div>
