@extends('layouts.admin')

@section('title', 'Activity Change History')

@section('content')
    <div class="page-heading history-page-heading">
        <div>
            <span class="history-eyebrow">FIELD ACTIVITY AUDIT TRAIL</span>
            <h1>Activity History</h1>
            <p class="muted">A traceable record of field activity updates, including who made each change, what was modified, when it happened, and whether it came from the web system or mobile app.</p>
        </div>
        <a class="button secondary" href="{{ route('admin.fields.summary') }}">← Field Activity Summary</a>
    </div>

    <div class="history-metrics">
        <article><small>TOTAL CHANGES</small><strong>{{ number_format($summary['total']) }}</strong><span>Matching audit records</span></article>
        <article><small>STATUS CHANGES</small><strong>{{ number_format($summary['status']) }}</strong><span>Done / pending updates</span></article>
        <article><small>COMPLETION DATE CHANGES</small><strong>{{ number_format($summary['dates']) }}</strong><span>Actual date updates</span></article>
        <article><small>SOURCE TYPES</small><strong>{{ number_format($summary['actors']) }}</strong><span>Web and mobile sources represented</span></article>
    </div>

    <form class="card history-filters" method="get" action="{{ route('admin.fields.activity-history') }}">
        <div class="history-filter-grid">
            <label>Search<input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Field, activity, person"></label>
            <label>Field setup<select name="field"><option value="">All visible fields</option>@foreach ($fields as $field)<option value="{{ $field->id }}" @selected(($filters['field'] ?? '') === $field->id)>{{ $field->field_name }} · {{ $field->season }} {{ $field->season_year }}</option>@endforeach</select></label>
            <label>Changed by<select name="actor"><option value="">All users</option>@foreach ($actors as $actor)<option value="{{ $actor->id }}" @selected((string) ($filters['actor'] ?? '') === (string) $actor->id)>{{ $actor->name }}</option>@endforeach</select></label>
            <label>Season<select name="season"><option value="">All seasons</option><option value="Dry" @selected(($filters['season'] ?? '') === 'Dry')>Dry</option><option value="Wet" @selected(($filters['season'] ?? '') === 'Wet')>Wet</option></select></label>
            <label>Season year<input type="number" name="season_year" min="2000" max="2200" value="{{ $filters['season_year'] ?? '' }}" placeholder="e.g. 2027"></label>
            <label>Change type<select name="change"><option value="">All changes</option><option value="done" @selected(($filters['change'] ?? '') === 'done')>Done / pending status</option><option value="completed_at" @selected(($filters['change'] ?? '') === 'completed_at')>Actual completion date</option></select></label>
            <label>Source<select name="source"><option value="">Web and mobile</option><option value="web" @selected(($filters['source'] ?? '') === 'web')>Web system</option><option value="mobile_api" @selected(($filters['source'] ?? '') === 'mobile_api')>Mobile app</option></select></label>
            <label>Changed from<input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></label>
            <label>Changed until<input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></label>
        </div>
        <div class="actions"><button type="submit">Apply filters</button><a class="button secondary" href="{{ route('admin.fields.activity-history') }}">Clear filters</a></div>
    </form>

    <section class="card table-card">
        <div class="history-table-heading"><div><h2>Recorded changes</h2><p class="muted">Newest changes appear first · {{ $logs->total() }} matching records</p></div><a class="button" href="{{ route('admin.fields.activity-history.export', request()->query()) }}">↓ Export Excel</a></div>
        <div class="table-wrap">
            <table class="history-table">
                <thead><tr><th>Date and time</th><th>Field / activity</th><th>Changed by</th><th>What changed</th><th>Previous value</th><th>New value</th><th>Source</th></tr></thead>
                <tbody>
                @forelse ($logs as $log)
                    @php($meta = $log->metadata ?? [])
                    <tr>
                        <td>{{ $log->created_at ? \App\Support\PhilippineDate::shortDate($log->created_at) : '—' }}<small>{{ \App\Support\PhilippineDate::time($log->created_at) }}</small></td>
                        <td><strong>{{ $meta['field_name'] ?? 'Field setup' }}</strong><small>{{ $meta['activity'] ?? 'Activity' }} · DAS {{ $meta['das'] ?? '—' }}</small></td>
                        <td><strong>{{ $log->actor_name ?? 'Unknown user' }}</strong><small>{{ $log->actor_email ?? 'No account email' }}</small></td>
                        <td>{{ collect($meta['changed_fields'] ?? [])->map(fn ($item) => $item === 'completed_at' ? 'Actual completion date' : 'Done status')->join(', ') }}</td>
                        <td><small>Done: {{ !empty($meta['before']['done']) ? 'Yes' : 'No' }}</small><small>Date: {{ $meta['before']['completed_at'] ?? '—' }}</small></td>
                        <td><small>Done: {{ !empty($meta['after']['done']) ? 'Yes' : 'No' }}</small><small>Date: {{ $meta['after']['completed_at'] ?? '—' }}</small></td>
                        <td><span class="history-source">{{ ($meta['source'] ?? '') === 'mobile_api' ? 'Mobile app' : 'Web system' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">No activity completion changes match these filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="history-mobile-list">
            @forelse ($logs as $log)
                @php($meta = $log->metadata ?? [])
                <article class="history-mobile-record">
                    <div class="history-mobile-record-top">
                        <div><strong>{{ $meta['field_name'] ?? 'Field setup' }}</strong><span>{{ $meta['activity'] ?? 'Activity' }} · DAS {{ $meta['das'] ?? '—' }}</span></div>
                        <span class="history-source">{{ ($meta['source'] ?? '') === 'mobile_api' ? 'Mobile app' : 'Web system' }}</span>
                    </div>
                    <div class="history-mobile-person">
                        <span class="history-avatar" aria-hidden="true">{{ strtoupper(substr($log->actor_name ?? 'U', 0, 1)) }}</span>
                        <div><strong>{{ $log->actor_name ?? 'Unknown user' }}</strong><small>{{ $log->actor_email ?? 'No account email' }}</small></div>
                    </div>
                    <div class="history-mobile-change">
                        <span>Change recorded</span>
                        <strong>{{ collect($meta['changed_fields'] ?? [])->map(fn ($item) => $item === 'completed_at' ? 'Actual completion date' : 'Done status')->join(', ') }}</strong>
                    </div>
                    <div class="history-mobile-values">
                        <div><small>Previous</small><strong>{{ !empty($meta['before']['done']) ? 'Done' : 'Pending' }}</strong><span>{{ $meta['before']['completed_at'] ?? 'No completion date' }}</span></div>
                        <div><small>New value</small><strong>{{ !empty($meta['after']['done']) ? 'Done' : 'Pending' }}</strong><span>{{ $meta['after']['completed_at'] ?? 'No completion date' }}</span></div>
                    </div>
                    <div class="history-mobile-timestamp">
                        <span>{{ $log->created_at ? \App\Support\PhilippineDate::shortDate($log->created_at) : '—' }}</span>
                        <strong>{{ \App\Support\PhilippineDate::time($log->created_at) }}</strong>
                    </div>
                </article>
            @empty
                <div class="history-mobile-empty">No activity completion changes match these filters.</div>
            @endforelse
        </div>
    </section>
    <div class="history-pagination">{{ $logs->links() }}</div>
@endsection
