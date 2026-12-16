@extends('layouts.admin')

@section('title', 'Staff Accountability')

@section('content')
    <div class="page-heading accountability-heading">
        <div>
            <span class="eyebrow">SYSTEM ADMINISTRATION</span>
            <h1>Staff Accountability</h1>
            <p class="muted">Monitor system access, account activity, staff assignments, and field workload.</p>
        </div>
        <a class="button secondary" href="{{ route('admin.users.index') }}">← User Management</a>
    </div>

    <section class="accountability-kpis">
        <article><small>ACTIVE ACCOUNTS</small><strong>{{ number_format($activeAccounts) }}</strong><span>Currently enabled staff accounts</span></article>
        <article><small>SUCCESSFUL LOGINS · 30 DAYS</small><strong>{{ number_format($successfulLogins30d) }}</strong><span>Web and mobile sign-ins</span></article>
        <article><small>FAILED LOGINS · 30 DAYS</small><strong>{{ number_format($failedLogins30d) }}</strong><span>Rejected authentication attempts</span></article>
        <article><small>NEVER LOGGED IN</small><strong>{{ number_format($neverLoggedIn) }}</strong><span>Accounts with no recorded successful sign-in</span></article>
    </section>

    <section class="accountability-section">
        <div class="accountability-section-heading">
            <div><h2>Staff access overview</h2><p class="muted">Last successful login and account status for each staff member.</p></div>
        </div>
        <div class="card table-card">
            <div class="table-wrap">
                <table class="accountability-table">
                    <thead><tr><th>Staff member</th><th>Role</th><th>Status</th><th>Last login</th><th>Channel</th><th>Field responsibilities</th></tr></thead>
                    <tbody>
                    @foreach ($users as $staff)
                        <tr>
                            <td><strong>{{ $staff->name }}</strong><small>{{ $staff->email }}</small></td>
                            <td>{{ str($staff->role)->replace('_', ' ')->title() }}</td>
                            <td><span class="user-status-pill {{ $staff->is_active ? 'active' : 'inactive' }}">{{ $staff->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td>{{ $staff->last_login_at ? \App\Support\PhilippineDate::dateTime($staff->last_login_at) : 'Never' }}</td>
                            <td>{{ $staff->last_login_channel ? strtoupper($staff->last_login_channel) : '—' }}</td>
                            <td><small>{{ $staff->field_setups_count }} owned · {{ $staff->assigned_field_setups_count }} assigned · {{ $staff->supervised_field_setups_count }} supervised</small></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="accountability-mobile-list">
                @foreach ($users as $staff)
                    <article class="accountability-mobile-card">
                        <div class="accountability-mobile-card-head"><div><strong>{{ $staff->name }}</strong><small>{{ $staff->email }}</small></div><span class="user-status-pill {{ $staff->is_active ? 'active' : 'inactive' }}">{{ $staff->is_active ? 'Active' : 'Inactive' }}</span></div>
                        <div class="accountability-mobile-meta"><span>{{ str($staff->role)->replace('_', ' ')->title() }}</span><span>{{ $staff->last_login_channel ? strtoupper($staff->last_login_channel) : 'No channel yet' }}</span></div>
                        <div class="accountability-mobile-detail"><span>Last successful login</span><strong>{{ $staff->last_login_at ? \App\Support\PhilippineDate::dateTime($staff->last_login_at) : 'Never logged in' }}</strong></div>
                        <div class="accountability-mobile-responsibilities"><span>{{ $staff->field_setups_count }} owned</span><span>{{ $staff->assigned_field_setups_count }} assigned</span><span>{{ $staff->supervised_field_setups_count }} supervised</span></div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="accountability-section">
        <div class="accountability-section-heading">
            <div><h2>Staff workload summary</h2><p class="muted">Field counts and outstanding activities are attributed to each responsibility. A field can appear in more than one responsibility column.</p></div>
        </div>
        <form class="card accountability-filters" method="get" action="{{ route('admin.users.accountability') }}">
            @foreach (['user_id', 'channel', 'event', 'from', 'to'] as $preservedFilter)
                @if (!empty($filters[$preservedFilter]))<input type="hidden" name="{{ $preservedFilter }}" value="{{ $filters[$preservedFilter] }}">@endif
            @endforeach
            <label>Season
                <select name="season">
                    <option value="">All seasons</option>
                    <option value="Dry" @selected(($filters['season'] ?? '') === 'Dry')>Dry</option>
                    <option value="Wet" @selected(($filters['season'] ?? '') === 'Wet')>Wet</option>
                </select>
            </label>
            <label>Season year
                <input type="number" name="season_year" min="2000" max="2200" value="{{ $filters['season_year'] ?? '' }}" placeholder="All years">
            </label>
            <button type="submit">Apply workload filter</button>
            <a class="button secondary" href="{{ route('admin.users.accountability') }}">Clear</a>
        </form>
        <div class="card table-card">
            <div class="table-wrap">
                <table class="accountability-table">
                    <thead><tr><th>Staff member</th><th>Owned</th><th>Field worker</th><th>Supervisor</th><th>Outstanding activities</th><th>Overdue activities</th></tr></thead>
                    <tbody>
                    @forelse ($workloadRows as $row)
                        <tr>
                            <td><strong>{{ $row['user']->name }}</strong><small>{{ str($row['user']->role)->replace('_', ' ')->title() }} · {{ $row['user']->is_active ? 'Active' : 'Inactive' }}</small></td>
                            <td>{{ number_format($row['owned']) }}</td>
                            <td>{{ number_format($row['assigned']) }}</td>
                            <td>{{ number_format($row['supervised']) }}</td>
                            <td>{{ number_format($row['pending']) }}</td>
                            <td><span class="{{ $row['overdue'] > 0 ? 'accountability-overdue' : '' }}">{{ number_format($row['overdue']) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">No staff workload data is available.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="accountability-mobile-list">
                @forelse ($workloadRows as $row)
                    <article class="accountability-mobile-card">
                        <div class="accountability-mobile-card-head"><div><strong>{{ $row['user']->name }}</strong><small>{{ str($row['user']->role)->replace('_', ' ')->title() }} · {{ $row['user']->is_active ? 'Active' : 'Inactive' }}</small></div><span class="accountability-unique-fields">{{ number_format($row['unique_fields']) }} fields</span></div>
                        <div class="accountability-workload-grid">
                            <div><strong>{{ number_format($row['owned']) }}</strong><span>Owned</span></div>
                            <div><strong>{{ number_format($row['assigned']) }}</strong><span>Field worker</span></div>
                            <div><strong>{{ number_format($row['supervised']) }}</strong><span>Supervisor</span></div>
                            <div><strong>{{ number_format($row['pending']) }}</strong><span>Outstanding</span></div>
                            <div><strong class="{{ $row['overdue'] > 0 ? 'accountability-overdue' : '' }}">{{ number_format($row['overdue']) }}</strong><span>Overdue</span></div>
                        </div>
                    </article>
                @empty
                    <p class="accountability-note">No staff workload data is available.</p>
                @endforelse
            </div>
            <p class="accountability-note">Total field setups in the selected workload scope: {{ number_format($totalFields) }}. Outstanding activity totals are responsibility-weighted; the same activity may be attributed to its owner, assigned worker, and supervisor.</p>
        </div>
    </section>

    <section class="accountability-section">
        <div class="accountability-section-heading">
            <div><h2>Account and login activity</h2><p class="muted">Successful and failed sign-ins, sign-outs, account changes, and staff assignment changes.</p></div>
        </div>
        <form class="card accountability-filters" method="get" action="{{ route('admin.users.accountability') }}">
            @foreach (['season', 'season_year'] as $preservedFilter)
                @if (!empty($filters[$preservedFilter]))<input type="hidden" name="{{ $preservedFilter }}" value="{{ $filters[$preservedFilter] }}">@endif
            @endforeach
            <label>Staff account
                <select name="user_id">
                    <option value="">All staff</option>
                    @foreach ($users as $staff)
                        <option value="{{ $staff->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $staff->id)>{{ $staff->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Channel
                <select name="channel">
                    <option value="">All channels</option>
                    <option value="web" @selected(($filters['channel'] ?? '') === 'web')>Web</option>
                    <option value="api" @selected(($filters['channel'] ?? '') === 'api')>Mobile app</option>
                </select>
            </label>
            <label>Event
                <select name="event">
                    <option value="">All events</option>
                    <option value="login" @selected(($filters['event'] ?? '') === 'login')>Successful login</option>
                    <option value="logout" @selected(($filters['event'] ?? '') === 'logout')>Logout</option>
                    <option value="failed" @selected(($filters['event'] ?? '') === 'failed')>Failed login</option>
                    <option value="account" @selected(($filters['event'] ?? '') === 'account')>Account changes</option>
                    <option value="assignment" @selected(($filters['event'] ?? '') === 'assignment')>Field assignments</option>
                </select>
            </label>
            <label>From <input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
            <label>To <input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
            <button type="submit">Apply activity filters</button>
            <a class="button secondary" href="{{ route('admin.users.accountability') }}">Clear</a>
        </form>
        <div class="card table-card">
            <div class="table-wrap">
                <table class="accountability-table">
                    <thead><tr><th>Date and time</th><th>Staff / actor</th><th>Event</th><th>Description</th><th>Channel</th><th>IP address</th></tr></thead>
                    <tbody>
                    @forelse ($events as $event)
                        <tr>
                            <td>{{ \App\Support\PhilippineDate::dateTimeSeconds($event->created_at) }}</td>
                            <td><strong>{{ $event->actor_name ?? ($event->metadata['attempted_email'] ?? 'Unknown / unauthenticated') }}</strong><small>{{ $event->actor_email ?? '' }}</small></td>
                            <td><span class="accountability-event">{{ str($event->action)->replace(['auth.', 'user.', 'field.'], '')->replace(['_', '.'], ' ')->title() }}</span></td>
                            <td>{{ $event->description }}</td>
                            <td>{{ strtoupper($event->metadata['channel'] ?? '—') }}</td>
                            <td>{{ $event->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">No activity matches the selected filters.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="accountability-mobile-list">
                @forelse ($events as $event)
                    <article class="accountability-mobile-card accountability-event-card">
                        <div class="accountability-mobile-card-head"><strong>{{ $event->actor_name ?? ($event->metadata['attempted_email'] ?? 'Unknown / unauthenticated') }}</strong><span class="accountability-event">{{ str($event->action)->replace(['auth.', 'user.', 'field.'], '')->replace(['_', '.'], ' ')->title() }}</span></div>
                        <div class="accountability-mobile-meta"><span>{{ strtoupper($event->metadata['channel'] ?? '—') }}</span><span>{{ $event->ip_address ?? 'IP unavailable' }}</span></div>
                        <div class="accountability-mobile-detail"><span>Date and time (Philippine Time)</span><strong>{{ \App\Support\PhilippineDate::dateTimeSeconds($event->created_at) }}</strong></div>
                        <p>{{ $event->description }}</p>
                        @if ($event->actor_email)<small>{{ $event->actor_email }}</small>@endif
                    </article>
                @empty
                    <p class="accountability-note">No activity matches the selected filters.</p>
                @endforelse
            </div>
            <div class="accountability-pagination">{{ $events->links() }}</div>
        </div>
    </section>
@endsection
