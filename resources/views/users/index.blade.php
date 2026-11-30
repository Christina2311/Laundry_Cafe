<x-app-layout>
    <x-slot name="header">
        <h1>User Management</h1>
        <p>Select a user to view their details, update their position, or archive their account.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-users">
            <div class="jlc-top-actions">
                <a href="{{ route('users.create') }}"
                    class="jlc-add">
                    + Add New User
                </a>
            </div>

            {{-- Active accounts per position --}}
            <div class="jlc-role-cards">
                @foreach ($roles as $role)
                <article class="jlc-role-card">
                    <h2>{{ $role->role_name }}</h2>
                    <strong>{{ $roleCounts->get($role->role_id, 0) }}</strong>
                </article>
                @endforeach
            </div>

            {{-- Search and Filters --}}
            <form method="GET"
                action="{{ route('users.index') }}"
                class="mb-6 flex flex-wrap items-center gap-3">

                <label class="jlc-user-search">
                    <input type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Search name or email"
                        aria-label="Search name or email">
                    <svg class="jlc-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4" /></svg>
                </label>

                <select name="role_id" aria-label="Position"
                    class="rounded-md border-gray-300">

                    <option value="">All Positions</option>

                    @foreach ($roles as $role)
                    <option value="{{ $role->role_id }}"
                        @selected(request('role_id')==$role->role_id)>
                        {{ $role->role_name }}
                    </option>
                    @endforeach
                </select>

                <select name="status" aria-label="Status"
                    class="rounded-md border-gray-300">

                    <option value="">All Status</option>

                    <option value="1"
                        @selected(request('status')==='1' )>
                        Active
                    </option>

                    <option value="0"
                        @selected(request('status')==='0' )>
                        Inactive
                    </option>
                </select>

                <x-primary-button>
                    Filter
                </x-primary-button>

                <a href="{{ route('users.index') }}"
                    class="text-sm text-gray-600 hover:underline">
                    Reset
                </a>
            </form>

            {{-- User Table --}}
            <section class="jlc-table-card">
                <header>
                    <h2>User Management</h2>
                    <p>Manage system users, positions, and account status.</p>
                </header>

                <div class="jlc-table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Position</th>
                                <th>Status</th>
                                <th class="jlc-actions-cell">Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($users as $user)
                            <tr>
                                <td>
                                    <a href="{{ route('users.edit', $user) }}" class="jlc-user-link">{{ $user->name }}</a>

                                    @if (auth()->id() === $user->id)
                                    <span class="text-xs text-gray-500">(You)</span>
                                    @endif
                                </td>

                                <td>{{ $user->email }}</td>

                                <td>{{ $user->role?->role_name ?? 'Unassigned' }}</td>

                                <td>
                                    <span @class(['jlc-status', 'is-active' => $user->is_active])>
                                        {{ $user->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>

                                <td class="jlc-actions-cell">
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
                                <td colspan="5" class="jlc-table-empty">No users found.</td>
                            </tr>
                            @endforelse

                            {{-- Blank rows keep the table the same height --}}
                            @for ($i = max($users->count(), 1); $i < $users->perPage(); $i++)
                            <tr><td colspan="5"></td></tr>
                            @endfor
                        </tbody>
                    </table>
                </div>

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
            </section>
        </div>
    </div>

    @push('alerts')
        @if (session('success'))
            <x-alert type="success" title="Success" :message="session('success')" />
        @endif

        @if ($errors->any())
            <x-alert type="error" title="Action not completed" :message="$errors->first()" :timeout="0" />
        @endif
    @endpush
</x-app-layout>
