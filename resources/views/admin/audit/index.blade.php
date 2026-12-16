@extends('layouts.admin')

@section('title', 'Audit Logs')

@section('content')
<div class="audit-page">
    <header class="audit-page-header">
        <div class="audit-page-intro">
            <span class="audit-kicker">SYSTEM MONITORING</span>
            <h1>Audit Logs</h1>
            <p>Track administrative actions, account activity, and changes made across the Field Setup Scheduler.</p>
        </div>
        <div class="audit-page-actions">
            <a class="button secondary" href="{{ route('admin.audit.index') }}">Reset filters</a>
            <a class="button" href="{{ route('admin.audit.export', request()->query()) }}">↓ Export CSV</a>
        </div>
    </header>

    <section class="audit-overview" aria-label="Audit overview">
        <article class="audit-metric">
            <span class="audit-metric-icon">▤</span>
            <div><p>Matching events</p><strong>{{ number_format($totalMatching) }}</strong><small>Current filter results</small></div>
        </article>
        <article class="audit-metric">
            <span class="audit-metric-icon">◷</span>
            <div><p>Recorded today</p><strong>{{ number_format($todayCount) }}</strong><small>Philippine calendar day</small></div>
        </article>
        <article class="audit-metric">
            <span class="audit-metric-icon">↗</span>
            <div><p>Last 7 days</p><strong>{{ number_format($weekCount) }}</strong><small>Rolling seven-day period</small></div>
        </article>
        <article class="audit-metric audit-metric-alert">
            <span class="audit-metric-icon">!</span>
            <div><p>Failed sign-ins</p><strong>{{ number_format($failedLogins) }}</strong><small>Web and mobile · last 7 days</small></div>
        </article>
    </section>

    <section class="card audit-filter-panel">
        <div class="audit-panel-heading">
            <div><span class="audit-section-kicker">SEARCH & FILTER</span><h2>Find an event</h2><p>Use one or more filters to narrow down the audit records.</p></div>
            <span class="audit-match-pill">{{ number_format($totalMatching) }} matching records</span>
        </div>
        <form method="get" action="{{ route('admin.audit.index') }}" class="audit-filter-form">
            <label class="audit-search-control">Search
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search name, email, record ID or description">
            </label>
            <label>Category
                <select name="category"><option value="">All categories</option>@foreach (['authentication'=>'Authentication','fields'=>'Field management','schedules'=>'Schedule templates','users'=>'User management','divisions'=>'Division management','database'=>'Database'] as $key=>$label)<option value="{{ $key }}" @selected(($filters['category'] ?? '')===$key)>{{ $label }}</option>@endforeach</select>
            </label>
            <label>Action
                <select name="action"><option value="">All actions</option>@foreach ($actions as $action)<option value="{{ $action }}" @selected(($filters['action'] ?? '')===$action)>{{ str($action)->replace('.',' · ')->replace('_',' ')->title() }}</option>@endforeach</select>
            </label>
            <label>Record type
                <select name="subject_type"><option value="">All record types</option>@foreach ($subjectTypes as $type)<option value="{{ $type }}" @selected(($filters['subject_type'] ?? '')===$type)>{{ str($type)->replace('_',' ')->title() }}</option>@endforeach</select>
            </label>
            <label>Performed by
                <input type="search" name="actor" value="{{ $filters['actor'] ?? '' }}" placeholder="Staff name or email">
            </label>
            <label>From date
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
            </label>
            <label>To date
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
            </label>
            <label>Rows per page
                <select name="per_page"><option value="30" @selected(($filters['per_page'] ?? '30')=='30')>30 rows</option><option value="50" @selected(($filters['per_page'] ?? '')=='50')>50 rows</option><option value="100" @selected(($filters['per_page'] ?? '')=='100')>100 rows</option></select>
            </label>
            <div class="audit-filter-buttons"><button type="submit">Apply filters</button><a class="button secondary" href="{{ route('admin.audit.index') }}">Clear all</a></div>
        </form>
    </section>

    <section class="card audit-records-panel">
        <div class="audit-records-heading">
            <div><span class="audit-section-kicker">SYSTEM ACTIVITY</span><h2>Audit trail</h2><p>Newest records first · Times shown in Asia/Manila (UTC+8)</p></div>
            <span class="audit-readonly-label"><span></span> Read-only records</span>
        </div>
        <div class="audit-table-scroll">
            <table class="audit-records-table">
                <thead><tr><th>Event</th><th>Performed by</th><th>Affected record</th><th>Source / IP</th><th>Date & time</th><th>Details</th></tr></thead>
                <tbody>
                @forelse ($logs as $log)
                    @php
                        $category = match(true) {
                            str_starts_with($log->action,'auth.') => 'Authentication',
                            str_starts_with($log->action,'field.') => 'Field management',
                            str_starts_with($log->action,'schedule.') => 'Schedule templates',
                            str_starts_with($log->action,'user.') => 'User management',
                            str_starts_with($log->action,'division.') => 'Division management',
                            str_starts_with($log->action,'database.') => 'Database',
                            default => 'Other',
                        };
                        $channel = data_get($log->metadata, 'channel', '');
                    @endphp
                    <tr>
                        <td data-label="Event"><span class="audit-event-category">{{ $category }}</span><strong class="audit-event-name">{{ str($log->action)->replace('.',' · ')->replace('_',' ')->title() }}</strong></td>
                        <td data-label="Performed by"><strong>{{ $log->actor_name ?? 'System / unknown' }}</strong><small>{{ $log->actor_email ?? 'No account email' }}</small></td>
                        <td data-label="Affected record"><strong>{{ str($log->subject_type)->replace('_',' ')->title() }}</strong><small>{{ $log->subject_id ? '#'.$log->subject_id : 'No record ID' }}</small></td>
                        <td data-label="Source / IP"><strong>{{ $channel ? strtoupper($channel) : '—' }}</strong><small>{{ $log->ip_address ?? 'IP unavailable' }}</small></td>
                        <td data-label="Date & time" class="audit-date-cell"><strong>{{ $log->created_at ? \App\Support\PhilippineDate::date($log->created_at) : '—' }}</strong><small>{{ \App\Support\PhilippineDate::time($log->created_at) }}</small></td>
                        <td data-label="Details"><details class="audit-event-details"><summary>View details <span>＋</span></summary><div class="audit-event-detail-content"><p>{{ $log->description }}</p>@if (!empty($log->metadata))<strong>Event metadata</strong><pre>{{ json_encode($log->metadata, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) }}</pre>@endif
                        @if ($log->user_agent)<strong>Device / browser</strong><p class="audit-agent">{{ $log->user_agent }}</p>@endif</div></details></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="audit-empty-state"><strong>No audit events found</strong><span>Try adjusting your filters or clearing the search criteria.</span></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <footer class="audit-records-footer"><span>Showing {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }} of {{ number_format($logs->total()) }} records</span>{{ $logs->links() }}</footer>
    </section>

    <aside class="audit-integrity-callout"><span class="audit-lock-icon">⌑</span><div><strong>Audit integrity and privacy</strong><p>Audit entries cannot be edited or deleted through this page. Exported records may contain staff identifiers, IP addresses, and device information; store them only in approved, access-controlled locations.</p></div></aside>
</div>
@endsection
