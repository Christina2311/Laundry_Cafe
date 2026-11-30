@props(['name' => 'search', 'placeholder' => 'Search'])

<label class="jlc-user-search">
    <input type="search"
        name="{{ $name }}"
        value="{{ request($name) }}"
        placeholder="{{ $placeholder }}"
        aria-label="{{ $placeholder }}">
    <svg class="jlc-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4" /></svg>
</label>
