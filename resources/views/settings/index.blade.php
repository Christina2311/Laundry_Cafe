@php
    $isOwner = auth()->user()->isOwner();
    $initials = collect(preg_split('/\s+/', trim(auth()->user()->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $initialTab = match (true) {
        $errors->updatePassword->any() || session('status') === 'password-updated' => 'password',
        $errors->discount->any() || session('status') === 'discount-saved' => 'discounts',
        $errors->category->any() || session('status') === 'expense-saved' => 'expenses',
        $errors->business->any() || session('status') === 'business-saved' => 'business',
        default => 'profile',
    };
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1>Settings</h1>
        <p>Manage your account, POS discounts, expense categories, and store preferences.</p>
    </x-slot>

    <div class="jlc-page"
        x-data="{
            tab: @js($initialTab),
            isOwner: @js($isOwner),
            hasValidationErrors: @js($errors->any() || $errors->updatePassword->any() || $errors->discount->any() || $errors->category->any() || $errors->business->any()),
            editDiscountId: @js(old('_edit_discount_id') ? (int) old('_edit_discount_id') : null),
            discountName: @js(old('discount_name', '')),
            discountPercentage: @js(old('discount_percentage', '')),
            editCategoryId: @js(old('_edit_category_id') ? (int) old('_edit_category_id') : null),
            categoryName: @js(old('category_name', '')),
            categoryDescription: @js(old('description', '')),
            init() {
                const allowed = this.isOwner
                    ? ['profile', 'password', 'discounts', 'expenses', 'business']
                    : ['profile', 'password'];
                const hash = window.location.hash.replace('#', '');
                if (!this.hasValidationErrors && hash && allowed.includes(hash)) {
                    this.tab = hash;
                }
            },
            startEditDiscount(d) {
                this.editDiscountId = d.id;
                this.discountName = d.name;
                this.discountPercentage = d.percentage;
            },
            cancelEditDiscount() {
                this.editDiscountId = null;
                this.discountName = '';
                this.discountPercentage = '';
            },
            startEditCategory(c) {
                this.editCategoryId = c.id;
                this.categoryName = c.name;
                this.categoryDescription = c.description || '';
            },
            cancelEditCategory() {
                this.editCategoryId = null;
                this.categoryName = '';
                this.categoryDescription = '';
            },
            setTab(next) {
                this.tab = next;
                if (window.history && window.history.replaceState) {
                    const url = new URL(window.location.href);
                    url.hash = '#' + next;
                    window.history.replaceState(null, '', url);
                }
            }
        }">
        <div class="jlc-surface">

            {{-- Underline Tab Navigation --}}
            <div class="jlc-inv-bar">
                <nav class="jlc-inv-tabs" aria-label="Settings modules">
                    <button type="button"
                        class="jlc-inv-link"
                        :class="tab === 'profile' ? 'is-active' : ''"
                        @click="setTab('profile')">
                        <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        My Profile
                    </button>

                    <button type="button"
                        class="jlc-inv-link"
                        :class="tab === 'password' ? 'is-active' : ''"
                        @click="setTab('password')">
                        <svg viewBox="0 0 24 24"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        Security &amp; Password
                    </button>

                    @if ($isOwner)
                    <button type="button"
                        class="jlc-inv-link"
                        :class="tab === 'discounts' ? 'is-active' : ''"
                        @click="setTab('discounts')">
                        <svg viewBox="0 0 24 24"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                        Discounts &amp; Promos
                    </button>

                    <button type="button"
                        class="jlc-inv-link"
                        :class="tab === 'expenses' ? 'is-active' : ''"
                        @click="setTab('expenses')">
                        <svg viewBox="0 0 24 24"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/></svg>
                        Expense Categories
                    </button>

                    <button type="button"
                        class="jlc-inv-link"
                        :class="tab === 'business' ? 'is-active' : ''"
                        @click="setTab('business')">
                        <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                        Store &amp; System
                    </button>
                    @endif
                </nav>
            </div>

            {{-- Status / Error Feedback --}}
            @if (session('status') === 'profile-updated')
                <div class="jlc-alert-success mb-4">Profile updated successfully.</div>
            @elseif (session('status') === 'password-updated')
                <div class="jlc-alert-success mb-4">Password updated successfully. Other active sessions have been signed out.</div>
            @elseif (session('message'))
                <div class="jlc-alert-success mb-4">{{ session('message') }}</div>
            @endif

            @php
                $anyError = $errors->first()
                    ?: $errors->updatePassword->first()
                    ?: $errors->discount->first()
                    ?: $errors->category->first()
                    ?: $errors->business->first();
            @endphp
            @if ($anyError)
                <div class="jlc-alert-danger mb-4">
                    {{ $anyError }}
                </div>
            @endif

            {{-- TAB 1: MY PROFILE --}}
            <div x-show="tab === 'profile'" x-cloak>
                <div class="jlc-form-shell">
                    <div class="jlc-form-card">
                        <div class="jlc-form-card-head">
                            <div class="flex items-center gap-3">
                                <div class="jlc-avatar-lg">{{ $initials ?: 'U' }}</div>
                                <div>
                                    <h2>{{ $user->name }}</h2>
                                    <p>Update your personal account information</p>
                                </div>
                            </div>
                            <div class="jlc-form-meta">
                                <span class="jlc-meta-chip">{{ $user->role?->role_name ?? 'User' }}</span>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('profile.update') }}" class="jlc-form-body"
                            x-data="{
                                email: @js(old('email', $user->email)),
                                originalEmail: @js($user->email),
                                showPw: false,
                                hasError: @js($errors->has('current_password')),
                                get emailChanged() {
                                    return this.email.trim().toLowerCase() !== this.originalEmail.trim().toLowerCase();
                                }
                            }">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="redirect_to" value="settings">

                            <div class="jlc-form-stack">
                                <div class="jlc-form-grid">
                                    <div class="jlc-field">
                                        <label for="profile_name" class="jlc-field-label">
                                            <span>Full Name <span class="is-req">*</span></span>
                                        </label>
                                        <input id="profile_name" class="jlc-control" type="text" name="name"
                                            value="{{ old('name', $user->name) }}" required>
                                        @error('name')
                                            <p class="jlc-field-error">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="jlc-field">
                                        <label for="profile_email" class="jlc-field-label">
                                            <span>Email Address <span class="is-req">*</span></span>
                                        </label>
                                        <input id="profile_email" class="jlc-control" type="email" name="email"
                                            x-model="email" required>
                                        @error('email')
                                            <p class="jlc-field-error">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="jlc-field is-full">
                                        <label class="jlc-field-label">Position / Role</label>
                                        <div class="jlc-readonly">
                                            <span>{{ $user->role?->role_name ?? 'User' }}</span>
                                            <span class="jlc-lock-pill">Locked</span>
                                        </div>
                                    </div>

                                    <div class="jlc-field is-full" x-show="emailChanged || hasError" x-cloak>
                                        <label for="profile_current_password" class="jlc-field-label">
                                            <span>Current Password <span class="is-req">*</span></span>
                                            <span class="jlc-field-hint">Required to confirm email change</span>
                                        </label>
                                        <div class="jlc-pw-wrap">
                                            <input id="profile_current_password" class="jlc-control"
                                                :type="showPw ? 'text' : 'password'"
                                                name="current_password" autocomplete="current-password"
                                                placeholder="Enter your current password to confirm email change"
                                                :required="emailChanged">
                                            <button type="button" class="jlc-pw-toggle" @click="showPw = !showPw" aria-label="Toggle password visibility">
                                                <svg x-show="!showPw" viewBox="0 0 24 24"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                                <svg x-show="showPw" x-cloak viewBox="0 0 24 24"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                                            </button>
                                        </div>
                                        @error('current_password')
                                            <p class="jlc-field-error">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <div class="jlc-form-actions">
                                    <button type="submit" class="jlc-btn-primary">Save Profile</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- TAB 2: SECURITY & PASSWORD --}}
            <div x-show="tab === 'password'" x-cloak>
                <div class="jlc-form-shell">
                    <div class="jlc-form-card">
                        <div class="jlc-form-card-head">
                            <div>
                                <h2>Change Password</h2>
                                <p>Use a strong password with at least 10 characters, uppercase, lowercase, and numbers.</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('password.update') }}" class="jlc-form-body"
                            x-data="{ s1: false, s2: false, s3: false }">
                            @csrf
                            @method('PUT')

                            <div class="jlc-form-stack">
                                <div class="jlc-field">
                                    <label for="pw_current" class="jlc-field-label">
                                        <span>Current Password <span class="is-req">*</span></span>
                                    </label>
                                    <div class="jlc-pw-wrap">
                                        <input id="pw_current" class="jlc-control"
                                            :type="s1 ? 'text' : 'password'"
                                            name="current_password" autocomplete="current-password"
                                            placeholder="Enter current password" required>
                                        <button type="button" class="jlc-pw-toggle" @click="s1 = !s1" aria-label="Toggle password">
                                            <svg x-show="!s1" viewBox="0 0 24 24"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <svg x-show="s1" x-cloak viewBox="0 0 24 24"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                                        </button>
                                    </div>
                                    @error('current_password', 'updatePassword')
                                        <p class="jlc-field-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="jlc-form-grid">
                                    <div class="jlc-field">
                                        <label for="pw_new" class="jlc-field-label">
                                            <span>New Password <span class="is-req">*</span></span>
                                        </label>
                                        <div class="jlc-pw-wrap">
                                            <input id="pw_new" class="jlc-control"
                                                :type="s2 ? 'text' : 'password'"
                                                name="password" autocomplete="new-password"
                                                placeholder="Enter new password" required>
                                            <button type="button" class="jlc-pw-toggle" @click="s2 = !s2" aria-label="Toggle password">
                                                <svg x-show="!s2" viewBox="0 0 24 24"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                                <svg x-show="s2" x-cloak viewBox="0 0 24 24"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                                            </button>
                                        </div>
                                        @error('password', 'updatePassword')
                                            <p class="jlc-field-error">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="jlc-field">
                                        <label for="pw_confirm" class="jlc-field-label">
                                            <span>Confirm New Password <span class="is-req">*</span></span>
                                        </label>
                                        <div class="jlc-pw-wrap">
                                            <input id="pw_confirm" class="jlc-control"
                                                :type="s3 ? 'text' : 'password'"
                                                name="password_confirmation" autocomplete="new-password"
                                                placeholder="Re-enter new password" required>
                                            <button type="button" class="jlc-pw-toggle" @click="s3 = !s3" aria-label="Toggle password">
                                                <svg x-show="!s3" viewBox="0 0 24 24"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                                <svg x-show="s3" x-cloak viewBox="0 0 24 24"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                                            </button>
                                        </div>
                                        @error('password_confirmation', 'updatePassword')
                                            <p class="jlc-field-error">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <div class="jlc-info-box">
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                                    <div>
                                        Updating your password automatically ends other active login sessions on other browsers or devices.
                                    </div>
                                </div>

                                <div class="jlc-form-actions">
                                    <button type="submit" class="jlc-btn-primary">Update Password</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            @if ($isOwner)
            {{-- TAB 3: DISCOUNTS & PROMOS --}}
            <div x-show="tab === 'discounts'" x-cloak>
                <div class="jlc-settings-split">
                    {{-- Add or Edit Discount Card --}}
                    <div class="jlc-form-card">
                        <div class="jlc-form-card-head">
                            <div>
                                <h2 x-text="editDiscountId ? 'Edit Discount' : 'Add Discount'"></h2>
                                <p>Active discounts appear as selectable buttons on POS checkout.</p>
                            </div>
                        </div>

                        <form method="POST"
                            :action="editDiscountId
                                ? '{{ url('/settings/discounts') }}/' + editDiscountId
                                : '{{ route('settings.discounts.store') }}'"
                            class="jlc-form-body">
                            @csrf
                            <input type="hidden" name="_edit_discount_id" :value="editDiscountId || ''">
                            <template x-if="editDiscountId">
                                <input type="hidden" name="_method" value="PATCH">
                            </template>

                            <div class="jlc-form-stack">
                                <div class="jlc-field">
                                    <label for="discount_name" class="jlc-field-label">
                                        <span>Discount Name <span class="is-req">*</span></span>
                                    </label>
                                    <input id="discount_name" name="discount_name" type="text" class="jlc-control"
                                        placeholder="e.g. Student Promo" maxlength="100"
                                        x-model="discountName" required>
                                    @error('discount_name', 'discount')
                                        <p class="jlc-field-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="jlc-field">
                                    <label for="discount_percentage" class="jlc-field-label">
                                        <span>Percentage Off (%) <span class="is-req">*</span></span>
                                    </label>
                                    <input id="discount_percentage" name="discount_percentage" type="number" class="jlc-control"
                                        min="0.01" max="100" step="0.01" placeholder="e.g. 15"
                                        x-model="discountPercentage" required>
                                    @error('discount_percentage', 'discount')
                                        <p class="jlc-field-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="jlc-form-actions">
                                    <button type="button" x-show="editDiscountId" @click="cancelEditDiscount()" class="jlc-btn-secondary">
                                        Cancel
                                    </button>
                                    <button type="submit" class="jlc-btn-primary"
                                        x-text="editDiscountId ? 'Update Discount' : 'Add Discount'"></button>
                                </div>
                            </div>
                        </form>
                    </div>

                    {{-- Discounts List --}}
                    <div class="jlc-form-card">
                        <div class="jlc-form-card-head">
                            <div>
                                <h2>Configured POS Discounts</h2>
                                <p>Toggle availability or adjust percentage rates.</p>
                            </div>
                            <span class="jlc-meta-chip">{{ $discounts->count() }} configured</span>
                        </div>

                        <div class="overflow-x-auto border-0 rounded-none">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Discount Name</th>
                                        <th>Rate</th>
                                        <th>Orders Used</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($discounts as $discount)
                                    <tr>
                                        <td class="font-semibold text-slate-900">{{ $discount->discount_name }}</td>
                                        <td>
                                            <span class="jlc-meta-chip">
                                                {{ rtrim(rtrim(number_format((float) $discount->discount_percentage, 2), '0'), '.') }}%
                                            </span>
                                        </td>
                                        <td>{{ $discount->orders_count }}</td>
                                        <td>
                                            <span @class(['jlc-status', 'is-active' => $discount->is_active])>
                                                {{ $discount->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap">
                                            <div class="inline-flex items-center gap-2">
                                                <button type="button" class="jlc-btn-secondary min-h-0 py-1 px-2.5 text-xs"
                                                    @click="startEditDiscount({
                                                        id: {{ $discount->discount_id }},
                                                        name: @js($discount->discount_name),
                                                        percentage: @js((string) $discount->discount_percentage)
                                                    })">
                                                    Edit
                                                </button>
                                                <form method="POST" action="{{ route('settings.discounts.status', $discount) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="jlc-btn-secondary min-h-0 py-1 px-2.5 text-xs">
                                                        {{ $discount->is_active ? 'Disable' : 'Enable' }}
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="p-8 text-center text-slate-500">No discounts configured yet.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 4: EXPENSE CATEGORIES --}}
            <div x-show="tab === 'expenses'" x-cloak>
                <div class="jlc-settings-split">
                    {{-- Add or Edit Expense Category --}}
                    <div class="jlc-form-card">
                        <div class="jlc-form-card-head">
                            <div>
                                <h2 x-text="editCategoryId ? 'Edit Expense Category' : 'Add Expense Category'"></h2>
                                <p>Organize operating cost groups used in Finance reporting.</p>
                            </div>
                        </div>

                        <form method="POST"
                            :action="editCategoryId
                                ? '{{ url('/settings/expense-categories') }}/' + editCategoryId
                                : '{{ route('settings.expense-categories.store') }}'"
                            class="jlc-form-body">
                            @csrf
                            <input type="hidden" name="_edit_category_id" :value="editCategoryId || ''">
                            <template x-if="editCategoryId">
                                <input type="hidden" name="_method" value="PATCH">
                            </template>

                            <div class="jlc-form-stack">
                                <div class="jlc-field">
                                    <label for="cat_name" class="jlc-field-label">
                                        <span>Category Name <span class="is-req">*</span></span>
                                    </label>
                                    <input id="cat_name" name="category_name" type="text" class="jlc-control"
                                        maxlength="100" placeholder="e.g. Equipment Repair"
                                        x-model="categoryName" required>
                                    @error('category_name', 'category')
                                        <p class="jlc-field-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="jlc-field">
                                    <label for="cat_desc" class="jlc-field-label">
                                        <span>Description</span>
                                        <span class="jlc-field-hint">Optional</span>
                                    </label>
                                    <textarea id="cat_desc" name="description" rows="3" class="jlc-control"
                                        maxlength="500" placeholder="Brief summary of expenses under this category..."
                                        x-model="categoryDescription"></textarea>
                                    @error('description', 'category')
                                        <p class="jlc-field-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="jlc-form-actions">
                                    <button type="button" x-show="editCategoryId" @click="cancelEditCategory()" class="jlc-btn-secondary">
                                        Cancel
                                    </button>
                                    <button type="submit" class="jlc-btn-primary"
                                        x-text="editCategoryId ? 'Update Category' : 'Add Category'"></button>
                                </div>
                            </div>
                        </form>
                    </div>

                    {{-- Expense Categories Table --}}
                    <div class="jlc-form-card">
                        <div class="jlc-form-card-head">
                            <div>
                                <h2>Configured Expense Categories</h2>
                                <p>Manage operating expense classifications such as utilities, rent, and payroll.</p>
                            </div>
                            <span class="jlc-meta-chip">{{ $expenseCategories->count() }} categories</span>
                        </div>

                        <div class="overflow-x-auto border-0 rounded-none">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Category Name</th>
                                        <th>Description</th>
                                        <th>Entries</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($expenseCategories as $cat)
                                    <tr>
                                        <td class="font-semibold text-slate-900">{{ $cat->category_name }}</td>
                                        <td class="text-slate-600">{{ $cat->description ?: '—' }}</td>
                                        <td>
                                            <span class="jlc-meta-chip">{{ $cat->expenses_count }}</span>
                                        </td>
                                        <td>
                                            <button type="button" class="jlc-btn-secondary min-h-0 py-1 px-2.5 text-xs"
                                                @click="startEditCategory({
                                                    id: {{ $cat->expense_category_id }},
                                                    name: @js($cat->category_name),
                                                    description: @js($cat->description)
                                                })">
                                                Edit
                                            </button>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="4" class="p-8 text-center text-slate-500">No expense categories configured yet.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 5: STORE & SYSTEM --}}
            <div x-show="tab === 'business'" x-cloak>
                <div class="jlc-form-stack">
                    <div class="jlc-form-card">
                        <div class="jlc-form-card-head">
                            <div>
                                <h2>Store &amp; Operational Preferences</h2>
                                <p>Configure store details, laundry load limits, and printable report information.</p>
                            </div>
                            <span class="jlc-meta-chip">Currency: PHP (₱)</span>
                        </div>

                        <form method="POST" action="{{ route('settings.business.update') }}" class="jlc-form-body">
                            @csrf
                            @method('PATCH')

                            <div class="jlc-form-stack">
                                <div class="jlc-form-grid">
                                    <div class="jlc-field">
                                        <label for="business_name" class="jlc-field-label">
                                            <span>Business Name <span class="is-req">*</span></span>
                                        </label>
                                        <input id="business_name" name="business_name" type="text" class="jlc-control"
                                            maxlength="150"
                                            value="{{ old('business_name', $businessSettings['business_name'] ?? "Junior's Laundry Cafe") }}" required>
                                    </div>

                                    <div class="jlc-field">
                                        <label for="business_phone" class="jlc-field-label">
                                            <span>Contact Number</span>
                                            <span class="jlc-field-hint">Optional · Digits only</span>
                                        </label>
                                        <input id="business_phone" name="business_phone" type="tel" inputmode="tel"
                                            class="jlc-control" maxlength="30"
                                            pattern="[0-9+\-\s()]{7,30}"
                                            title="Enter 7 to 30 digits (e.g. 0917 123 4567)"
                                            placeholder="e.g. 0917 123 4567"
                                            value="{{ old('business_phone', $businessSettings['business_phone'] ?? '') }}"
                                            x-on:input="$el.value = $el.value.replace(/[^0-9+\-\s()]/g, '')">
                                        @error('business_phone', 'business')
                                            <p class="jlc-field-error">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="jlc-field is-full">
                                        <label for="business_address" class="jlc-field-label">
                                            <span>Business Address</span>
                                            <span class="jlc-field-hint">Shown on printable reports</span>
                                        </label>
                                        <input id="business_address" name="business_address" type="text" class="jlc-control"
                                            maxlength="300" placeholder="Street, Barangay, City"
                                            value="{{ old('business_address', $businessSettings['business_address'] ?? '') }}">
                                    </div>

                                    <div class="jlc-field">
                                        <label for="laundry_max_kg_per_load" class="jlc-field-label">
                                            <span>Standard Load Weight Limit (kg) <span class="is-req">*</span></span>
                                        </label>
                                        <input id="laundry_max_kg_per_load" name="laundry_max_kg_per_load" type="number"
                                            class="jlc-control" min="1" max="50" step="0.5"
                                            value="{{ old('laundry_max_kg_per_load', $businessSettings['laundry_max_kg_per_load'] ?? '8') }}" required>
                                        <p class="jlc-field-hint">Maximum kg per load before adding another load (standard load: 4–8 kg; default max: 8 kg).</p>
                                    </div>

                                    <div class="jlc-field">
                                        <label for="receipt_footer" class="jlc-field-label">
                                            <span>Receipt / Stub Note</span>
                                            <span class="jlc-field-hint">Optional</span>
                                        </label>
                                        <input id="receipt_footer" name="receipt_footer" type="text" class="jlc-control"
                                            maxlength="300"
                                            value="{{ old('receipt_footer', $businessSettings['receipt_footer'] ?? '') }}">
                                    </div>
                                </div>

                                <div class="jlc-info-box">
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                                    <div>
                                        <strong>Accepted Payment Channels:</strong> Cash and Digital Payments (GCash, Maya &amp; e-wallets). Bank Transfer is disabled across POS and Finance reporting.
                                    </div>
                                </div>

                                <div class="jlc-form-actions">
                                    <button type="submit" class="jlc-btn-primary">Save Store Settings</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    {{-- Quick Management Modules --}}
                    <div class="jlc-shortcut-grid">
                        <a href="{{ route('users.index') }}" class="jlc-shortcut-card">
                            <strong>Staff &amp; Role Access</strong>
                            <span>Add team members, reset passwords, or archive accounts.</span>
                        </a>
                        <a href="{{ route('inventory.laundry-services.index') }}" class="jlc-shortcut-card">
                            <strong>Laundry Services &amp; Pricing</strong>
                            <span>Configure Drop Off, Self Service, and add-on service rates.</span>
                        </a>
                        <a href="{{ route('inventory.menu-items.index') }}" class="jlc-shortcut-card">
                            <strong>Café Menu &amp; Products</strong>
                            <span>Manage categories, drink variants, recipes, and modifiers.</span>
                        </a>
                    </div>
                </div>
            </div>
            @endif

        </div>
    </div>
</x-app-layout>
