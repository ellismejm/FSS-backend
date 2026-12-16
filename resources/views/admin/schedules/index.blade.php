@extends('layouts.admin')

@section('title', 'Schedule templates')

@section('content')
    <div class="page-heading schedule-page-heading">
        <div>
            <p class="eyebrow">CROP ACTIVITY LIBRARY</p>
            <h1>Schedule Templates</h1>
            <p class="muted">Maintain reusable rice crop activity schedules. Each field setup keeps its own independent schedule snapshot.</p>
        </div>
        @if (auth()->user()->canManageSchedules())
            <a class="button" href="{{ route('admin.schedules.create') }}">＋ Create template</a>
        @endif
    </div>

    <section class="schedule-library-banner">
        <div><span class="field-season-kicker">SCHEDULE LIBRARY</span><h2>Plan once. Apply to many fields.</h2><p>Templates define the activity sequence and DAS/DAT offsets used when a field setup is created.</p></div>
        <div class="schedule-library-mark">☷</div>
    </section>

    <section class="schedule-library-stats">
        <article><small>TOTAL TEMPLATES</small><strong>{{ number_format($totalTemplates) }}</strong><span>Available schedules</span></article>
        <article><small>ACTIVITY ENTRIES</small><strong>{{ number_format($totalActivities) }}</strong><span>Across all templates</span></article>
        <article><small>IN USE</small><strong>{{ number_format($usedTemplates) }}</strong><span>Assigned to field setups</span></article>
        <article><small>NOT YET USED</small><strong>{{ number_format($unusedTemplates) }}</strong><span>Available for assignment</span></article>
    </section>

    @if ($errors->has('delete'))
        <div class="alert alert-error" role="alert">{{ $errors->first('delete') }}</div>
    @endif

    <section class="card schedule-filter-card">
        <div class="field-section-heading"><div><h2>Find a schedule template</h2><p class="muted">Search and narrow the library by establishment type or usage.</p></div><span class="field-result-count">{{ $templates->total() }} results</span></div>
        <form method="get" action="{{ route('admin.schedules.index') }}" class="schedule-filter-grid">
            <div><label for="schedule-search">Search</label><input id="schedule-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Template name or ID"></div>
            <div><label for="schedule-establishment">Establishment</label><select id="schedule-establishment" name="establishment"><option value="">All methods</option><option value="direct_seeded" @selected(($filters['establishment'] ?? '') === 'direct_seeded')>Direct seeded</option><option value="transplanted" @selected(($filters['establishment'] ?? '') === 'transplanted')>Transplanted</option></select></div>
            <div><label for="schedule-usage">Usage</label><select id="schedule-usage" name="usage"><option value="">All templates</option><option value="used" @selected(($filters['usage'] ?? '') === 'used')>Assigned to fields</option><option value="unused" @selected(($filters['usage'] ?? '') === 'unused')>Not yet used</option></select></div>
            <div class="schedule-filter-actions"><button type="submit">Apply filters</button><a class="button secondary" href="{{ route('admin.schedules.index') }}">Reset</a></div>
        </form>
    </section>

    <section class="schedule-template-grid">
        @forelse ($templates as $template)
            @php
                $activities = collect($template->schedule ?? []);
                $first = $activities->first();
                $last = $activities->last();
                $assignedCount = $template->field_setups_count;
            @endphp
            <article class="card schedule-template-card">
                <div class="schedule-template-card-top">
                    <span class="schedule-method-chip {{ $template->crop_establishment === 'transplanted' ? 'is-transplanted' : '' }}">{{ $template->crop_establishment === 'transplanted' ? 'Transplanting' : 'Direct seeding' }}</span>
                    <span class="schedule-usage-chip">{{ $assignedCount }} {{ ($assignedCount === 1 ? 'field' : 'fields') }}</span>
                </div>
                <h2>{{ $template->name }}</h2>
                <p class="schedule-template-id">Template ID · {{ $template->id }} · Current version v{{ $template->current_version }}</p>
                <div class="schedule-template-metrics">
                    <div><strong>{{ $activities->count() }}</strong><span>Activities</span></div>
                    <div><strong>{{ $first['das'] ?? '—' }}</strong><span>First DAS/DAT</span></div>
                    <div><strong>{{ $last['das'] ?? '—' }}</strong><span>Last DAS/DAT</span></div>
                </div>
                <div class="schedule-template-preview">
                    <div class="schedule-preview-heading"><strong>Activity sequence</strong><span>Preview</span></div>
                    @foreach ($activities->take(4) as $activity)
                        <div class="schedule-preview-row"><span class="schedule-preview-day">{{ $activity['das'] >= 0 ? '+' : '' }}{{ $activity['das'] }}</span><span>{{ $activity['activity'] }}</span></div>
                    @endforeach
                    @if ($activities->count() > 4)
                        <p class="schedule-more-activities">+ {{ $activities->count() - 4 }} more activities</p>
                    @endif
                </div>
                <div class="schedule-template-footer">
                    @if (auth()->user()->canManageSchedules())
                        <a class="button" href="{{ route('admin.schedules.edit', $template->id) }}">Edit template</a>
                        @if ($assignedCount === 0)
                            <form method="post" action="{{ route('admin.schedules.destroy', $template->id) }}" onsubmit="return confirm('Delete the template {{ addslashes($template->name) }}? This cannot be undone.')">
                                @csrf @method('DELETE')<button class="danger" type="submit">Delete</button>
                            </form>
                        @else
                            <span class="schedule-protected-note" title="Assigned templates cannot be deleted">In use · Protected</span>
                        @endif
                    @else
                        <span class="muted">Read only access</span>
                    @endif
                </div>
            </article>
        @empty
            <div class="card schedule-empty-state"><div>☷</div><h2>No schedule templates found</h2><p>Try another search or filter. You can create a new template if your role allows it.</p>@if (auth()->user()->canManageSchedules())<a class="button" href="{{ route('admin.schedules.create') }}">Create first template</a>@endif</div>
        @endforelse
    </section>
    {{ $templates->links() }}
@endsection
