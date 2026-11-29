<x-app-layout>
    <style>
        .settings-wrap {
            padding: 24px;
            background: #f1f0f0;
            min-height: calc(100vh - 0px);
        }

        /* Page header */
        .settings-header {
            margin-bottom: 20px;
        }
        .settings-title {
            font-size: 20px;
            font-weight: 700;
            text-transform: uppercase;
            color: #142630;
            margin-bottom: 4px;
        }
        .settings-sub {
            font-size: 14px;
            font-weight: 600;
            color: #142630;
        }

        /* Tabs */
        .settings-tabs {
            display: flex;
            gap: 2px;
            background: #fff;
            border: 1px solid #d4cfc9;
            border-radius: 8px;
            padding: 4px;
            width: fit-content;
            margin-bottom: 20px;
        }
        .settings-tab {
            padding: 7px 20px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            color: #948577;
            cursor: pointer;
            border: none;
            background: none;
            transition: all 0.15s;
            text-decoration: none;
        }
        .settings-tab.active {
            background: #19374b;
            color: #fff;
        }
        .settings-tab:hover:not(.active) {
            background: #f8f6f3;
            color: #142630;
        }

        /* Card */
        .settings-card {
            background: #fff;
            border: 1px solid #d4cfc9;
            border-radius: 10px;
            padding: 28px;
            max-width: 560px;
        }
        .settings-card-title {
            font-size: 16px;
            font-weight: 600;
            color: #142630;
            margin-bottom: 4px;
        }
        .settings-card-sub {
            font-size: 12px;
            color: #948577;
            margin-bottom: 24px;
        }

        /* Avatar */
        .avatar-row {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 20px;
        }
        .avatar-lg {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: #9b3a20;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 600;
            color: #fff;
            flex-shrink: 0;
        }
        .avatar-info strong {
            font-size: 14px;
            color: #142630;
            display: block;
        }
        .avatar-info small {
            font-size: 12px;
            color: #948577;
        }

        /* Form fields */
        .field { margin-bottom: 16px; }
        .field-label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: #142630;
            margin-bottom: 5px;
        }
        .field-input {
            width: 100%;
            background: #f8f6f3;
            border: 1px solid #d4cfc9;
            border-radius: 7px;
            padding: 9px 12px;
            font-size: 13px;
            color: #142630;
            outline: none;
            transition: border-color 0.15s;
        }
        .field-input:focus { border-color: #19374b; }
        .field-input.disabled {
            background: #ece8e3;
            color: #948577;
            cursor: not-allowed;
        }
        .field-error {
            font-size: 11px;
            color: #9b3a20;
            margin-top: 4px;
        }

        /* Success message */
        .success-msg {
            font-size: 12px;
            color: #27500a;
            background: #eaf3de;
            border: 1px solid #c5e09e;
            border-radius: 6px;
            padding: 8px 12px;
            margin-bottom: 16px;
        }

        /* Save button */
        .save-btn {
            background: #9b3a20;
            color: #fff;
            border: none;
            border-radius: 7px;
            padding: 9px 24px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.15s;
            margin-top: 4px;
        }
        .save-btn:hover { background: #7f2f19; }

        /* Divider */
        .section-divider {
            border: none;
            border-top: 1px solid #ece8e3;
            margin: 24px 0;
        }

        /* Tab content */
        .tab-content { display: none; }
        .tab-content.active { display: block; }
    </style>

    <div class="settings-wrap">
        <div class="settings-header">
            <div class="settings-title">Settings</div>
            <div class="settings-sub">Manage your profile, password, and system preferences</div>
        </div>

        {{-- Tabs --}}
        <div class="settings-tabs">
            <button class="settings-tab active" onclick="switchTab('profile', this)">My Profile</button>
            <button class="settings-tab" onclick="switchTab('password', this)">Change Password</button>
            @if(auth()->user()->isOwner() && config('system.bir_registered'))
                <button class="settings-tab" onclick="switchTab('system', this)">System</button>
            @endif
        </div>

        {{-- My Profile Tab --}}
        <div class="tab-content active" id="tab-profile">
            <div class="settings-card">
                <div class="settings-card-title">My Profile</div>
                <div class="settings-card-sub">Update your personal information</div>

                @if(session('status') === 'profile-updated')
                    <div class="success-msg">✓ Profile updated successfully.</div>
                @endif

                {{-- Avatar --}}
                @php
                    $initials = collect(preg_split('/\s+/', trim(auth()->user()->name)))
                        ->take(2)
                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                @endphp
                <div class="avatar-row">
                    <div class="avatar-lg">{{ $initials }}</div>
                    <div class="avatar-info">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ auth()->user()->role?->role_name }}</small>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="field">
                        <label class="field-label" for="name">Full Name</label>
                        <input
                            id="name"
                            class="field-input"
                            type="text"
                            name="name"
                            value="{{ old('name', auth()->user()->name) }}"
                            required
                        >
                        @error('name')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="field-label" for="email">Email</label>
                        <input
                            id="email"
                            class="field-input"
                            type="email"
                            name="email"
                            value="{{ old('email', auth()->user()->email) }}"
                            required
                        >
                        @error('email')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="field-label">Position</label>
                        <input
                            class="field-input disabled"
                            type="text"
                            value="{{ auth()->user()->role?->role_name }}"
                            readonly
                        >
                    </div>

                    <button type="submit" class="save-btn">Save Changes</button>
                </form>
            </div>
        </div>

        {{-- Change Password Tab --}}
        <div class="tab-content" id="tab-password">
            <div class="settings-card">
                <div class="settings-card-title">Change Password</div>
                <div class="settings-card-sub">Make sure your account uses a strong password</div>

                @if(session('status') === 'password-updated')
                    <div class="success-msg">✓ Password updated successfully.</div>
                @endif

                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="field">
                        <label class="field-label" for="current_password">Current Password</label>
                        <input
                            id="current_password"
                            class="field-input"
                            type="password"
                            name="current_password"
                            required
                        >
                        @error('current_password', 'updatePassword')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="field-label" for="password">New Password</label>
                        <input
                            id="password"
                            class="field-input"
                            type="password"
                            name="password"
                            required
                        >
                        @error('password', 'updatePassword')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="field-label" for="password_confirmation">Confirm New Password</label>
                        <input
                            id="password_confirmation"
                            class="field-input"
                            type="password"
                            name="password_confirmation"
                            required
                        >
                        @error('password_confirmation', 'updatePassword')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="save-btn">Update Password</button>
                </form>
            </div>
        </div>

        {{-- System Tab (Owner only + BIR registered) --}}
        @if(auth()->user()->isOwner() && config('system.bir_registered'))
        <div class="tab-content" id="tab-system">
            <div class="settings-card">
                <div class="settings-card-title">System Settings</div>
                <div class="settings-card-sub">Configure business-level settings</div>

                <div class="field">
                    <label class="field-label">Business Name</label>
                    <input class="field-input" type="text" value="Junior's Laundry Cafe" readonly>
                </div>

                <div class="field">
                    <label class="field-label">Currency</label>
                    <input class="field-input" type="text" value="Philippine Peso (₱)" readonly>
                </div>

                <button class="save-btn">Save Settings</button>
            </div>
        </div>
        @endif
    </div>

    <script>
        // Auto-open correct tab based on session status
        document.addEventListener('DOMContentLoaded', function () {
            @if(session('status') === 'password-updated')
                switchTabByName('password');
            @endif
        });

        function switchTab(name, el) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.settings-tab').forEach(t => t.classList.remove('active'));
            // Show selected
            document.getElementById('tab-' + name).classList.add('active');
            el.classList.add('active');
        }

        function switchTabByName(name) {
            const tabs = document.querySelectorAll('.settings-tab');
            tabs.forEach(tab => {
                if (tab.textContent.trim().toLowerCase().includes(name)) {
                    tab.click();
                }
            });
        }
    </script>
</x-app-layout>