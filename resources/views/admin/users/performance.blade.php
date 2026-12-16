@extends('layouts.admin')

@section('title', 'Staff Performance Report')

@section('content')
    <div class="page-heading performance-heading">
        <div>
            <span class="eyebrow">STAFF ACCOUNTABILITY</span>
            <h1>Staff Performance Report</h1>
            <p class="muted">Seasonal workload and field activity completion across staff responsibilities.</p>
        </div>
        <div class="performance-actions">
            <a class="button secondary" href="{{ route('admin.users.accountability') }}">Staff Accountability</a>
            <a class="button" href="{{ route('admin.users.performance.export', request()->query()) }}">Export Excel</a>
        </div>
    </div>

    <form class="card performance-filters" method="get" action="{{ route('admin.users.performance') }}">
        <label>Rice season
            <select name="season">
                <option value="">All seasons</option>
                <option value="Dry" @selected(($filters['season'] ?? '') === 'Dry')>Dry Season</option>
                <option value="Wet" @selected(($filters['season'] ?? '') === 'Wet')>Wet Season</option>
            </select>
        </label>
        <label>Season year
            <input type="number" name="season_year" min="2000" max="2200" value="{{ $filters['season_year'] ?? '' }}" placeholder="All years">
        </label>
        <label>Division
            <select name="division_id"><option value="">All divisions</option>
                @foreach ($divisions as $division)<option value="{{ $division->id }}" @selected((string) ($filters['division_id'] ?? '') === (string) $division->id)>{{ $division->name }}</option>@endforeach
            </select>
        </label>
        <label>Staff member
            <select name="user_id">
                <option value="">All staff</option>
                @foreach ($users as $staff)
                    <option value="{{ $staff->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $staff->id)>{{ $staff->name }}</option>
                @endforeach
            </select>
        </label>
        <div class="performance-filter-actions">
            <button type="submit">Apply filters</button>
            <a class="button secondary" href="{{ route('admin.users.performance') }}">Clear</a>
        </div>
    </form>

    <section class="performance-kpis">
        <article><small>STAFF INCLUDED</small><strong>{{ number_format($totals['staff']) }}</strong><span>Matching staff accounts</span></article>
        <article><small>FIELD SETUPS</small><strong>{{ number_format($totals['fields']) }}</strong><span>In selected season scope</span></article>
        <article><small>ACTIVITY COMPLETION</small><strong>{{ number_format($totals['completion_rate'], 1) }}%</strong><span>{{ number_format($totals['completed']) }} of {{ number_format($totals['activities']) }} responsibility-attributed activities</span></article>
        <article><small>OVERDUE ACTIVITIES</small><strong>{{ number_format($totals['overdue']) }}</strong><span>Pending past scheduled date</span></article>
    </section>

    <section class="card performance-progress">
        <div class="performance-progress-heading">
            <div><strong>Overall activity completion</strong><span>Based on selected filters and staff responsibilities</span></div>
            <b>{{ number_format($totals['completion_rate'], 1) }}%</b>
        </div>
        <div class="performance-progress-track"><span style="width: {{ min(100, max(0, $totals['completion_rate'])) }}%"></span></div>
        <p>{{ number_format($totals['completed']) }} completed · {{ number_format($totals['pending']) }} pending · {{ number_format($totals['overdue']) }} overdue</p>
    </section>

    <div class="performance-section-heading">
        <div><h2>Staff performance summary</h2><p class="muted">Each field's activities are attributed to its owner, assigned field worker, and supervisor independently.</p></div>
    </div>
    <div class="card table-card">
        <div class="table-wrap">
            <table class="performance-table">
                <thead><tr>
                    <th>Staff member</th><th>Owned</th><th>Worker</th><th>Supervisor</th>
                    <th>Unique fields</th><th>Activities</th><th>Completed</th><th>Completion</th>
                    <th>Pending</th><th>Overdue</th><th>Early</th><th>On time</th><th>Late</th>
                </tr></thead>
                <tbody>
                @forelse ($rows as $item)
                    <tr>
                        <td><strong>{{ $item['user']->name }}</strong><small>{{ str($item['user']->role)->replace('_', ' ')->title() }} · {{ $item['user']->is_active ? 'Active' : 'Inactive' }}</small></td>
                        <td>{{ number_format($item['owned']) }}</td><td>{{ number_format($item['assigned']) }}</td><td>{{ number_format($item['supervised']) }}</td>
                        <td><strong>{{ number_format($item['unique_fields']) }}</strong></td>
                        <td>{{ number_format($item['total']) }}</td><td>{{ number_format($item['completed']) }}</td>
                        <td><span class="performance-rate">{{ number_format($item['completion_rate'], 1) }}%</span></td>
                        <td>{{ number_format($item['pending']) }}</td>
                        <td><span class="{{ $item['overdue'] > 0 ? 'performance-overdue' : '' }}">{{ number_format($item['overdue']) }}</span></td>
                        <td>{{ number_format($item['early']) }}</td><td>{{ number_format($item['on_time']) }}</td><td>{{ number_format($item['late']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="13" class="empty-state">No staff performance data matches these filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="performance-mobile-list">
            @forelse ($rows as $item)
                <article class="performance-mobile-card">
                    <div class="performance-mobile-card-heading"><div><strong>{{ $item['user']->name }}</strong><small>{{ str($item['user']->role)->replace('_', ' ')->title() }} · {{ $item['user']->is_active ? 'Active' : 'Inactive' }}</small></div><span class="performance-rate">{{ number_format($item['completion_rate'], 1) }}%</span></div>
                    <div class="performance-mobile-metrics">
                        <div><strong>{{ number_format($item['unique_fields']) }}</strong><span>Unique fields</span></div>
                        <div><strong>{{ number_format($item['total']) }}</strong><span>Activities</span></div>
                        <div><strong>{{ number_format($item['completed']) }}</strong><span>Completed</span></div>
                        <div><strong>{{ number_format($item['pending']) }}</strong><span>Pending</span></div>
                        <div><strong class="{{ $item['overdue'] > 0 ? 'performance-overdue' : '' }}">{{ number_format($item['overdue']) }}</strong><span>Overdue</span></div>
                        <div><strong>{{ number_format($item['early'] + $item['on_time'] + $item['late']) }}</strong><span>Classified</span></div>
                    </div>
                    <div class="performance-mobile-responsibility"><span>Owner {{ number_format($item['owned']) }}</span><span>Worker {{ number_format($item['assigned']) }}</span><span>Supervisor {{ number_format($item['supervised']) }}</span></div>
                </article>
            @empty
                <p class="empty-state">No staff performance data matches these filters.</p>
            @endforelse
        </div>
    </div>

    <div class="performance-section-heading">
        <div><h2>Activity-level details</h2><p class="muted">Individual scheduled and actual completion outcomes for each responsibility.</p></div>
    </div>
    <div class="card table-card">
        <div class="table-wrap">
            <table class="performance-table performance-detail-table">
                <thead><tr><th>Staff member</th><th>Responsibility</th><th>Field setup</th><th>Season</th><th>Activity / DAS</th><th>Scheduled</th><th>Completed</th><th>Result</th><th>Variance</th></tr></thead>
                <tbody>
                @forelse ($activityRows as $item)
                    <tr>
                        <td><strong>{{ $item['staff'] }}</strong></td>
                        <td>{{ $item['responsibility'] }}</td>
                        <td>{{ $item['field'] }}</td>
                        <td>{{ $item['season'] }} {{ $item['season_year'] }}</td>
                        <td>{{ $item['activity'] }} <small>DAS {{ $item['das'] }}</small></td>
                        <td>{{ $item['scheduled'] ? \App\Support\PhilippineDate::date($item['scheduled']) : '—' }}</td>
                        <td>{{ $item['completed_at'] ? \App\Support\PhilippineDate::date($item['completed_at']) : '—' }}</td>
                        <td><span class="performance-result result-{{ \Illuminate\Support\Str::slug($item['result']) }}">{{ $item['result'] }}</span></td>
                        <td>{{ $item['variance'] === null ? '—' : ($item['variance'] === 0 ? '0 days' : abs($item['variance']).' days '.($item['variance'] < 0 ? 'early' : 'late')) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-state">No activity detail rows are available for this selection.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="performance-mobile-list">
            @forelse ($activityRows as $item)
                <article class="performance-mobile-card performance-activity-card">
                    <div class="performance-mobile-card-heading"><div><strong>{{ $item['staff'] }}</strong><small>{{ $item['responsibility'] }} · {{ $item['field'] }}</small></div><span class="performance-result result-{{ \Illuminate\Support\Str::slug($item['result']) }}">{{ $item['result'] }}</span></div>
                    <strong class="performance-activity-name">{{ $item['activity'] }} · DAS {{ $item['das'] }}</strong>
                    <div class="performance-mobile-detail-grid">
                        <div><span>Season</span><strong>{{ $item['season'] }} {{ $item['season_year'] }}</strong></div>
                        <div><span>Scheduled</span><strong>{{ $item['scheduled'] ? \App\Support\PhilippineDate::date($item['scheduled']) : '—' }}</strong></div>
                        <div><span>Completed</span><strong>{{ $item['completed_at'] ? \App\Support\PhilippineDate::date($item['completed_at']) : '—' }}</strong></div>
                        <div><span>Variance</span><strong>{{ $item['variance'] === null ? '—' : ($item['variance'] === 0 ? '0 days' : abs($item['variance']).' days '.($item['variance'] < 0 ? 'early' : 'late')) }}</strong></div>
                    </div>
                </article>
            @empty
                <p class="empty-state">No activity detail rows are available for this selection.</p>
            @endforelse
        </div>
        <p class="performance-note">Early, on-time, and late classifications require both a scheduled date and an actual completion date. Completed legacy activities without an actual date are included in completed totals but excluded from timing classifications. Pending activities are overdue only when their scheduled date is before today (Philippine time).</p>
    </div>
    <div class="performance-section-heading"><div><h2>Performance by division</h2><p class="muted">Compare workload and activity completion across assigned research divisions.</p></div></div>
    <section class="card performance-trends">
        @if ($divisionComparisons->isNotEmpty())
            <div class="table-wrap"><table class="performance-table"><thead><tr><th>Division</th><th>Staff members</th><th>Field assignments</th><th>Activities</th><th>Completed</th><th>Completion rate</th><th>Pending</th><th>Overdue</th></tr></thead><tbody>
            @foreach ($divisionComparisons as $comparison)<tr><td><strong>{{ $comparison['label'] }}</strong></td><td>{{ number_format($comparison['staff_count']) }}</td><td>{{ number_format($comparison['field_assignments']) }}</td><td>{{ number_format($comparison['activities']) }}</td><td>{{ number_format($comparison['completed']) }}</td><td><span class="performance-rate">{{ number_format($comparison['completion_rate'],1) }}%</span></td><td>{{ number_format($comparison['pending']) }}</td><td>{{ number_format($comparison['overdue']) }}</td></tr>@endforeach
            </tbody></table></div>
            <div class="performance-mobile-list">
                @foreach ($divisionComparisons as $comparison)
                    <article class="performance-mobile-card">
                        <div class="performance-mobile-card-heading"><strong>{{ $comparison['label'] }}</strong><span class="performance-rate">{{ number_format($comparison['completion_rate'], 1) }}%</span></div>
                        <div class="performance-mobile-metrics">
                            <div><strong>{{ number_format($comparison['staff_count']) }}</strong><span>Staff</span></div>
                            <div><strong>{{ number_format($comparison['field_assignments']) }}</strong><span>Assignments</span></div>
                            <div><strong>{{ number_format($comparison['activities']) }}</strong><span>Activities</span></div>
                            <div><strong>{{ number_format($comparison['completed']) }}</strong><span>Completed</span></div>
                            <div><strong>{{ number_format($comparison['pending']) }}</strong><span>Pending</span></div>
                            <div><strong>{{ number_format($comparison['overdue']) }}</strong><span>Overdue</span></div>
                        </div>
                    </article>
                @endforeach
            </div>
            <p class="performance-note">Each staff member's owner, field-worker, and supervisor responsibilities are attributed to their assigned division. Staff without a division appear under Unassigned division.</p>
        @else<p class="empty-state">No division performance data is available for the selected filters.</p>@endif
    </section>

    <div class="performance-section-heading">
        <div><h2>Performance by staff role</h2><p class="muted">Compare field workload and activity completion across the five account roles in the selected reporting period.</p></div>
    </div>
    <section class="card performance-trends">
        @if ($roleComparisons->isNotEmpty())
            <div class="table-wrap">
                <table class="performance-table performance-role-table">
                    <thead><tr><th>Staff role</th><th>Staff members</th><th>Field assignments</th><th>Activities</th><th>Completed</th><th>Completion rate</th><th>Pending</th><th>Overdue</th></tr></thead>
                    <tbody>
                    @foreach ($roleComparisons as $comparison)
                        <tr>
                            <td><strong>{{ $comparison['label'] }}</strong></td>
                            <td>{{ number_format($comparison['staff_count']) }}</td>
                            <td>{{ number_format($comparison['field_assignments']) }}</td>
                            <td>{{ number_format($comparison['activities']) }}</td>
                            <td>{{ number_format($comparison['completed']) }}</td>
                            <td><span class="performance-rate">{{ number_format($comparison['completion_rate'], 1) }}%</span></td>
                            <td>{{ number_format($comparison['pending']) }}</td>
                            <td><span class="{{ $comparison['overdue'] > 0 ? 'performance-overdue' : '' }}">{{ number_format($comparison['overdue']) }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="performance-mobile-list">
                @foreach ($roleComparisons as $comparison)
                    <article class="performance-mobile-card">
                        <div class="performance-mobile-card-heading"><strong>{{ $comparison['label'] }}</strong><span class="performance-rate">{{ number_format($comparison['completion_rate'], 1) }}%</span></div>
                        <div class="performance-mobile-metrics">
                            <div><strong>{{ number_format($comparison['staff_count']) }}</strong><span>Staff</span></div>
                            <div><strong>{{ number_format($comparison['field_assignments']) }}</strong><span>Assignments</span></div>
                            <div><strong>{{ number_format($comparison['activities']) }}</strong><span>Activities</span></div>
                            <div><strong>{{ number_format($comparison['completed']) }}</strong><span>Completed</span></div>
                            <div><strong>{{ number_format($comparison['pending']) }}</strong><span>Pending</span></div>
                            <div><strong>{{ number_format($comparison['overdue']) }}</strong><span>Overdue</span></div>
                        </div>
                    </article>
                @endforeach
            </div>
            <p class="performance-note">Activities are attributed to each user's field-owner, field-worker, and field-supervisor responsibilities. Field assignments count those responsibility links and may include the same field more than once when multiple people in a role share it.</p>
        @else
            <p class="empty-state">No role comparison data is available for the selected filters.</p>
        @endif
    </section>

    <div class="performance-section-heading performance-trend-heading">
        <div>
            <h2>Historical seasonal performance trends</h2>
            <p class="muted">Compare workload and activity completion across every recorded Dry and Wet season.</p>
        </div>
        <span class="performance-trend-scope">{{ ($filters['user_id'] ?? null) ? 'Selected staff member' : 'All staff responsibilities' }}</span>
    </div>
    <section class="card performance-trends">
        @if (count($trends))
            <div class="performance-trend-chart" role="img" aria-label="Activity completion rate by rice season">
                @foreach ($trends as $trend)
                    <div class="performance-trend-column">
                        <strong>{{ number_format($trend['completion_rate'], 1) }}%</strong>
                        <div class="performance-trend-bar-track">
                            <span style="height: {{ min(100, max(0, $trend['completion_rate'])) }}%"></span>
                        </div>
                        <small>{{ $trend['season'] }}</small>
                        <b>{{ $trend['season_year'] }}</b>
                    </div>
                @endforeach
            </div>
            <div class="performance-mobile-list">
                @foreach ($trends as $index => $trend)
                    @php $previous = $trends[$index - 1] ?? null; $change = $previous ? round($trend['completion_rate'] - $previous['completion_rate'], 1) : null; @endphp
                    <article class="performance-mobile-card">
                        <div class="performance-mobile-card-heading"><strong>{{ $trend['season'] }} {{ $trend['season_year'] }}</strong><span class="performance-rate">{{ number_format($trend['completion_rate'], 1) }}%</span></div>
                        <div class="performance-mobile-metrics">
                            <div><strong>{{ number_format($trend['unique_fields']) }}</strong><span>Unique fields</span></div>
                            <div><strong>{{ number_format($trend['total']) }}</strong><span>Activities</span></div>
                            <div><strong>{{ number_format($trend['completed']) }}</strong><span>Completed</span></div>
                            <div><strong>{{ number_format($trend['pending']) }}</strong><span>Pending</span></div>
                            <div><strong>{{ number_format($trend['overdue']) }}</strong><span>Overdue</span></div>
                            <div><strong>{{ $change === null ? '—' : (($change > 0 ? '+' : '').number_format($change, 1).' pp') }}</strong><span>Vs previous season</span></div>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="table-wrap">
                <table class="performance-table performance-trend-table">
                    <thead><tr>
                        <th>Season</th><th>Unique fields</th><th>Activities</th><th>Completed</th>
                        <th>Completion rate</th><th>Change vs previous season</th><th>Pending</th>
                        <th>Overdue</th><th>Early</th><th>On time</th><th>Late</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($trends as $index => $trend)
                        @php
                            $previous = $trends[$index - 1] ?? null;
                            $change = $previous ? round($trend['completion_rate'] - $previous['completion_rate'], 1) : null;
                        @endphp
                        <tr>
                            <td><strong>{{ $trend['season'] }} {{ $trend['season_year'] }}</strong></td>
                            <td>{{ number_format($trend['unique_fields']) }}</td>
                            <td>{{ number_format($trend['total']) }}</td>
                            <td>{{ number_format($trend['completed']) }}</td>
                            <td><span class="performance-rate">{{ number_format($trend['completion_rate'], 1) }}%</span></td>
                            <td>
                                @if ($change === null)
                                    <span class="muted">Baseline</span>
                                @elseif ($change > 0)
                                    <span class="trend-improved">↑ {{ number_format($change, 1) }} percentage points</span>
                                @elseif ($change < 0)
                                    <span class="trend-declined">↓ {{ number_format(abs($change), 1) }} percentage points</span>
                                @else
                                    <span class="muted">No change</span>
                                @endif
                            </td>
                            <td>{{ number_format($trend['pending']) }}</td>
                            <td><span class="{{ $trend['overdue'] > 0 ? 'performance-overdue' : '' }}">{{ number_format($trend['overdue']) }}</span></td>
                            <td>{{ number_format($trend['early']) }}</td>
                            <td>{{ number_format($trend['on_time']) }}</td>
                            <td>{{ number_format($trend['late']) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <p class="performance-note">Seasons are ordered chronologically: Dry Season is followed by Wet Season of the same year. Changes compare completion-rate percentage points with the immediately preceding recorded season. Historical trend scope follows the staff filter but intentionally ignores the main season and year filters.</p>
        @else
            <p class="empty-state">There is not enough seasonal field data to show historical trends yet.</p>
        @endif
    </section>

@endsection
