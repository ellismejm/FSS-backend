@extends('layouts.admin')

@section('title', 'Field Research Report')

@section('content')
    <div class="page-heading research-report-heading">
        <div>
            <span class="summary-eyebrow">RESEARCH OPERATIONS ANALYSIS</span>
            <h1>Field Research Report</h1>
            <p class="muted">Compare activity completion and field-specific schedules across schedule template versions.</p>
        </div>
        <div class="research-report-heading-actions"><a class="button secondary" href="{{ route('admin.fields.summary') }}">← Field Activity Summary</a><button type="button" class="secondary" onclick="window.print()">Print report</button></div>
    </div>

    <section class="summary-season-strip">
        <div class="summary-season-icon" aria-hidden="true">📊</div>
        <div class="summary-season-copy">
            <small>REPORTING PERIOD</small>
            <strong>{{ $selectedSeason === 'all' ? 'All Seasons' : $selectedSeason.' Season '.$selectedSeasonYear }}</strong>
            <span>Based on the activity schedules and completion statuses saved in each field setup</span>
        </div>
        <div class="summary-season-fields"><strong>{{ $totals['fields'] }}</strong><span>Field setups</span></div>
    </section>

    <form method="get" action="{{ route('admin.fields.research-report') }}" class="card research-report-filters">
        <label>Rice season
            <select name="season">
                <option value="Dry" @selected($selectedSeason === 'Dry')>Dry Season</option>
                <option value="Wet" @selected($selectedSeason === 'Wet')>Wet Season</option>
                <option value="all" @selected($selectedSeason === 'all')>All Seasons</option>
            </select>
        </label>
        <label>Season year
            <input type="number" name="season_year" min="2000" max="2200" value="{{ $selectedSeasonYear }}">
        </label>
        <label>Schedule template
            <select name="template">
                <option value="">All templates</option>
                @foreach ($templates as $template)
                    <option value="{{ $template->id }}" @selected(($filters['template'] ?? '') === $template->id)>{{ $template->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Actual field establishment
            <select name="establishment">
                <option value="">All methods</option>
                <option value="Direct seeding" @selected(($filters['establishment'] ?? '') === 'Direct seeding')>Direct seeding</option>
                <option value="Transplanting" @selected(($filters['establishment'] ?? '') === 'Transplanting')>Transplanting</option>
            </select>
        </label>
        <div class="research-filter-actions"><button type="submit">Generate report</button><a class="button secondary" href="{{ route('admin.fields.research-report') }}">Reset</a></div>
        <p class="research-filter-hint">Season and year follow the Philippine rice-cropping calendar. Choose All Seasons to compare records across years.</p>
    </form>

    <div class="research-report-kpis">
        <article class="research-report-kpi"><small>FIELD SETUPS</small><strong>{{ number_format($totals['fields']) }}</strong><span>Included in this report</span></article>
        <article class="research-report-kpi"><small>SCHEDULED ACTIVITIES</small><strong>{{ number_format($totals['activities']) }}</strong><span>Across all included fields</span></article>
        <article class="research-report-kpi"><small>COMPLETED</small><strong>{{ number_format($totals['done']) }}</strong><span>Marked as done</span></article>
        <article class="research-report-kpi"><small>PENDING</small><strong>{{ number_format($totals['pending']) }}</strong><span>Not yet marked done</span></article>
    </div>

    <div class="research-timing-grid">
        <article><strong>{{ number_format($totals['early']) }}</strong><span>Completed early</span></article>
        <article><strong>{{ number_format($totals['on_time']) }}</strong><span>Completed on time</span></article>
        <article><strong>{{ number_format($totals['late']) }}</strong><span>Completed late</span></article>
        <article><strong>{{ $totals['average_late_days'] !== null ? $totals['average_late_days'].' days' : '—' }}</strong><span>Average delay (late activities)</span></article>
    </div>
    @if ($totals['without_completion_date'] > 0)
        <p class="research-legacy-note">{{ $totals['without_completion_date'] }} completed activity record(s) have no actual completion date. They remain counted as completed, but are excluded from early/on-time/late calculations.</p>
    @endif

    <section class="card research-overall-progress">
        <div class="research-progress-header">
            <div><strong>Overall recorded activity completion</strong><span>{{ $totals['done'] }} of {{ $totals['activities'] }} activities marked complete</span></div>
            <b>{{ $overallCompletion }}%</b>
        </div>
        <div class="research-progress-track"><span style="width: {{ $overallCompletion }}%"></span></div>
        @if ($dateFrom && $dateTo)
            <p>Field-specific scheduled date range: <strong>{{ \App\Support\PhilippineDate::shortDate($dateFrom) }}</strong> to <strong>{{ \App\Support\PhilippineDate::shortDate($dateTo) }}</strong></p>
        @endif
    </section>

    <div class="research-section-heading">
        <div><span class="summary-eyebrow">VERSION COMPARISON</span><h2>Performance by schedule version</h2><p class="muted">Each version is evaluated using the field setups that recorded that version.</p></div>
    </div>

    @forelse ($groups as $group)
        <section class="card research-version-card">
            <div class="research-version-top">
                <div>
                    <span class="schedule-version-pill">VERSION {{ $group['version'] }}</span>
                    <h3>{{ $group['template_name'] }}</h3>
                    <p>{{ $group['establishment'] === 'transplanted' ? 'Template reference: Transplanting' : 'Template reference: Direct seeding' }} · {{ $group['fields'] }} field setup(s)</p>
                    @if ($group['created_at'])<small class="research-change-summary">Version recorded {{ \App\Support\PhilippineDate::shortDate($group['created_at']) }}</small>@endif
                    @if ($group['change_summary'])<small class="research-change-summary">Revision note: {{ $group['change_summary'] }}</small>@endif
                </div>
                <div class="research-version-score"><strong>{{ $group['completion'] }}%</strong><span>Completion</span></div>
            </div>
            <div class="research-version-stats">
                <div><strong>{{ $group['activities'] }}</strong><span>Activity records</span></div>
                <div><strong>{{ $group['done'] }}</strong><span>Completed</span></div>
                <div><strong>{{ $group['pending'] }}</strong><span>Pending</span></div>
                <div><strong>{{ $group['fields'] }}</strong><span>Fields</span></div>
            </div>
            <div class="research-timing-inline">
                <span><b>{{ $group['early'] }}</b> early</span>
                <span><b>{{ $group['on_time'] }}</b> on time</span>
                <span><b>{{ $group['late'] }}</b> late</span>
                <span><b>{{ $group['average_late_days'] !== null ? $group['average_late_days'].' d' : '—' }}</b> avg. delay</span>
            </div>
            <div class="research-mobile-summary">
                <div class="research-mobile-summary-grid">
                    <div><strong>{{ number_format($group['activities']) }}</strong><span>Activities</span></div>
                    <div><strong>{{ number_format($group['done']) }}</strong><span>Completed</span></div>
                    <div><strong>{{ number_format($group['pending']) }}</strong><span>Pending</span></div>
                    <div><strong>{{ number_format($group['early']) }}</strong><span>Early</span></div>
                    <div><strong>{{ number_format($group['on_time']) }}</strong><span>On time</span></div>
                    <div><strong>{{ number_format($group['late']) }}</strong><span>Late</span></div>
                </div>
            </div>
            <div class="research-progress-track"><span style="width: {{ $group['completion'] }}%"></span></div>

            <details class="research-activity-details">
                <summary>Activity-by-activity comparison <span>{{ $group['activity_rows']->count() }} activity types</span></summary>
                <div class="research-table-wrap">
                    <table class="research-table">
                        <thead><tr><th>Activity</th><th>DAS/DAT</th><th>Fields</th><th>Done</th><th>Pending</th><th>Completion</th><th>Early</th><th>On time</th><th>Late</th><th>Avg. delay</th><th>Scheduled date range</th></tr></thead>
                        <tbody>
                            @foreach ($group['activity_rows'] as $activity)
                                <tr>
                                    <td><strong>{{ $activity['activity'] }}</strong></td>
                                    <td>{{ $activity['das'] }}</td>
                                    <td>{{ $activity['fields'] }}</td>
                                    <td class="research-done">{{ $activity['done'] }}</td>
                                    <td class="research-pending">{{ $activity['pending'] }}</td>
                                    <td><strong>{{ $activity['completion'] }}%</strong></td>
                                    <td>{{ $activity['early'] }}</td>
                                    <td>{{ $activity['on_time'] }}</td>
                                    <td>{{ $activity['late'] }}</td>
                                    <td>{{ $activity['average_late_days'] !== null ? $activity['average_late_days'].' days' : '—' }}</td>
                                    <td>{{ $activity['date_from'] ? \App\Support\PhilippineDate::shortDate($activity['date_from']) : '—' }}@if ($activity['date_to'] && $activity['date_from'] && !$activity['date_to']->equalTo($activity['date_from'])) – {{ \App\Support\PhilippineDate::shortDate($activity['date_to']) }}@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="research-mobile-activity-list">
                    @foreach ($group['activity_rows'] as $activity)
                        <article class="research-mobile-activity">
                            <div class="research-mobile-activity-heading"><strong>{{ $activity['activity'] }}</strong><span>DAS/DAT {{ $activity['das'] }}</span></div>
                            <div class="research-mobile-activity-metrics">
                                <div><strong>{{ number_format($activity['fields']) }}</strong><span>Fields</span></div>
                                <div><strong>{{ number_format($activity['done']) }}</strong><span>Done</span></div>
                                <div><strong>{{ number_format($activity['pending']) }}</strong><span>Pending</span></div>
                                <div><strong>{{ number_format($activity['completion']) }}%</strong><span>Completion</span></div>
                                <div><strong>{{ number_format($activity['early']) }}</strong><span>Early</span></div>
                                <div><strong>{{ number_format($activity['on_time']) }}</strong><span>On time</span></div>
                                <div><strong>{{ number_format($activity['late']) }}</strong><span>Late</span></div>
                                <div><strong>{{ $activity['average_late_days'] !== null ? $activity['average_late_days'].' d' : '—' }}</strong><span>Avg. delay</span></div>
                            </div>
                            <div class="research-mobile-activity-dates"><span>Scheduled date range</span><strong>{{ $activity['date_from'] ? \App\Support\PhilippineDate::shortDate($activity['date_from']) : '—' }}@if ($activity['date_to'] && $activity['date_from'] && !$activity['date_to']->equalTo($activity['date_from'])) – {{ \App\Support\PhilippineDate::shortDate($activity['date_to']) }}@endif</strong></div>
                        </article>
                    @endforeach
                </div>
            </details>
            <div class="research-field-tags">
                <span>Included fields:</span>
                @foreach ($group['field_names'] as $fieldName)<i>{{ $fieldName }}</i>@endforeach
            </div>
        </section>
    @empty
        <section class="card research-empty-state">
            <strong>No field setup data for these filters</strong>
            <p>Try another season, year, template, or establishment method.</p>
        </section>
    @endforelse

    <aside class="research-data-note">
        <strong>Data interpretation note</strong>
        <p>Early, on-time, and late results compare each field's actual completion date with that same field's scheduled date. Delay is calculated in calendar days. Average delay is calculated only among activities completed late. Older completed records without an actual completion date remain completed but are excluded from timing comparisons.</p>
    </aside>
@endsection
