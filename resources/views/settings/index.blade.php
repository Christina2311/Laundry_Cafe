<x-app-layout>
    <div class="jlc-settings-wrap">

        {{-- Page Header --}}
        <div class="jlc-settings-title">Settings</div>
        <div class="jlc-settings-sub">Manage your profile, password, and system preferences</div>

        {{-- Tabs --}}
        <div class="jlc-settings-tabs">
            <button class="jlc-settings-tab active" onclick="switchTab('profile', this)">My Profile</button>
            <button class="jlc-settings-tab" onclick="switchTab('password', this)">Change Password</button>
            @if(auth()->user()->isOwner() && config('system.bir_registered'))
                <button class="jlc-settings-tab" onclick="switchTab('system', this)">System</button>
            @endif
        </div>

        {{-- My Profile Tab --}}
        <div class="jlc-tab-content active" id="tab-profile">
            <div class="jlc-settings-card">
                <div class="jlc-settings-card-title">My Profile</div>
                <div class="jlc-settings-card-sub">Update your personal information</div>

                @if(session('status') === 'profile-updated')
                    <div class="jlc-settings-success">✓ Profile updated successfully.</div>
                @endif

                @php
                    $initials = collect(preg_split('/\s+/', trim(auth()->user()->name)))
                        ->take(2)
                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                @endphp

                <div class="jlc-avatar-row">
                    <div class="jlc-avatar-lg">{{ $initials }}</div>
                    <div class="jlc-avatar-info">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ auth()->user()->role?->role_name }}</small>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="jlc-settings-field">
                        <label class="jlc-settings-label" for="name">Full Name</label>
                        <input id="name" class="jlc-settings-input" type="text" name="name"
                            value="{{ old('name', auth()->user()->name) }}" required>
                        @error('name')
                            <div class="jlc-settings-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="jlc-settings-field">
                        <label class="jlc-settings-label" for="email">Email</label>
                        <input id="email" class="jlc-settings-input" type="email" name="email"
                            value="{{ old('email', auth()->user()->email) }}" required>
                        @error('email')
                            <div class="jlc-settings-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="jlc-settings-field">
                        <label class="jlc-settings-label" for="profile_current_password">Current Password</label>
                        <input id="profile_current_password" class="jlc-settings-input" type="password"
                            name="current_password" autocomplete="current-password"
                            placeholder="Only needed when you change your email">
                        @error('current_password')
                            <div class="jlc-settings-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="jlc-settings-field">
                        <label class="jlc-settings-label">Position</label>
                        <input class="jlc-settings-input is-disabled" type="text"
                            value="{{ auth()->user()->role?->role_name }}" readonly>
                    </div>

                    <button type="submit" class="jlc-save-btn">Save Changes</button>
                </form>
            </div>
        </div>

        {{-- Change Password Tab --}}
        <div class="jlc-tab-content" id="tab-password">
            <div class="jlc-settings-card">
                <div class="jlc-settings-card-title">Change Password</div>
                <div class="jlc-settings-card-sub">Make sure your account uses a strong password</div>

                @if(session('status') === 'password-updated')
                    <div class="jlc-settings-success">✓ Password updated successfully.</div>
                @endif

                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="jlc-settings-field">
                        <label class="jlc-settings-label" for="current_password">Current Password</label>
                        <input id="current_password" class="jlc-settings-input" type="password"
                            name="current_password" required>
                        @error('current_password', 'updatePassword')
                            <div class="jlc-settings-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="jlc-settings-field">
                        <label class="jlc-settings-label" for="password">New Password</label>
                        <input id="password" class="jlc-settings-input" type="password"
                            name="password" required>
                        @error('password', 'updatePassword')
                            <div class="jlc-settings-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="jlc-settings-field">
                        <label class="jlc-settings-label" for="password_confirmation">Confirm New Password</label>
                        <input id="password_confirmation" class="jlc-settings-input" type="password"
                            name="password_confirmation" required>
                        @error('password_confirmation', 'updatePassword')
                            <div class="jlc-settings-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="jlc-save-btn">Update Password</button>
                </form>
            </div>
        </div>

        {{-- System Tab (Owner only + BIR registered) --}}
        @if(auth()->user()->isOwner() && config('system.bir_registered'))
        <div class="jlc-tab-content" id="tab-system">
            <div class="jlc-settings-card">
                <div class="jlc-settings-card-title">System Settings</div>
                <div class="jlc-settings-card-sub">Configure business-level settings</div>

                <div class="jlc-settings-field">
                    <label class="jlc-settings-label">Business Name</label>
                    <input class="jlc-settings-input" type="text" value="Junior's Laundry Cafe" readonly>
                </div>

                <div class="jlc-settings-field">
                    <label class="jlc-settings-label">Currency</label>
                    <input class="jlc-settings-input" type="text" value="Philippine Peso (₱)" readonly>
                </div>

                <button class="jlc-save-btn">Save Settings</button>
            </div>
        </div>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            @if(session('status') === 'password-updated')
                switchTabByName('password');
            @endif
        });

        function switchTab(name, el) {
            document.querySelectorAll('.jlc-tab-content').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.jlc-settings-tab').forEach(t => t.classList.remove('active'));
            document.getElementById('tab-' + name).classList.add('active');
            el.classList.add('active');
        }

        function switchTabByName(name) {
            document.querySelectorAll('.jlc-settings-tab').forEach(tab => {
                if (tab.textContent.trim().toLowerCase().includes(name)) tab.click();
            });
        }
    </script>
</x-app-layout>