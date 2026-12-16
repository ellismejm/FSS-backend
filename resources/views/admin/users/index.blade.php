@extends('layouts.admin')

@section('title', 'User Management')

@section('content')
    @php
        $roleLabels = [
            'super_admin' => 'Super Admin',
            'division_head' => 'Division Head',
            'permanent' => 'Permanent',
            'cos' => 'COS',
            'job_order' => 'Job Order',
        ];
        $roleDescriptions = [
            'super_admin' => 'Full system administration and account management',
            'division_head' => 'Division-level oversight and field supervision',
            'permanent' => 'Regular staff with operational management access',
            'cos' => 'Contract of Service staff with operational access',
            'job_order' => 'Field worker access for assigned field setups',
        ];
    @endphp

    <div class="page-heading user-management-heading">
        <div>
            <span class="eyebrow">SYSTEM ADMINISTRATION</span>
            <h1>User Management</h1>
            <p class="muted">Manage staff accounts, role assignments, and field responsibilities.</p>
        </div>
        <div class="user-heading-actions"><a class="button secondary" href="{{ route('admin.users.accountability') }}">Staff Accountability</a><a class="button" href="{{ route('admin.users.create') }}">＋ Add user</a></div>
    </div>

    <section class="user-role-overview" aria-label="User account totals">
        <a class="user-total-card {{ empty($filters['role']) ? 'selected' : '' }}" href="{{ route('admin.users.index', request()->except('role', 'page')) }}">
            <span>Total accounts</span><strong>{{ number_format($totalUsers) }}</strong><small>{{ number_format($statusCounts[1] ?? 0) }} active · {{ number_format($statusCounts[0] ?? 0) }} inactive</small>
        </a>
        @foreach ($roleLabels as $role => $label)
            <a class="user-total-card {{ ($filters['role'] ?? '') === $role ? 'selected' : '' }}" href="{{ route('admin.users.index', array_merge(request()->except('page'), ['role' => $role])) }}">
                <span>{{ $label }}</span><strong>{{ number_format($roleCounts[$role] ?? 0) }}</strong><small>{{ $roleDescriptions[$role] }}</small>
            </a>
        @endforeach
    </section>

    <form class="card user-filter-bar" method="get" action="{{ route('admin.users.index') }}">
        <label class="user-search-label">Search accounts
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search by name or email">
        </label>
        <label>Account status
            <select name="status">
                <option value="">All statuses</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
            </select>
        </label>
        <label>Filter by division
            <select name="division_id"><option value="">All divisions</option>@foreach ($divisions as $division)<option value="{{ $division->id }}" @selected((string) ($filters['division_id'] ?? '') === (string) $division->id)>{{ $division->name }}</option>@endforeach</select>
        </label>
        <label>Filter by role
            <select name="role">
                <option value="">All roles</option>
                @foreach ($roleLabels as $role => $label)
                    <option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <div class="user-filter-actions">
            <button type="submit">Apply filters</button>
            <a class="button secondary" href="{{ route('admin.users.index') }}">Clear</a>
        </div>
    </form>

    <section class="card table-card user-table-card">
        <div class="user-table-heading">
            <div><h2>Staff accounts</h2><p class="muted">{{ $users->total() }} matching accounts · Select a role card above to filter quickly</p></div>
        </div>
        <div class="table-wrap">
            <table class="user-management-table">
                <thead><tr><th>Staff member</th><th>Role, division and status</th><th>Field responsibilities</th><th>Last login</th><th>Account created</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>
                            <strong>{{ $user->name }}</strong>
                            @if (auth()->user()->is($user)) <span class="user-you-badge">You</span> @endif
                            <small>{{ $user->email }}</small>
                        </td>
                        <td>
                            <span class="user-role-badge role-{{ $user->role }}">{{ $roleLabels[$user->role] ?? str($user->role)->replace('_', ' ')->title() }}</span>
                            <small>{{ $user->division?->name ?? 'No division assigned' }}</small>
                            <small><span class="user-status-pill {{ $user->is_active ? 'active' : 'inactive' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span> · {{ $roleDescriptions[$user->role] ?? '' }}</small>
                            @if (!$user->is_active && $user->deactivated_at)<small>Deactivated {{ \App\Support\PhilippineDate::shortDate($user->deactivated_at) }}</small>@endif
                        </td>
                        <td>
                            <div class="user-field-counts">
                                <span><strong>{{ $user->assigned_field_setups_count }}</strong> assigned</span>
                                <span><strong>{{ $user->field_setups_count }}</strong> created</span>
                                <span><strong>{{ $user->supervised_field_setups_count }}</strong> supervised</span>
                            </div>
                        </td>
                        <td>{{ $user->last_login_at ? \App\Support\PhilippineDate::dateTime($user->last_login_at) : 'Never logged in' }}<small>{{ $user->last_login_channel ? strtoupper($user->last_login_channel) : '—' }}</small></td>
                        <td>{{ \App\Support\PhilippineDate::shortDate($user->created_at) }}<small>Updated {{ $user->updated_at?->diffForHumans() }}</small></td>
                        <td>
                            <div class="table-actions">
                                <a class="button" href="{{ route('admin.users.edit', $user) }}">Manage</a>
                                @if (! auth()->user()->is($user))
                                    <form method="post" action="{{ route('admin.users.status', $user) }}" onsubmit="return confirm('{{ $user->is_active ? 'Deactivate' : 'Activate' }} {{ addslashes($user->name) }}?')">
                                        @csrf
                                        <button class="{{ $user->is_active ? 'secondary' : '' }}" type="submit">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                                    </form>
                                    <form method="post" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Permanently delete {{ addslashes($user->name) }}? This is only allowed when no field records or assignments remain.')">
                                        @csrf @method('DELETE')<button class="danger" type="submit">Delete</button>
                                    </form>
                                @else
                                    <span class="muted user-current-account">Current account</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty-state" colspan="6">No accounts match your search. Try clearing the filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="user-mobile-directory" aria-label="Staff account cards">
            @forelse ($users as $user)
                <article class="user-mobile-card">
                    <div class="user-mobile-card-top">
                        <div class="user-mobile-identity"><strong>{{ $user->name }}</strong><span>{{ $user->email }}</span></div>
                        <span class="user-status-pill {{ $user->is_active ? 'active' : 'inactive' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                    <div class="user-mobile-meta">
                        <span class="user-role-badge role-{{ $user->role }}">{{ $roleLabels[$user->role] ?? str($user->role)->replace('_', ' ')->title() }}</span>
                        <span>{{ $user->division?->name ?? 'No division assigned' }}</span>
                    </div>
                    <div class="user-mobile-stats">
                        <div><strong>{{ $user->assigned_field_setups_count }}</strong><span>Assigned</span></div>
                        <div><strong>{{ $user->field_setups_count }}</strong><span>Created</span></div>
                        <div><strong>{{ $user->supervised_field_setups_count }}</strong><span>Supervised</span></div>
                    </div>
                    <div class="user-mobile-login"><span>Last login</span><strong>{{ $user->last_login_at ? \App\Support\PhilippineDate::dateTime($user->last_login_at) : 'Never logged in' }}</strong></div>
                    <div class="user-mobile-actions">
                        <a class="button" href="{{ route('admin.users.edit', $user) }}">Manage account</a>
                        @if (! auth()->user()->is($user))
                            <form method="post" action="{{ route('admin.users.status', $user) }}" onsubmit="return confirm('{{ $user->is_active ? 'Deactivate' : 'Activate' }} {{ addslashes($user->name) }}?')">@csrf
                                <button class="secondary" type="submit">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </form>
                        @else
                            <span class="muted">Current account</span>
                        @endif
                    </div>
                </article>
            @empty
                <div class="card user-mobile-empty">No accounts match your search. Try clearing the filters.</div>
            @endforelse
        </div>
    </section>
    {{ $users->links() }}

    <section class="user-role-reference">
        <h2>Role access reference</h2>
        <div class="user-role-reference-grid">
            @foreach ($roleLabels as $role => $label)
                <article><strong>{{ $label }}</strong><p>{{ $roleDescriptions[$role] }}</p></article>
            @endforeach
        </div>
        <p class="muted">Role descriptions are a guide. Actual permissions are enforced by the application and its access policies.</p>
    </section>
@endsection
