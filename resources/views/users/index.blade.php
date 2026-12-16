<x-app-layout>
    <x-slot name="header">
        <h1>User Management</h1>
        <p>Manage team accounts, positions, and system access.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-users">
            <div class="jlc-top-actions">
                <a href="{{ route('users.create') }}" class="jlc-add">
                    + Add New User
                </a>
            </div>

            {{-- Active accounts per position --}}
            @php
                $roleTones = ['is-blue', 'is-emerald', 'is-amber', 'is-rose'];
            @endphp
            <div class="jlc-role-grid">
                @foreach ($roles as $idx => $role)
                    @php
                        $isRoleActive = (string) request('role_id') === (string) $role->role_id;
                        $tone = $roleTones[$idx % count($roleTones)];
                        $roleUrl = $isRoleActive
                            ? route('users.index')
                            : route('users.index', ['role_id' => $role->role_id]);
                    @endphp
                    <a href="{{ $roleUrl }}"
                        class="jlc-kpi-link {{ $isRoleActive ? 'is-active-kpi' : '' }}">
                        <article class="jlc-kpi-card {{ $tone }}">
                            <div class="jlc-kpi-head">
                                <div>
                                    <span class="jlc-kpi-label">{{ $role->role_name }}</span>
                                    <p class="jlc-kpi-sub">Active accounts</p>
                                </div>
                                <span class="jlc-kpi-icon">
                                    <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                </span>
                            </div>
                            <strong class="jlc-kpi-value">{{ $roleCounts->get($role->role_id, 0) }}</strong>
                            <span class="jlc-kpi-meta">
                                {{ $isRoleActive ? 'Showing this position · Click to clear' : 'Click to filter by position' }}
                            </span>
                        </article>
                    </a>
                @endforeach
            </div>

            {{-- Search and Filters --}}
            <form method="GET"
                action="{{ route('users.index') }}"
                class="jlc-user-filters mb-5">

                <label class="jlc-user-search">
                    <input type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Search name or email..."
                        aria-label="Search name or email">
                    <svg class="jlc-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4" /></svg>
                </label>

                <select name="role_id" aria-label="Position" class="jlc-control w-auto">
                    <option value="">All Positions</option>
                    @foreach ($roles as $role)
                    <option value="{{ $role->role_id }}"
                        @selected(request('role_id') == $role->role_id)>
                        {{ $role->role_name }}
                    </option>
                    @endforeach
                </select>

                <select name="status" aria-label="Status" class="jlc-control w-auto">
                    <option value="">All Status</option>
                    <option value="1" @selected(request('status') === '1')>Active</option>
                    <option value="0" @selected(request('status') === '0')>Inactive</option>
                </select>

                <button type="submit">Filter</button>

                <a href="{{ route('users.index') }}">Reset</a>
            </form>

            {{-- User Table --}}
            <div class="overflow-x-auto">
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Position</th>
                            <th>Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($users as $user)
                            @php
                                $initials = collect(explode(' ', trim($user->name)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
                                    ->implode('');
                            @endphp
                            <tr>
                                <td>
                                    <div class="jlc-user-cell">
                                        <span class="jlc-user-avatar {{ $user->is_active ? 'is-active' : '' }}">
                                            {{ $initials ?: 'U' }}
                                        </span>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('users.edit', $user) }}" class="jlc-user-link text-slate-900">
                                                {{ $user->name }}
                                            </a>
                                            @if (auth()->id() === $user->id)
                                            <span class="jlc-you-badge">You</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="text-slate-600">{{ $user->email }}</td>

                                <td>
                                    <span class="jlc-meta-chip">
                                        {{ $user->role?->role_name ?? 'Unassigned' }}
                                    </span>
                                </td>

                                <td>
                                    <span @class(['jlc-status', 'is-active' => $user->is_active])>
                                        {{ $user->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>

                                <td class="text-center">
                                    <div class="jlc-actions">
                                        <a href="{{ route('users.edit', $user) }}" class="jlc-icon-button"
                                            title="Edit" aria-label="Edit {{ $user->name }}">
                                            <svg class="jlc-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M11 5H5v14h14v-6M17 3l4 4-9 9H8v-4z" /></svg>
                                        </a>

                                        <x-archive-button
                                            :action="route('users.update-status', $user)"
                                            :active="(bool) $user->is_active"
                                            :name="$user->name"
                                            :note="$user->is_active ? 'This account can no longer use the system.' : 'This account can use the system again.'"
                                            :blocked="auth()->id() === $user->id ? 'You cannot archive your own account.' : null" />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-8 text-center text-slate-500">
                                    No users found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                <x-dashboard.pager :paginator="$users">
                    <span class="jlc-pages">
                        @foreach ($users->onEachSide(1)->linkCollection()->slice(1, -1) as $link)
                            @if ($link['url'])
                                <a href="{{ $link['url'] }}" @class(['is-current' => $link['active']])>{{ $link['label'] }}</a>
                            @else
                                <span>&hellip;</span>
                            @endif
                        @endforeach
                    </span>
                </x-dashboard.pager>
            </div>
        </div>
    </div>

    @push('alerts')
        @if (session('success'))
            <x-alert type="success" title="Success" :message="session('success')" />
        @endif

        @if ($errors->any())
            <x-alert type="error" title="Action not completed" :message="$errors->first()" :timeout="3000" />
        @endif
    @endpush
</x-app-layout>
