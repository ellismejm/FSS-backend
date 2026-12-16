@extends('layouts.admin')

@section('title', 'Overview')

@section('content')
    <div class="overview-welcome">
        <div>
            <span class="overview-eyebrow">FIELD SETUP SCHEDULER</span>
            <h1>Good {{ now('Asia/Manila')->format('G') < 12 ? 'morning' : (now('Asia/Manila')->format('H') < 18 ? 'afternoon' : 'evening') }}, {{ auth()->user()->name }}</h1>
            <p>Here is your field operations snapshot for <strong>{{ $season['label'] }}</strong>.</p>
        </div>
        <div class="overview-date">
            <span>{{ $today->isoFormat('dddd') }}</span>
            <strong>{{ \App\Support\PhilippineDate::date($today) }}</strong>
        </div>
    </div>

    <section class="overview-season-banner">
        <div class="season-banner-icon" aria-hidden="true">🌾</div>
        <div class="season-banner-copy">
            <span>ACTIVE CROPPING SEASON</span>
            <strong>{{ $season['label'] }}</strong>
            <small>{{ $season['season'] === 'Dry' ? 'November '.($season['season_year'] - 1).' – April '.$season['season_year'] : 'May '.$season['season_year'].' – October '.$season['season_year'] }}</small>
        </div>
        <a href="{{ route('admin.fields.summary') }}">View activity calendar <span aria-hidden="true">→</span></a>
    </section>

    <div class="overview-section-heading">
        <div><h2>Field activity at a glance</h2><p>Activities from field setups in the active season</p></div>
        <a href="{{ route('admin.fields.summary') }}">Full summary →</a>
    </div>
    <div class="overview-activity-grid">
        <a class="overview-stat stat-overdue" href="{{ route('admin.fields.summary', ['status' => 'pending']) }}" aria-label="Overdue activities: {{ $activityCounts['overdue'] }}. View pending activities.">
            <span class="stat-icon" aria-hidden="true">!</span><span class="stat-label">Overdue</span><strong>{{ $activityCounts['overdue'] }}</strong><small>Pending past activities</small>
        </a>
        <a class="overview-stat stat-today" href="{{ route('admin.fields.summary', ['status' => 'pending']) }}" aria-label="Activities due today: {{ $activityCounts['today'] }}. View pending activities.">
            <span class="stat-icon" aria-hidden="true">◷</span><span class="stat-label">Due today</span><strong>{{ $activityCounts['today'] }}</strong><small>Needs attention today</small>
        </a>
        <a class="overview-stat stat-upcoming" href="{{ route('admin.fields.summary', ['status' => 'pending']) }}" aria-label="Upcoming activities in the next seven days: {{ $activityCounts['upcoming'] }}. View pending activities.">
            <span class="stat-icon" aria-hidden="true">↗</span><span class="stat-label">Next 7 days</span><strong>{{ $activityCounts['upcoming'] }}</strong><small>Upcoming activities</small>
        </a>
        <a class="overview-stat stat-complete" href="{{ route('admin.fields.summary', ['status' => 'done']) }}" aria-label="Completed activities: {{ $activityCounts['completed'] }}. View completed activities.">
            <span class="stat-icon" aria-hidden="true">✓</span><span class="stat-label">Completed</span><strong>{{ $activityCounts['completed'] }}</strong><small>Marked as done</small>
        </a>
    </div>

    <section class="card overview-progress">
        <div class="overview-progress-heading">
            <div><strong>Season activity progress</strong><p>{{ $activityCounts['completed'] }} completed of {{ $activityCounts['pending'] + $activityCounts['completed'] }} scheduled activities</p></div>
            <strong class="overview-percent">{{ $completionPercent }}%</strong>
        </div>
        <div class="overview-progress-track" role="progressbar" aria-label="Season activity completion" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $completionPercent }}"><span style="width:{{ $completionPercent }}%"></span></div>
    </section>

    <div class="overview-section-heading">
        <div><h2>Field operations</h2><p>Records and resources available to your account</p></div>
    </div>
    <div class="overview-resource-grid">
        <a class="overview-resource" href="{{ route('admin.fields.index') }}">
            <span class="resource-icon" aria-hidden="true">🌱</span><span><small>FIELD SETUPS · {{ $season['label'] }}</small><strong>{{ number_format($fieldCount) }}</strong><em>{{ auth()->user()->isFieldWorker() ? 'Field records assigned to you.' : 'Field setups in active season' }}</em></span><b>→</b>
        </a>
        @if (auth()->user()->canViewSchedules())
            <a class="overview-resource" href="{{ route('admin.schedules.index') }}">
                <span class="resource-icon" aria-hidden="true">📋</span><span><small>SCHEDULE TEMPLATES</small><strong>{{ number_format($templateCount) }}</strong><em>Reusable activity schedules</em></span><b>→</b>
            </a>
        @endif
        @if ($userCount !== null)
            <a class="overview-resource" href="{{ route('admin.users.index') }}">
                <span class="resource-icon" aria-hidden="true">👥</span><span><small>USER ACCOUNTS</small><strong>{{ number_format($userCount) }}</strong><em>Registered system users</em></span><b>→</b>
            </a>
        @endif
    </div>

    <div class="overview-lower-grid">
        <section class="card overview-panel">
            <div class="overview-panel-heading"><div><h2>Field setups created</h2><p>New field records over the last six months</p></div><span class="panel-icon" aria-hidden="true">▥</span></div>
            <div class="overview-bars" role="img" aria-label="Field setup records created in the last six months">
                @foreach ($monthlyActivity as $month)
                    <div class="overview-bar-row"><span>{{ $month['label'] }}</span><div class="overview-bar-track"><i style="width:{{ $month['bar_percent'] }}%"></i></div><strong>{{ $month['count'] }}</strong></div>
                @endforeach
            </div>
        </section>

        <section class="card overview-panel">
            <div class="overview-panel-heading"><div><h2>Most-used templates</h2><p>Based on existing field setups</p></div><span class="panel-icon" aria-hidden="true">▤</span></div>
            @forelse ($cropBreakdown as $crop)
                <div class="overview-template-row"><div><span title="{{ $crop['name'] }}">{{ \Illuminate\Support\Str::limit($crop['name'], 27) }}</span><strong>{{ $crop['count'] }}</strong></div><div class="overview-template-track"><i style="width:{{ $crop['bar_percent'] }}%"></i></div></div>
            @empty
                <div class="overview-empty">No field setup data available yet.</div>
            @endforelse
        </section>
    </div>

    @if ($attentionFields->isNotEmpty())
        <section class="card overview-attention">
            <div class="overview-panel-heading"><div><h2>Needs attention</h2><p>Fields with overdue or today's pending activities</p></div><a href="{{ route('admin.fields.summary') }}">See calendar →</a></div>
            <div class="attention-list">
                @foreach ($attentionFields as $field)
                    @php
                        $attention = collect($field->activity_schedule ?? [])->filter(function ($activity) use ($field, $today) {
                            if (empty($activity['scheduled_date'])) return false;
                            $das = (string) (int) ($activity['das'] ?? -1);
                            $done = in_array($field->activity_status[$das]['done'] ?? false, [true, 1, '1'], true);
                            return ! $done && \Illuminate\Support\Carbon::parse($activity['scheduled_date'])->startOfDay()->lte($today);
                        })->sortBy('scheduled_date')->first();
                    @endphp
                    <a class="attention-item" href="{{ route('admin.fields.show', $field->id) }}">
                        <span class="attention-mark">!</span><span class="attention-copy"><strong>{{ $field->field_name }}</strong><small>{{ $attention['activity'] ?? 'Pending activity' }} · {{ \App\Support\PhilippineDate::shortDate($attention['scheduled_date'] ?? null) }}</small></span><b>View →</b>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if (auth()->user()->isSuperAdmin())
        <section class="card overview-audit">
            <div class="overview-panel-heading"><div><h2>Recent system activity</h2><p>Latest recorded actions across the application</p></div><a href="{{ route('admin.audit.index') }}">View audit logs →</a></div>
            <div class="table-wrap">
                <table><thead><tr><th>Action</th><th>Account</th><th>Record</th><th>Date</th></tr></thead><tbody>
                    @forelse ($recentActivity as $activity)
                        <tr><td>{{ $activity->description }}</td><td>{{ $activity->actor_name ?? 'System / unknown' }}</td><td>{{ $activity->subject_type }}{{ $activity->subject_id ? ' · '.$activity->subject_id : '' }}</td><td>{{ \App\Support\PhilippineDate::dateTime($activity->created_at) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">No activity recorded yet.</td></tr>
                    @endforelse
                </tbody></table>
            </div>
        </section>
    @endif
@endsection
