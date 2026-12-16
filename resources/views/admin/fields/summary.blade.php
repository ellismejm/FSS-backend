@extends('layouts.admin')

@section('title', 'Field activity calendar')

@section('content')
    <div class="page-heading summary-page-heading">
        <div>
            <span class="summary-eyebrow">FIELD OPERATIONS MONITOR</span>
            <h1>Field Activity Summary</h1>
            <p class="muted">A season-wide view of scheduled field activities, deadlines and progress.</p>
        </div>
        <a class="button secondary" href="{{ route('admin.fields.index') }}">Manage field setups <span aria-hidden="true">→</span></a>
    </div>
    <section class="summary-season-strip">
        <div class="summary-season-icon" aria-hidden="true">🌾</div>
        <div class="summary-season-copy">
            <small>SELECTED CROPPING SEASON</small>
            <strong>{{ $selectedSeason }} Season {{ $selectedSeasonYear }}</strong>
            <span>{{ $selectedSeason === 'Dry' ? 'November '.($selectedSeasonYear - 1).' – April '.$selectedSeasonYear : 'May '.$selectedSeasonYear.' – October '.$selectedSeasonYear }}</span>
        </div>
        <div class="summary-season-fields"><strong>{{ number_format($totalFields) }}</strong><span>Field setups</span></div>
    </section>

    <div class="visual-kpis">
        <div class="visual-kpi kpi-overdue"><span class="kpi-symbol">!</span><div><small>Overdue</small><strong>{{ $overdueCount }}</strong><em>Pending past activities</em></div></div>
        <div class="visual-kpi kpi-today"><span class="kpi-symbol">●</span><div><small>Due today</small><strong>{{ $dueTodayCount }}</strong><em>Needs action today</em></div></div>
        <div class="visual-kpi kpi-upcoming"><span class="kpi-symbol">↗</span><div><small>Next 7 days</small><strong>{{ $upcomingCount }}</strong><em>Coming up soon</em></div></div>
        <div class="visual-kpi kpi-pending"><span class="kpi-symbol">◷</span><div><small>Pending overall</small><strong>{{ $allPending }}</strong><em>Across {{ $totalFields }} field setups</em></div></div>
        <div class="visual-kpi kpi-done"><span class="kpi-symbol">✓</span><div><small>Completed overall</small><strong>{{ $allCompleted }}</strong><em>{{ $completionPercent }}% completion</em></div></div>
    </div>

    <section class="card visual-progress">
        <div class="visual-progress-top"><div><strong>Overall field activity progress</strong><span>{{ $allCompleted }} completed out of {{ $allPending + $allCompleted }} scheduled activities</span></div><b>{{ $completionPercent }}%</b></div>
        <div class="visual-progress-track"><span style="width:{{ $completionPercent }}%"></span></div>
    </section>

    <section class="card calendar-card">
        <div class="calendar-toolbar">
            <div class="month-heading">
                <div><small>{{ $selectedSeason }} SEASON {{ $selectedSeasonYear }}</small><h2>{{ $selectedMonth->isoFormat('MMMM YYYY') }}</h2></div>
                <div class="month-arrows" aria-label="Calendar month navigation">
                    @if ($selectedMonth->gt($seasonStart))
                        <a href="{{ route('admin.fields.summary', array_merge(request()->query(), ['month' => $selectedMonth->copy()->subMonth()->format('Y-m')])) }}" aria-label="Previous month in selected season">‹</a>
                    @else
                        <span class="month-arrow-disabled" aria-hidden="true">‹</span>
                    @endif
                    <a href="{{ route('admin.fields.summary', array_merge(request()->query(), ['month' => ($isCurrentSeason ? $today->copy()->startOfMonth() : $seasonStart)->format('Y-m')])) }}" class="today-link">{{ $isCurrentSeason ? 'Current month' : 'Season start' }}</a>
                    @if ($selectedMonth->lt($seasonEnd->copy()->startOfMonth()))
                        <a href="{{ route('admin.fields.summary', array_merge(request()->query(), ['month' => $selectedMonth->copy()->addMonth()->format('Y-m')])) }}" aria-label="Next month in selected season">›</a>
                    @else
                        <span class="month-arrow-disabled" aria-hidden="true">›</span>
                    @endif
                </div>
            </div>
            <form method="get" action="{{ route('admin.fields.summary') }}" class="calendar-filters">
                <select name="season" aria-label="Select rice season"><option value="Dry" @selected($selectedSeason === 'Dry')>Dry Season</option><option value="Wet" @selected($selectedSeason === 'Wet')>Wet Season</option></select>
                <input type="number" name="season_year" min="2000" max="2200" value="{{ $selectedSeasonYear }}" aria-label="Season year">
                <input type="month" name="month" value="{{ $selectedMonth->format('Y-m') }}" min="{{ $seasonStart->format('Y-m') }}" max="{{ $seasonEnd->format('Y-m') }}" aria-label="Select month within selected season">
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search field or project" aria-label="Search field or project">
                <select name="template" aria-label="Filter schedule template"><option value="">All templates</option>@foreach ($templates as $template)<option value="{{ $template->id }}" @selected(($filters['template'] ?? '') === $template->id)>{{ $template->name }}</option>@endforeach</select>
                <select name="establishment" aria-label="Filter establishment"><option value="">All methods</option><option value="Direct seeding" @selected(($filters['establishment'] ?? '') === 'Direct seeding')>Direct seeding</option><option value="Transplanting" @selected(($filters['establishment'] ?? '') === 'Transplanting')>Transplanting</option></select>
                <select name="status" aria-label="Filter activity status"><option value="pending" @selected(($filters['status'] ?? 'pending') === 'pending')>Pending activities</option><option value="done" @selected(($filters['status'] ?? '') === 'done')>Completed activities</option><option value="all" @selected(($filters['status'] ?? '') === 'all')>All activities</option></select>
                <button type="submit">Apply</button>
                <a class="button secondary" href="{{ route('admin.fields.summary') }}">Reset</a>
            </form>
        </div>

        <div class="calendar-legend">
            <span><i class="legend-dot dot-overdue"></i>Overdue</span>
            <span><i class="legend-dot dot-today"></i>Due today</span>
            <span><i class="legend-dot dot-upcoming"></i>Upcoming</span>
            <span><i class="legend-dot dot-done"></i>Completed</span>
            <span class="legend-note">Numbers show activities scheduled that day</span>
        </div>

        <div class="calendar-grid">
            @foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $weekday)
                <div class="calendar-weekday">{{ substr($weekday, 0, 3) }}</div>
            @endforeach
            @foreach ($calendarWeeks as $week)
                @foreach ($week as $day)
                    @php
                        $date = $day['date'];
                        $isToday = $date->isSameDay($today);
                        $isQuiet = $day['items']->isEmpty();
                    @endphp
                    <div class="calendar-day {{ $day['in_month'] ? '' : 'outside-month' }} {{ $isToday ? 'calendar-today' : '' }} {{ $day['pending'] > 0 ? 'has-pending' : '' }}">
                        <div class="calendar-day-top"><span class="calendar-day-number">{{ $date->isoFormat('D') }}</span><span class="calendar-day-weekday">{{ $date->isoFormat('ddd') }}</span>
                            @if ($isToday)<span class="today-badge">TODAY</span>@endif
                            @if (!$isQuiet)<span class="day-total">{{ $day['items']->count() }}</span>@endif
                        </div>
                        @if (!$isQuiet)
                            <div class="calendar-markers">
                                @foreach ($day['items']->take(4) as $item)
                                    @php
                                        $markerClass = $item['done'] ? 'marker-done' : ($item['is_overdue'] ? 'marker-overdue' : ($item['is_today'] ? 'marker-today' : 'marker-upcoming'));
                                    @endphp
                                    <a class="activity-marker {{ $markerClass }}" href="{{ route('admin.fields.show', $item['field']->id) }}" title="{{ $item['activity'] }} — {{ $item['field']->field_name }}{{ $item['notes'] ? ' · '.$item['notes'] : '' }}">
                                        <span class="marker-status">{{ $item['done'] ? '✓' : '•' }}</span><span class="marker-text"><strong>{{ $item['activity'] }}</strong><small>{{ $item['field']->field_name }}</small>@if (!empty($item['notes']))<em>{{ $item['notes'] }}</em>@endif</span>
                                    </a>
                                @endforeach
                                @if ($day['items']->count() > 4)
                                    <span class="more-markers">+{{ $day['items']->count() - 4 }} more</span>
                                @endif
                            </div>
                        @else
                            <div class="quiet-day"></div>
                        @endif
                        @if ($day['done'] > 0 || $day['pending'] > 0)
                            <div class="day-footer">
                                @if ($day['pending'] > 0)<span class="footer-pending">{{ $day['pending'] }} pending</span>@endif
                                @if ($day['done'] > 0)<span class="footer-done">{{ $day['done'] }} done</span>@endif
                            </div>
                        @endif
                    </div>
                @endforeach
            @endforeach
        </div>

        <div class="calendar-mobile-agenda" aria-label="Activities by date">
            @foreach ($calendarWeeks->flatten(1)->filter(fn ($day) => $day['in_month'] && $day['items']->isNotEmpty()) as $day)
                <section class="agenda-day">
                    <div class="agenda-day-heading">
                        <strong>{{ $day['date']->isoFormat('ddd, D MMMM') }}</strong>
                        <span>{{ $day['items']->count() }} {{ \Illuminate\Support\Str::plural('activity', $day['items']->count()) }}</span>
                    </div>
                    <div class="agenda-day-items">
                        @foreach ($day['items'] as $item)
                            <a class="agenda-activity {{ $item['done'] ? 'is-done' : ($item['is_overdue'] ? 'is-overdue' : ($item['is_today'] ? 'is-today' : 'is-upcoming')) }}" href="{{ route('admin.fields.show', $item['field']->id) }}">
                                <span class="agenda-status" aria-hidden="true">{{ $item['done'] ? '✓' : ($item['is_overdue'] ? '!' : '•') }}</span>
                                <span class="agenda-activity-copy">
                                    <strong>{{ $item['activity'] }}</strong>
                                    <small>{{ $item['field']->field_name }}</small>
                                    @if (!empty($item['notes']))<em>{{ $item['notes'] }}</em>@endif
                                </span>
                                <span class="agenda-state">{{ $item['done'] ? 'Done' : ($item['is_overdue'] ? 'Overdue' : ($item['is_today'] ? 'Due today' : 'Pending')) }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach
            @if (!$hasMonthActivities)
                <div class="agenda-empty">No activities match the selected month and filters.</div>
            @endif
        </div>

        <div class="calendar-bottom">
            <div><strong>{{ $monthPending }}</strong><span>Pending this month</span></div>
            <div><strong>{{ $monthCompleted }}</strong><span>Completed this month</span></div>
            <div><strong>{{ $monthActivityTotal }}</strong><span>Total scheduled this month</span></div>
            <div><strong>{{ number_format($totalFields) }}</strong><span>Field setups in season</span></div>
        </div>
    </section>
@endsection
