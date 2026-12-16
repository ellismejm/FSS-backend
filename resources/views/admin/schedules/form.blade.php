@extends('layouts.admin')

@section('title', $template ? 'Edit schedule template' : 'Create schedule template')

@section('content')
    @php
        $activities = old('schedule', $template?->schedule ?? [['das' => 0, 'activity' => 'Sowing']]);
        $cropEstablishment = old('crop_establishment', $template?->crop_establishment ?? 'direct_seeded');
        $assignedFields = $template?->fieldSetups()->count() ?? 0;
        $unit = $cropEstablishment === 'transplanted' ? 'DAT' : 'DAS';
    @endphp

    <div class="page-heading schedule-form-heading">
        <div><p class="eyebrow">SCHEDULE LIBRARY / {{ $template ? 'EDIT' : 'NEW TEMPLATE' }}</p><h1>{{ $template ? 'Edit schedule template' : 'Create schedule template' }}</h1><p class="muted">Define a reusable activity sequence for rice field operations.</p></div>
        <a class="button secondary" href="{{ route('admin.schedules.index') }}">← Back to templates</a>
    </div>

    @if ($template && $assignedFields > 0)
        <div class="schedule-impact-notice"><strong>Template currently in use by {{ $assignedFields }} {{ ($assignedFields === 1 ? 'field setup' : 'field setups') }}.</strong><span>Changes here affect future field setups only. Existing field activity schedules, dates, notes, and completion statuses will remain unchanged.</span></div>
    @endif

    <form class="schedule-editor-form" method="post" action="{{ $template ? route('admin.schedules.update', $template->id) : route('admin.schedules.store') }}">
        @csrf
        @if ($template) @method('PUT') @endif

        <section class="card schedule-editor-section">
            <div class="schedule-editor-section-title"><span>01</span><div><h2>Template information</h2><p>Identify the schedule and its establishment reference.</p></div></div>
            <div class="schedule-editor-fields">
                <div><label for="name">Template name <span class="required-mark">*</span></label><input id="name" name="name" value="{{ old('name', $template?->name) }}" maxlength="255" placeholder="e.g. Wet Season – Transplanted Rice" required></div>
                <div><label for="crop_establishment">Reference establishment method <span class="required-mark">*</span></label><select id="crop_establishment" name="crop_establishment" required><option value="direct_seeded" @selected($cropEstablishment === 'direct_seeded')>Direct seeded</option><option value="transplanted" @selected($cropEstablishment === 'transplanted')>Transplanted</option></select><small id="schedule-unit-help">Activity offsets will be measured in {{ $unit }}.</small></div>
            </div>
            @if ($template)
                <div class="schedule-version-meta"><span class="schedule-version-pill">CURRENT VERSION · v{{ $template->current_version }}</span><span class="schedule-template-id">Template ID · {{ $template->id }}</span></div>
            @endif
        </section>

        <section class="card schedule-editor-section">
            <div class="schedule-editor-section-title"><span>02</span><div><h2>Activity timeline</h2><p>Add the activities in the order they should occur relative to crop establishment.</p></div></div>
            <div class="schedule-editor-toolbar"><div><strong id="activity-count">{{ count($activities) }} activities</strong><span>Use negative offsets for pre-establishment activities and positive offsets for later activities.</span></div><button class="secondary" type="button" id="add-activity">＋ Add activity</button></div>
            <div id="schedule-activities" class="schedule-editor-list">
                @foreach (array_values($activities) as $index => $activity)
                    <article class="schedule-editor-row" data-activity-row>
                        <div class="schedule-row-number">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</div>
                        <div class="schedule-row-offset"><label for="schedule_{{ $index }}_das"><span class="days-after-label">{{ $cropEstablishment === 'transplanted' ? 'Days after transplanting' : 'Days after sowing' }}</span></label><div class="schedule-offset-input"><input id="schedule_{{ $index }}_das" name="schedule[{{ $index }}][das]" type="number" min="-365" max="730" step="1" value="{{ $activity['das'] ?? '' }}" placeholder="0" required><span class="offset-unit">{{ $unit }}</span></div></div>
                        <div class="schedule-row-description"><label for="schedule_{{ $index }}_activity">Activity description</label><input id="schedule_{{ $index }}_activity" name="schedule[{{ $index }}][activity]" maxlength="500" value="{{ $activity['activity'] ?? '' }}" placeholder="e.g. First fertilizer application" required></div>
                        <button class="schedule-remove-row" type="button" data-remove-activity aria-label="Remove activity" title="Remove activity">×</button>
                    </article>
                @endforeach
            </div>
            <div class="schedule-editor-footnote"><span>ⓘ</span><p>Each activity must have a unique offset. The system sorts activities by offset when saving. The same DAS/DAT can only appear once per template.</p></div>
            <div class="schedule-change-summary"><label for="change_summary">Version change summary <span class="muted">(optional)</span></label><textarea id="change_summary" name="change_summary" rows="2" maxlength="1000" placeholder="Explain what changed and why this schedule was revised.">{{ old('change_summary') }}</textarea><small>This note is saved in the version history for future reference.</small></div>
        </section>

        <div class="schedule-editor-actions"><p class="muted">Review the activity sequence before saving. Changes are recorded in the audit log.</p><div><a class="button secondary" href="{{ route('admin.schedules.index') }}">Cancel</a><button type="submit">{{ $template ? 'Save template changes' : 'Create schedule template' }}</button></div></div>
    </form>

    @if ($template)
        <section class="card schedule-history-section">
            <div class="schedule-editor-section-title"><span>03</span><div><h2>Version history</h2><p>Review previous versions or restore an earlier activity schedule.</p></div></div>
            <div class="schedule-history-list">
                @foreach ($revisionHistory as $revision)
                    <article class="schedule-history-row">
                        <div class="schedule-history-version"><strong>v{{ $revision->version }}</strong>@if ($revision->version === $template->current_version)<span>Current</span>@endif</div>
                        <div class="schedule-history-info"><strong>{{ $revision->name }}</strong><span>{{ $revision->crop_establishment === 'transplanted' ? 'Transplanted' : 'Direct seeded' }} · {{ count($revision->schedule ?? []) }} activities · {{ $revision->created_at ? \App\Support\PhilippineDate::dateTime($revision->created_at) : 'Date unavailable' }}</span><p>{{ $revision->change_summary ?: 'No change summary provided.' }}</p><small>Saved by {{ $revision->creator?->name ?? 'System / migrated record' }}</small></div>
                        @if ($revision->version !== $template->current_version)
                            <form method="post" action="{{ route('admin.schedules.revisions.restore', [$template->id, $revision->version]) }}" onsubmit="return confirm('Restore version {{ $revision->version }}? This will create a new version and will not modify existing field setups.')">
                                @csrf<button type="submit" class="secondary">Restore</button>
                            </form>
                        @endif
                    </article>
                @endforeach
            </div>
            <p class="schedule-history-footnote">Restoring a version never deletes history. It creates a new current version based on the selected historical version.</p>
        </section>
    @endif

    <template id="schedule-activity-template">
        <article class="schedule-editor-row" data-activity-row>
            <div class="schedule-row-number"></div>
            <div class="schedule-row-offset"><label><span class="days-after-label">{{ $cropEstablishment === 'transplanted' ? 'Days after transplanting' : 'Days after sowing' }}</span></label><div class="schedule-offset-input"><input name="schedule[__INDEX__][das]" type="number" min="-365" max="730" step="1" placeholder="0" required><span class="offset-unit">{{ $unit }}</span></div></div>
            <div class="schedule-row-description"><label>Activity description</label><input name="schedule[__INDEX__][activity]" maxlength="500" placeholder="Describe the field activity" required></div>
            <button class="schedule-remove-row" type="button" data-remove-activity aria-label="Remove activity" title="Remove activity">×</button>
        </article>
    </template>

    <script>
        (() => {
            const list = document.getElementById('schedule-activities');
            const template = document.getElementById('schedule-activity-template');
            const add = document.getElementById('add-activity');
            const establishment = document.getElementById('crop_establishment');
            const count = document.getElementById('activity-count');
            const help = document.getElementById('schedule-unit-help');
            let nextIndex = {{ count($activities) }};

            const unit = () => establishment.value === 'transplanted' ? 'DAT' : 'DAS';
            const refresh = () => {
                const rows = [...list.querySelectorAll('[data-activity-row]')];
                rows.forEach((row, index) => {
                    row.querySelector('.schedule-row-number').textContent = String(index + 1).padStart(2, '0');
                    row.querySelectorAll('.days-after-label').forEach(label => label.textContent = unit() + ' offset');
                    row.querySelectorAll('.offset-unit').forEach(label => label.textContent = unit());
                    const remove = row.querySelector('[data-remove-activity]');
                    remove.disabled = rows.length === 1;
                });
                count.textContent = rows.length + (rows.length === 1 ? ' activity' : ' activities');
                help.textContent = 'Activity offsets will be measured in ' + unit() + '.';
            };
            add.addEventListener('click', () => {
                const fragment = template.content.cloneNode(true);
                fragment.querySelectorAll('[name]').forEach(input => input.name = input.name.replaceAll('__INDEX__', nextIndex));
                nextIndex++;
                list.append(fragment);
                refresh();
                list.lastElementChild.querySelector('input[type=number]').focus();
            });
            list.addEventListener('click', event => {
                const remove = event.target.closest('[data-remove-activity]');
                if (remove && list.querySelectorAll('[data-activity-row]').length > 1) {
                    remove.closest('[data-activity-row]').remove();
                    refresh();
                }
            });
            establishment.addEventListener('change', refresh);
            document.querySelector('.schedule-editor-form').addEventListener('submit', event => {
                const offsets = [...list.querySelectorAll('input[type=number]')].map(input => input.value.trim());
                const descriptions = [...list.querySelectorAll('.schedule-row-description input')].map(input => input.value.trim());
                if (offsets.some(value => value === '') || offsets.some((value, index) => offsets.indexOf(value) !== index)) {
                    event.preventDefault();
                    alert('Please enter a unique DAS/DAT offset for every activity.');
                    return;
                }
                if (descriptions.some(value => !value)) {
                    event.preventDefault();
                    alert('Please provide an activity description for every row.');
                }
            });
            refresh();
        })();
    </script>
@endsection
