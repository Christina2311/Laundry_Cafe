@php
$isEditing = isset($user);
$isSelf = $isEditing && auth()->id() === $user->id;
@endphp

<div class="jlc-form-stack" x-data="{ showPw: false, showConfirm: false }">

    <div class="jlc-form-grid">
        {{-- Full Name --}}
        <div class="jlc-field">
            <label for="name" class="jlc-field-label">
                <span>Full Name <span class="is-req">*</span></span>
            </label>

            <input
                id="name"
                name="name"
                type="text"
                class="jlc-control"
                value="{{ old('name', $user->name ?? '') }}"
                placeholder="e.g. Juan Dela Cruz"
                required
                autofocus>

            @error('name')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Email --}}
        <div class="jlc-field">
            <label for="email" class="jlc-field-label">
                <span>Email Address <span class="is-req">*</span></span>
            </label>

            <input
                id="email"
                name="email"
                type="email"
                class="jlc-control"
                value="{{ old('email', $user->email ?? '') }}"
                placeholder="e.g. juan@laundrycafe.com"
                required>

            @error('email')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Role --}}
        <div class="jlc-field is-full">
            <label for="role_id" class="jlc-field-label">
                <span>Position / Role <span class="is-req">*</span></span>
            </label>

            <select
                id="role_id"
                name="role_id"
                class="jlc-control"
                @disabled($isSelf)
                required>
                <option value="">Select a role</option>

                @foreach ($roles as $role)
                <option
                    value="{{ $role->role_id }}"
                    @selected(old('role_id', $user->role_id ?? '') == $role->role_id)>
                    {{ $role->role_name }}
                </option>
                @endforeach
            </select>

            @if ($isSelf)
            <input type="hidden" name="role_id" value="{{ $user->role_id }}">
            <p class="jlc-field-hint">
                You cannot change your own role while logged in.
            </p>
            @else
            <p class="jlc-field-hint">
                Determines which areas of the system this account can access.
            </p>
            @endif

            @error('role_id')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Password --}}
        <div class="jlc-field">
            <label for="password" class="jlc-field-label">
                <span>Password @unless($isEditing)<span class="is-req">*</span>@endunless</span>
            </label>

            <div class="jlc-pw-wrap">
                <input
                    id="password"
                    name="password"
                    :type="showPw ? 'text' : 'password'"
                    class="jlc-control"
                    autocomplete="new-password"
                    placeholder="{{ $isEditing ? 'Leave blank to keep current' : 'Enter password' }}"
                    @required(!$isEditing)>
                <button
                    type="button"
                    class="jlc-pw-toggle"
                    @click="showPw = !showPw"
                    :aria-label="showPw ? 'Hide password' : 'Show password'">
                    <svg x-show="!showPw" viewBox="0 0 24 24"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg x-show="showPw" x-cloak viewBox="0 0 24 24"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                </button>
            </div>

            @if ($isEditing)
            <p class="jlc-field-hint">
                Leave blank to keep the current password.
            </p>
            @else
            <p class="jlc-field-hint">
                At least 10 characters with uppercase, lowercase letters, and numbers.
            </p>
            @endif

            @error('password')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Confirm Password --}}
        <div class="jlc-field">
            <label for="password_confirmation" class="jlc-field-label">
                <span>Confirm Password @unless($isEditing)<span class="is-req">*</span>@endunless</span>
            </label>

            <div class="jlc-pw-wrap">
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    :type="showConfirm ? 'text' : 'password'"
                    class="jlc-control"
                    autocomplete="new-password"
                    placeholder="Re-enter password"
                    @required(!$isEditing)>
                <button
                    type="button"
                    class="jlc-pw-toggle"
                    @click="showConfirm = !showConfirm"
                    :aria-label="showConfirm ? 'Hide confirmation password' : 'Show confirmation password'">
                    <svg x-show="!showConfirm" viewBox="0 0 24 24"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg x-show="showConfirm" x-cloak viewBox="0 0 24 24"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                </button>
            </div>

            @error('password_confirmation')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    @if ($isEditing)
    <div class="jlc-info-box">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
        <div>
            Changing a user's password or role will sign them out of other active sessions so the updated permissions take effect immediately.
        </div>
    </div>
    @endif

    {{-- Actions --}}
    <div class="jlc-form-actions">
        <a href="{{ route('users.index') }}" class="jlc-btn-secondary">
            Cancel
        </a>
        <button type="submit" class="jlc-btn-primary">
            {{ $isEditing ? 'Save Changes' : 'Create User' }}
        </button>
    </div>

</div>
