@extends('layouts.admin')

@section('title', 'View field setup')

@section('content')
    <div class="page-heading">
        <div><h1>{{ $field->field_name }}</h1><p class="muted">Field setup details and field-specific activity schedule.</p></div>
        <div class="actions">
            @can('update', $field)<a class="button" href="{{ route('admin.fields.edit', $field->id) }}">Edit field setup</a>@endcan
            <a class="button secondary" href="{{ route('admin.fields.index') }}">Back to field setups</a>
        </div>
    </div>
    @php
        $activities = collect($field->activity_schedule ?? []);
        $completed = $activities->filter(fn ($activity) => in_array($field->activity_status[(string) (int) $activity['das']]['done'] ?? false, [true, 1, '1'], true))->count();
        $total = $activities->count();
        $progress = $total ? (int) round($completed / $total * 100) : 0;
    @endphp
    <section class="field-detail-hero">
        <div><span class="field-season-kicker">{{ $field->season ? $field->season.' SEASON '.$field->season_year : 'FIELD SETUP' }}</span><h2>{{ $field->field_name }}</h2><p>{{ $field->project_code ?: 'No project code' }} · {{ $field->cropTemplate?->name ?? 'No template' }}</p></div>
        <div class="field-detail-progress"><strong>{{ $progress }}%</strong><span>{{ $completed }} of {{ $total }} activities completed</span><div class="field-progress-track"><span style="width:{{ $progress }}%"></span></div></div>
    </section>
    <section class="card">
        <div class="field-section-heading"><div><h2>Field details</h2><p class="muted">Crop information, location, and assigned personnel.</p></div></div>
        <div class="grid">
            <div><strong>Field name</strong><p>{{ $field->field_name }}</p></div>
            <div><strong>Researchers</strong><p>{{ $field->researchers->pluck('name')->join(', ') ?: ($field->researcher_name ?: '—') }}</p></div>
            <div><strong>Schedule template</strong><p>{{ $field->cropTemplate?->name ?? 'Unknown' }} @if($field->crop_template_version)<span class="schedule-version-pill">v{{ $field->crop_template_version }}</span>@endif</p></div>
            <div><strong>Variety</strong><p>{{ $field->variety ?: '—' }}</p></div>
            <div><strong>Seed class</strong><p>{{ $field->seed_class ?: '—' }}</p></div>
            <div><strong>Crop establishment</strong><p>{{ $field->crop_establishment }}</p></div>
            <div><strong>{{ $field->crop_establishment === 'Transplanting' ? 'Transplanting date' : 'Sowing date' }}</strong><p>{{ $field->sowing_date ? \App\Support\PhilippineDate::dateWithWeekday($field->sowing_date) : '—' }}</p></div>
            <div><strong>Block / Plot</strong><p>{{ $field->block ?: '—' }} / {{ $field->plot ?: '—' }}</p></div>
            <div><strong>Area (ha)</strong><p>{{ $field->area ?: '—' }}</p></div>
            <div><strong>Crop maturity</strong><p>{{ $field->crop_maturity ?: '—' }}</p></div>
            <div><strong>Field worker</strong><p>{{ $field->fieldWorker?->name ?? '—' }}</p></div>
            <div><strong>Field supervisor</strong><p>{{ $field->fieldSupervisor?->name ?? '—' }}</p></div>
            <div><strong>Project code</strong><p>{{ $field->project_code ?: '—' }}</p></div>
        </div>
    </section>
    <section class="card">
        <div class="field-section-heading"><div><h2>Field activity schedule</h2><p class="muted">Dates and notes are specific to this field setup.</p></div><span class="field-result-count">{{ $completed }}/{{ $total }} completed</span></div>
        <div class="table-wrap"><table>
            <thead><tr><th>DAS</th><th>Activity</th><th>Scheduled date</th><th>Notes</th><th>Status</th><th>Actual completion</th></tr></thead>
            <tbody>
                @forelse ($field->activity_schedule ?? [] as $activity)
                    @php($status = $field->activity_status[(string) $activity['das']] ?? [])
                    <tr>
                        <td>{{ $activity['das'] }}</td><td>{{ $activity['activity'] }}</td>
                        <td>{{ !empty($activity['scheduled_date']) ? \App\Support\PhilippineDate::dateWithWeekday($activity['scheduled_date']) : 'Not scheduled' }}</td>
                        @if(auth()->user()->canUpdateFieldActivities())
                            <td colspan="3"><form method="post" action="{{ route('admin.fields.activities.update', [$field->id, $activity['das']]) }}" class="job-order-activity-form">
                                @csrf
                                <label for="activity-note-{{ $activity['das'] }}">Activity notes</label>
                                <textarea id="activity-note-{{ $activity['das'] }}" name="notes" rows="2" maxlength="2000" placeholder="Write activity notes...">{{ $activity['notes'] ?? '' }}</textarea>
                                <label class="job-order-status-label"><input type="hidden" name="done" value="0"><input type="checkbox" name="done" value="1" @checked($status['done'] ?? false)> Activity done</label>
                                <button class="button" type="submit">Save activity</button>
                                <small>Actual completion: {{ ($status['done'] ?? false) && !empty($status['completed_at']) ? \App\Support\PhilippineDate::date($status['completed_at']) : 'Not completed' }}</small>
                            </form></td>
                        @else
                            <td>{{ $activity['notes'] ?? '—' }}</td>
                            <td><span class="{{ ($status['done'] ?? false) ? 'season-chip' : 'field-result-count' }}">{{ ($status['done'] ?? false) ? '✓ Done' : '○ Pending' }}</span></td>
                            <td>{{ ($status['done'] ?? false) && !empty($status['completed_at']) ? \App\Support\PhilippineDate::date($status['completed_at']) : '—' }}</td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">No activities available for this field setup.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </section>
    @unless(auth()->user()->isFieldWorker())
    <section class="card">
        <div class="field-section-heading">
            <div><h2>Activity completion history</h2><p class="muted">An immutable record of who changed an activity's completion status or actual completion date.</p></div>
            <span class="field-result-count">{{ $activityAuditLogs->count() }} recent changes</span>
        </div>
        @if ($activityAuditLogs->isEmpty())
            <div class="empty-state">No activity completion changes have been recorded yet. Changes made from now on will appear here.</div>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>Date and time</th><th>Activity</th><th>Changed by</th><th>Change</th><th>Previous value</th><th>New value</th><th>Source</th></tr></thead>
                <tbody>
                    @foreach ($activityAuditLogs as $log)
                        @php($meta = $log->metadata ?? [])
                        <tr>
                            <td>{{ \App\Support\PhilippineDate::dateTime($log->created_at) }}</td>
                            <td>{{ $meta['activity'] ?? 'Activity' }} <small class="muted">DAS {{ $meta['das'] ?? '—' }}</small></td>
                            <td>{{ $log->actor_name ?? 'Unknown user' }}<small class="muted">{{ $log->actor_email }}</small></td>
                            <td>{{ implode(', ', $meta['changed_fields'] ?? []) }}</td>
                            <td><small>Done: {{ !empty($meta['before']['done']) ? 'Yes' : 'No' }}</small><br><small>Date: {{ $meta['before']['completed_at'] ?? '—' }}</small></td>
                            <td><small>Done: {{ !empty($meta['after']['done']) ? 'Yes' : 'No' }}</small><br><small>Date: {{ $meta['after']['completed_at'] ?? '—' }}</small></td>
                            <td>{{ ($meta['source'] ?? '') === 'mobile_api' ? 'Mobile app' : 'Web system' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
    @endunless
@endsection
