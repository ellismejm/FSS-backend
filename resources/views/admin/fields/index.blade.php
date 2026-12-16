@extends('layouts.admin')

@section('title', 'Field setups')

@section('content')
    <div class="page-heading field-page-heading">
        <div>
            <p class="eyebrow">FIELD MANAGEMENT</p>
            <h1>Field Setups</h1>
            <p class="muted">Manage field records, assignments, crop establishment details, and field-specific activity schedules.</p>
        </div>
        @can('create', \App\Models\FieldSetup::class)
            <a class="button" href="{{ route('admin.fields.create') }}">＋ Add field setup</a>
        @endcan
    </div>

    <section class="field-season-banner">
        <div>
            <span class="field-season-kicker">SELECTED CROPPING SEASON</span>
            <h2>{{ $selectedSeason === 'all' ? 'All seasons' : $selectedSeason.' Season '.($selectedYear === 'all' ? '' : $selectedYear) }}</h2>
            <p>{{ $selectedSeason === 'Dry' ? 'November – April' : ($selectedSeason === 'Wet' ? 'May – October' : 'All available cropping periods') }}</p>
        </div>
        <div class="field-season-current">
            <span>Current season</span>
            <strong>{{ $currentSeason['label'] }}</strong>
        </div>
    </section>

    <section class="field-overview-cards" aria-label="Field setup summary">
        <article class="field-overview-card">
            <span class="field-overview-icon">▦</span>
            <div><small>FIELD SETUPS</small><strong>{{ number_format($totalFields) }}</strong><span>Matching records</span></div>
        </article>
        <article class="field-overview-card">
            <span class="field-overview-icon field-icon-activities">◷</span>
            <div><small>SCHEDULED ACTIVITIES</small><strong>{{ number_format($totalActivities) }}</strong><span>Across selected fields</span></div>
        </article>
        <article class="field-overview-card">
            <span class="field-overview-icon field-icon-done">✓</span>
            <div><small>COMPLETED</small><strong>{{ number_format($completedActivities) }}</strong><span>{{ $completionPercent }}% completion</span></div>
        </article>
        <article class="field-overview-card">
            <span class="field-overview-icon field-icon-pending">○</span>
            <div><small>PENDING</small><strong>{{ number_format($pendingActivities) }}</strong><span>Activities not yet done</span></div>
        </article>
    </section>

    <section class="card field-filter-card">
        <div class="field-section-heading">
            <div><h2>Find field setups</h2><p class="muted">Filter by season, year, template, or establishment method.</p></div>
            <span class="field-result-count">{{ number_format($totalFields) }} results</span>
        </div>
        <form method="get" action="{{ route('admin.fields.index') }}" class="field-filter-grid">
            <div class="field-search-filter">
                <label for="field-search">Search</label>
                <input id="field-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Field, project, variety, block, plot...">
            </div>
            <div>
                <label for="field-season">Season</label>
                <select id="field-season" name="season">
                    <option value="Dry" @selected($selectedSeason === 'Dry')>Dry Season</option>
                    <option value="Wet" @selected($selectedSeason === 'Wet')>Wet Season</option>
                    <option value="all" @selected($selectedSeason === 'all')>All seasons</option>
                </select>
            </div>
            <div>
                <label for="field-season-year">Season year</label>
                <select id="field-season-year" name="season_year">
                    <option value="all" @selected($selectedYear === 'all')>All years</option>
                    @foreach ($years as $year)
                        <option value="{{ $year }}" @selected($selectedYear === $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="field-template">Schedule template</label>
                <select id="field-template" name="template">
                    <option value="">All templates</option>
                    @foreach ($templates as $template)
                        <option value="{{ $template->id }}" @selected(($filters['template'] ?? '') === $template->id)>{{ $template->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="field-establishment">Establishment</label>
                <select id="field-establishment" name="establishment">
                    <option value="">All methods</option>
                    <option value="Direct seeding" @selected(($filters['establishment'] ?? '') === 'Direct seeding')>Direct seeding</option>
                    <option value="Transplanting" @selected(($filters['establishment'] ?? '') === 'Transplanting')>Transplanting</option>
                </select>
            </div>
            <div class="field-filter-actions">
                <button type="submit">Apply filters</button>
                <a class="button secondary" href="{{ route('admin.fields.index') }}">Reset</a>
            </div>
        </form>
    </section>

    <section class="card table-card field-table-card">
        <div class="field-section-heading field-table-heading">
            <div><h2>Registered field setups</h2><p class="muted">Most recently created or updated records appear first.</p></div>
            <span class="field-result-count">Page {{ $fields->currentPage() }} of {{ max(1, $fields->lastPage()) }}</span>
        </div>
        <div class="table-wrap">
            <table class="field-setups-table">
                <thead><tr><th>Field setup</th><th>Season</th><th>Crop details</th><th>Establishment</th><th>Assigned personnel</th><th>Activities</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse ($fields as $field)
                    @php
                        $activityCount = count($field->activity_schedule ?? []);
                        $doneCount = collect($field->activity_schedule ?? [])->filter(function ($activity) use ($field) {
                            $key = (string) (int) ($activity['das'] ?? -1);
                            return in_array($field->activity_status[$key]['done'] ?? false, [true, 1, '1'], true);
                        })->count();
                        $fieldPercent = $activityCount > 0 ? (int) round($doneCount / $activityCount * 100) : 0;
                    @endphp
                    <tr>
                        <td class="field-name-cell">
                            <strong>{{ $field->field_name }}</strong>
                            <small>{{ $field->project_code ?: 'No project code' }}</small>
                            <small>Created {{ \App\Support\PhilippineDate::shortDate($field->created_at) }}</small>
                        </td>
                        <td>
                            <span class="season-chip season-{{ strtolower($field->season ?? 'unknown') }}">{{ $field->season ? $field->season.' '.$field->season_year : 'Unassigned' }}</span>
                        </td>
                        <td>
                            <strong>{{ $field->cropTemplate?->name ?? 'Unknown template' }}</strong>
                            <small>{{ $field->variety ?: 'Variety not specified' }}</small>
                            <small>Block {{ $field->block ?: '—' }} / Plot {{ $field->plot ?: '—' }}</small>
                        </td>
                        <td>
                            <strong>{{ $field->crop_establishment }}</strong>
                            <small>{{ \App\Support\PhilippineDate::date($field->sowing_date) }}</small>
                            <small>{{ $field->area ? number_format((float) $field->area, 3).' ha' : 'Area not specified' }}</small>
                        </td>
                        <td>
                            <strong>{{ $field->fieldWorker?->name ?? 'No field worker' }}</strong>
                            <small>Supervisor: {{ $field->fieldSupervisor?->name ?? 'Not assigned' }}</small>
                        </td>
                        <td class="field-progress-cell">
                            <div class="field-progress-label"><strong>{{ $doneCount }}/{{ $activityCount }}</strong><span>{{ $fieldPercent }}%</span></div>
                            <div class="field-progress-track"><span style="width: {{ $fieldPercent }}%"></span></div>
                            <small>{{ $activityCount - $doneCount }} pending</small>
                        </td>
                        <td>
                            <div class="table-actions field-row-actions">
                                @can('view', $field)<a class="button secondary" href="{{ route('admin.fields.show', $field->id) }}">View</a>@endcan
                                @can('update', $field)<a class="button" href="{{ route('admin.fields.edit', $field->id) }}">Edit</a>@endcan
                                @can('delete', $field)
                                    <form method="post" action="{{ route('admin.fields.destroy', $field->id) }}" onsubmit="return confirm('Delete {{ addslashes($field->field_name) }}? This cannot be undone.')">
                                        @csrf @method('DELETE')<button class="danger" type="submit">Delete</button>
                                    </form>
                                @endcan
                                @cannot('view', $field)<span class="muted">No access</span>@endcannot
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty-state" colspan="7">
                        <div class="field-empty-icon">⌕</div>
                        <strong>No field setups found</strong>
                        <p>Try changing the selected season or filters, or create a new field setup.</p>
                        @can('create', \App\Models\FieldSetup::class)<a class="button" href="{{ route('admin.fields.create') }}">Add field setup</a>@endcan
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
    {{ $fields->links() }}
@endsection
