@extends('layouts.admin')

@section('title', $field ? 'Edit field setup' : 'New field setup')

@section('content')
    <div class="page-heading">
        <div>
            <h1>{{ $field ? 'Edit field setup' : 'New field setup' }}</h1>
            <p class="muted">Enter the field details and its crop schedule.</p>
        </div>
    </div>
    @php
        $selectedTemplateId = old('crop_id', $field?->crop_id ?? $templates->first()?->id);
        $selectedTemplate = $templates->firstWhere('id', $selectedTemplateId);
        $establishmentDate = old('sowing_date', $field?->sowing_date?->format('Y-m-d'));
        $initialActivities = $field?->activity_schedule ?? collect($selectedTemplate?->schedule ?? [])->map(fn ($item) => [
            'das' => (int) $item['das'],
            'activity' => $item['activity'],
            'scheduled_date' => $establishmentDate ? \Illuminate\Support\Carbon::parse($establishmentDate)->addDays((int) $item['das'])->toDateString() : null,
        ])->all();
        $initialStatus = old('activity_status_json', json_encode(
            $field?->activity_status ?? new \stdClass(),
            JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT,
        ));
        $initialSchedule = old('activity_schedule_json', json_encode($initialActivities, JSON_UNESCAPED_UNICODE));
        $templateSchedules = $templates->mapWithKeys(fn ($template) => [$template->id => [
            'name' => $template->name,
            'schedule' => $template->schedule ?? [],
        ]]);
    @endphp
    <form class="card form-card" method="post" action="{{ $field ? route('admin.fields.update', $field->id) : route('admin.fields.store') }}">
        @csrf
        @if ($field) @method('PUT') @endif
        <section class="field-form-section">
            <div class="field-form-section-heading"><span>01</span><div><h2>Field identification</h2><p>Identify the research field and its project location.</p></div></div>
            <div class="grid">
                <div><label for="field_name">Field name <span class="required-mark">*</span></label><input id="field_name" name="field_name" value="{{ old('field_name', $field?->field_name) }}" maxlength="255" placeholder="e.g. North Demonstration Field" required></div>
                <div><label for="project_code">Project code</label><input id="project_code" name="project_code" value="{{ old('project_code', $field?->project_code) }}" maxlength="100" placeholder="e.g. CPD-2027-001"></div>
                <div><label for="block">Block number</label><input id="block" name="block" value="{{ old('block', $field?->block) }}" maxlength="100" placeholder="Block or section"></div>
                <div><label for="plot">Plot number</label><input id="plot" name="plot" value="{{ old('plot', $field?->plot) }}" maxlength="100" placeholder="Plot identifier"></div>
            </div>
        </section>
        <section class="field-form-section">
            <div class="field-form-section-heading"><span>02</span><div><h2>Crop and establishment</h2><p>Select the reusable schedule and record what actually happens in this field.</p></div></div>
            <div class="grid">
                <div><label for="variety">Variety</label><input id="variety" name="variety" value="{{ old('variety', $field?->variety) }}" maxlength="255" placeholder="e.g. NSIC Rc 222"></div>
                <div><label for="seed_class">Seed class</label><input id="seed_class" name="seed_class" value="{{ old('seed_class', $field?->seed_class) }}" maxlength="100" placeholder="e.g. Certified"></div>
                <div>
                    <label for="crop_id">Schedule template <span class="required-mark">*</span></label>
                    <select id="crop_id" name="crop_id" required>
                        @foreach ($templates as $template)
                            <option value="{{ $template->id }}" data-name="{{ $template->name }}" data-schedule="{{ json_encode($template->schedule, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}" @selected((string) old('crop_id', $field?->crop_id ?? $templates->first()?->id) === (string) $template->id)>{{ $template->name }}</option>
                        @endforeach
                    </select>
                    <small class="muted">The template is copied into this field. Custom dates and notes will not change the shared template.</small>
                </div>
                <div>
                    <label for="crop_establishment">Actual establishment method <span class="required-mark">*</span></label>
                    <select id="crop_establishment" name="crop_establishment" required>
                        <option value="Direct seeding" @selected(old('crop_establishment', $field?->crop_establishment) === 'Direct seeding')>Direct seeding</option>
                        <option value="Transplanting" @selected(old('crop_establishment', $field?->crop_establishment) === 'Transplanting')>Transplanting</option>
                    </select>
                </div>
                <div>
                    <label id="establishment-date-label" for="sowing_date">Sowing date <span class="required-mark">*</span></label>
                    <input id="sowing_date" name="sowing_date" type="date" value="{{ old('sowing_date', $field?->sowing_date?->format('Y-m-d')) }}" required>
                    <small id="rice-season-preview" class="field-season-preview">Rice season is determined from this date.</small>
                </div>
                <div><label for="area">Field area (hectares)</label><input id="area" name="area" type="number" step="0.001" min="0.001" max="9999999.999" value="{{ old('area', $field?->area) }}" placeholder="e.g. 0.500"></div>
                <div><label for="crop_maturity">Crop maturity</label><input id="crop_maturity" name="crop_maturity" value="{{ old('crop_maturity', $field?->crop_maturity) }}" maxlength="100" placeholder="e.g. 110–115 days"></div>
            </div>
        </section>
        @if (auth()->user()->canManageAllFields())
            <section class="field-form-section">
                <div class="field-form-section-heading"><span>03</span><div><h2>Personnel assignment</h2><p>Assign the field worker responsible and the supervising personnel.</p></div></div>
                <div class="grid">
                    <div><label for="field_worker_id">Field worker</label><select id="field_worker_id" name="field_worker_id"><option value="">Not assigned</option>@foreach ($fieldWorkers as $worker)<option value="{{ $worker->id }}" @selected((string) old('field_worker_id', $field?->field_worker_id) === (string) $worker->id)>{{ $worker->name }}</option>@endforeach</select></div>
                    <div><label for="field_supervisor_id">Field supervisor</label><select id="field_supervisor_id" name="field_supervisor_id"><option value="">Not assigned</option>@foreach ($fieldSupervisors as $supervisor)<option value="{{ $supervisor->id }}" @selected((string) old('field_supervisor_id', $field?->field_supervisor_id) === (string) $supervisor->id)>{{ $supervisor->name }}</option>@endforeach</select></div>
                    <div class="full-width researcher-picker" id="researcher-picker">
                        <label for="researcher-search">Researchers</label>
                        <div class="researcher-selected" id="researcher-selected" aria-live="polite"></div>
                        <div class="researcher-search-wrap">
                            <input id="researcher-search" type="search" autocomplete="off" placeholder="Search researchers by name..." aria-label="Search researchers">
                            <span aria-hidden="true">⌕</span>
                        </div>
                        <div class="researcher-results" id="researcher-results" hidden role="listbox" aria-label="Researcher search results" aria-multiselectable="true"></div>
                        <small class="muted">Search and select one or more researchers. Select a name again to remove it.</small>
                        <div id="researcher-hidden-inputs"></div>
                    </div>
                </div>
            </section>
        @endif
        <section class="schedule-section" aria-labelledby="field-activities-heading">
            <div>
                <h2 id="field-activities-heading">Field activities</h2>
                <p class="muted" id="activity-date-description">Review the copied activities, adjust individual dates, add field notes, and track completion.</p>
            </div>
            <p class="form-hint muted">Adjust activity dates, add field-specific notes, and mark activities as done. These changes will not modify the shared schedule template.</p>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>DAS</th><th>Activity</th><th>Scheduled date</th><th>Notes</th><th>Done</th><th>Actual completion date</th></tr></thead>
                    <tbody id="field-activity-rows"></tbody>
                </table>
            </div>
        </section>
        <input type="hidden" id="activity_status_json" name="activity_status_json" value="{{ $initialStatus }}">
        <input type="hidden" id="activity_schedule_json" name="activity_schedule_json" value="{{ $initialSchedule }}">
        <div class="field-form-footer"><p class="muted">Required fields are marked with <span class="required-mark">*</span>. Your changes are saved only when you select Save field setup.</p><div class="actions">
            <button type="submit">Save field setup</button>
            <a class="button secondary" href="{{ route('admin.fields.index') }}">Cancel</a>
        </div></div>
    </form>
    <style>
        .researcher-picker { position: relative; }
        .researcher-selected { display:flex; flex-wrap:wrap; gap:.45rem; margin:.35rem 0 .55rem; }
        .researcher-chip { display:inline-flex; align-items:center; gap:.4rem; border:1px solid #b7d6b5; background:#edf7ec; color:#245b2a; border-radius:999px; padding:.35rem .65rem; font-size:.82rem; }
        .researcher-chip button { border:0; background:transparent; color:inherit; padding:0 .1rem; font-size:1rem; line-height:1; cursor:pointer; }
        .researcher-search-wrap { position:relative; }
        .researcher-search-wrap input { width:100%; padding-right:2.4rem; }
        .researcher-search-wrap span { position:absolute; right:.85rem; top:50%; transform:translateY(-50%); color:#718078; font-size:1.2rem; pointer-events:none; }
        .researcher-results { position:absolute; z-index:30; left:0; right:0; top:100%; max-height:230px; overflow:auto; border:1px solid #cbd5ce; border-radius:10px; background:var(--card-bg, #fff); box-shadow:0 12px 28px rgba(0,0,0,.14); }
        .researcher-option { display:flex; align-items:center; gap:.65rem; width:100%; padding:.7rem .85rem; border:0; border-bottom:1px solid rgba(120,140,125,.16); background:transparent; color:inherit; text-align:left; cursor:pointer; }
        .researcher-option:hover,.researcher-option[aria-selected="true"] { background:rgba(46,125,50,.09); }
        .researcher-option:last-child { border-bottom:0; }
        .researcher-empty { padding:.85rem; color:#718078; font-size:.85rem; }
    </style>
    <script>
        (() => {
            const templateSelect = document.getElementById('crop_id');
            const establishmentSelect = document.getElementById('crop_establishment');
            const dateInput = document.getElementById('sowing_date');
            const dateLabel = document.getElementById('establishment-date-label');
            const seasonPreview = document.getElementById('rice-season-preview');
            const activityRows = document.getElementById('field-activity-rows');
            const statusInput = document.getElementById('activity_status_json');
            const scheduleInput = document.getElementById('activity_schedule_json');
            let activities = [];
            let statuses = {};
            try { activities = JSON.parse(scheduleInput.value || '[]'); } catch (_) {}
            try { statuses = JSON.parse(statusInput.value || '{}'); } catch (_) {}

            // Searchable multi-select researcher picker.
            const researcherData = @json($researchers->map(fn ($person) => ['id' => (int) $person->id, 'name' => $person->name])->values());
            const researcherSearch = document.getElementById('researcher-search');
            const researcherResults = document.getElementById('researcher-results');
            const researcherSelected = document.getElementById('researcher-selected');
            const researcherHidden = document.getElementById('researcher-hidden-inputs');
            const selectedResearcherIds = new Set(@json(array_map('intval', old('researcher_ids', $field?->researchers?->pluck('id')->all() ?? []))));
            const renderResearchers = () => {
                researcherSelected.replaceChildren();
                researcherHidden.replaceChildren();
                selectedResearcherIds.forEach(id => {
                    const person = researcherData.find(item => item.id === id);
                    if (!person) return;
                    const chip = document.createElement('span'); chip.className = 'researcher-chip';
                    const name = document.createElement('span'); name.textContent = person.name;
                    const remove = document.createElement('button'); remove.type = 'button'; remove.textContent = '×';
                    remove.setAttribute('aria-label', 'Remove ' + person.name);
                    remove.addEventListener('click', () => { selectedResearcherIds.delete(id); renderResearchers(); renderResearcherResults(); });
                    chip.append(name, remove); researcherSelected.append(chip);
                    const hidden = document.createElement('input'); hidden.type = 'hidden'; hidden.name = 'researcher_ids[]'; hidden.value = String(id); researcherHidden.append(hidden);
                });
                const count = document.createElement('small'); count.className = 'muted';
                count.textContent = selectedResearcherIds.size + ' researcher' + (selectedResearcherIds.size === 1 ? '' : 's') + ' selected';
                researcherSelected.append(count);
            };
            const renderResearcherResults = () => {
                const query = researcherSearch.value.trim().toLocaleLowerCase();
                const matches = researcherData.filter(person => person.name.toLocaleLowerCase().includes(query));
                researcherResults.replaceChildren();
                if (!matches.length) {
                    const empty = document.createElement('div'); empty.className = 'researcher-empty'; empty.textContent = 'No researchers found.';
                    researcherResults.append(empty);
                } else {
                    matches.slice(0, 100).forEach(person => {
                        const option = document.createElement('button'); option.type = 'button'; option.className = 'researcher-option';
                        option.setAttribute('role', 'option'); option.setAttribute('aria-selected', selectedResearcherIds.has(person.id) ? 'true' : 'false');
                        const mark = document.createElement('span'); mark.textContent = selectedResearcherIds.has(person.id) ? '☑' : '□';
                        const name = document.createElement('span'); name.textContent = person.name;
                        option.append(mark, name);
                        option.addEventListener('click', () => {
                            if (selectedResearcherIds.has(person.id)) selectedResearcherIds.delete(person.id);
                            else selectedResearcherIds.add(person.id);
                            renderResearchers(); renderResearcherResults(); researcherSearch.focus();
                        });
                        researcherResults.append(option);
                    });
                }
                researcherResults.hidden = false;
            };
            researcherSearch.addEventListener('focus', renderResearcherResults);
            researcherSearch.addEventListener('input', renderResearcherResults);
            researcherSearch.addEventListener('keydown', event => {
                if (event.key === 'Escape') researcherResults.hidden = true;
            });
            document.addEventListener('click', event => {
                if (!document.getElementById('researcher-picker').contains(event.target)) researcherResults.hidden = true;
            });
            renderResearchers();

            const formatDate = (value) => {
                if (!value) return 'Select establishment date';
                const parts = value.split('-').map(Number);
                return new Intl.DateTimeFormat('en-PH', {
                    year: 'numeric', month: 'short', day: 'numeric', weekday: 'long'
                }).format(new Date(parts[0], parts[1] - 1, parts[2]));
            };
            const todayLocalDate = () => {
                const now = new Date();
                return [now.getFullYear(), String(now.getMonth() + 1).padStart(2, '0'), String(now.getDate()).padStart(2, '0')].join('-');
            };
            let lastEstablishmentDate = dateInput.value || '';
            const save = () => {
                scheduleInput.value = JSON.stringify(activities);
                statusInput.value = JSON.stringify(statuses);
            };
            const rebuildFromTemplate = (preserveExisting = true) => {
                let schedule = [];
                try { schedule = JSON.parse(templateSelect.selectedOptions[0]?.dataset.schedule || '[]'); } catch (_) {}
                const previousByDas = new Map(activities.map(item => [String(Number(item.das)), item]));
                const nextStatuses = {};
                activities = schedule.map(item => {
                    const key = String(Number(item.das));
                    const previous = previousByDas.get(key);
                    const sameActivity = previous && previous.activity === item.activity;
                    const parts = (dateInput.value || '').split('-').map(Number);
                    let dateString = '';
                    if (parts.length === 3 && parts.every(Boolean)) {
                        const date = new Date(parts[0], parts[1] - 1, parts[2]);
                        date.setDate(date.getDate() + Number(item.das));
                        dateString = [date.getFullYear(), String(date.getMonth()+1).padStart(2,'0'), String(date.getDate()).padStart(2,'0')].join('-');
                    }
                    const keep = preserveExisting && sameActivity;
                    if (keep && statuses[key]) nextStatuses[key] = statuses[key];
                    return {
                        das: Number(item.das),
                        activity: item.activity,
                        scheduled_date: keep ? (previous.scheduled_date || dateString) : dateString,
                        notes: keep ? (previous.notes || '') : ''
                    };
                });
                statuses = nextStatuses;
            };
            const render = () => {
                dateLabel.textContent = establishmentSelect.value === 'Transplanting' ? 'Transplanting date' : 'Sowing date';
                if (dateInput.value) {
                    const [year, month] = dateInput.value.split('-').map(Number);
                    const dry = month >= 11 || month <= 4;
                    const seasonYear = month >= 11 ? year + 1 : year;
                    seasonPreview.textContent = (dry ? 'Dry' : 'Wet') + ' Season ' + seasonYear + ' (based on establishment date)';
                } else {
                    seasonPreview.textContent = 'Rice season is determined automatically from this date.';
                }
                activityRows.replaceChildren();
                activities.forEach((item, index) => {
                    const key = String(Number(item.das));
                    statuses[key] = statuses[key] || { done: false };
                    const status = statuses[key];
                    const row = document.createElement('tr');
                    const das = document.createElement('td'); das.textContent = item.das + ' days';
                    const name = document.createElement('td'); name.textContent = item.activity;
                    const dateCell = document.createElement('td');
                    const date = document.createElement('input'); date.type = 'date'; date.value = item.scheduled_date || '';
                    date.setAttribute('aria-label', 'Scheduled date for ' + item.activity);
                    const dateLabelText = document.createElement('small'); dateLabelText.className = 'muted'; dateLabelText.textContent = formatDate(date.value);
                    date.addEventListener('change', () => { activities[index].scheduled_date = date.value; dateLabelText.textContent = formatDate(date.value); save(); });
                    dateCell.append(date, dateLabelText);
                    const notesCell = document.createElement('td');
                    const notes = document.createElement('textarea'); notes.rows = 2; notes.style.minHeight = '64px'; notes.style.minWidth = '190px'; notes.style.fontFamily = 'inherit'; notes.style.fontSize = '13px';
                    notes.value = item.notes || ''; notes.placeholder = 'Add notes...'; notes.setAttribute('aria-label', 'Notes for ' + item.activity);
                    notes.addEventListener('input', () => { activities[index].notes = notes.value; save(); });
                    notesCell.append(notes);
                    const doneCell = document.createElement('td');
                    const done = document.createElement('input'); done.type = 'checkbox'; done.checked = Boolean(status.done);
                    done.setAttribute('aria-label', 'Mark ' + item.activity + ' as done');
                    done.addEventListener('change', () => {
                        statuses[key] = {
                            ...statuses[key],
                            done: done.checked,
                            completed_at: done.checked ? (statuses[key]?.completed_at || todayLocalDate()) : null
                        };
                        render();
                    });
                    doneCell.append(done);

                    const completedCell = document.createElement('td');
                    const completedDate = document.createElement('input');
                    completedDate.type = 'date';
                    completedDate.value = status.completed_at || '';
                    completedDate.disabled = !status.done;
                    completedDate.setAttribute('aria-label', 'Actual completion date for ' + item.activity);
                    completedDate.addEventListener('change', () => {
                        statuses[key] = { ...statuses[key], completed_at: completedDate.value || null };
                        save();
                    });
                    completedCell.append(completedDate);
                    row.append(das, name, dateCell, notesCell, doneCell, completedCell);
                    activityRows.append(row);
                });
                save();
            };
            templateSelect.addEventListener('change', () => { rebuildFromTemplate(false); render(); });
            dateInput.addEventListener('change', () => {
                const previousParts = lastEstablishmentDate.split('-').map(Number);
                const previousBase = previousParts.length === 3 && previousParts.every(Boolean)
                    ? new Date(previousParts[0], previousParts[1] - 1, previousParts[2])
                    : null;
                const nextParts = dateInput.value.split('-').map(Number);
                const nextBase = nextParts.length === 3 && nextParts.every(Boolean)
                    ? new Date(nextParts[0], nextParts[1] - 1, nextParts[2])
                    : null;
                const dayShift = previousBase && nextBase
                    ? Math.round((nextBase - previousBase) / 86400000)
                    : 0;

                activities = activities.map(item => {
                    let scheduled = item.scheduled_date || '';

                    if (!nextBase) {
                        scheduled = '';
                    } else if (!previousBase) {
                        // First establishment date selection: populate every activity from its DAS.
                        const activityDate = new Date(nextBase);
                        activityDate.setDate(activityDate.getDate() + Number(item.das));
                        scheduled = [
                            activityDate.getFullYear(),
                            String(activityDate.getMonth() + 1).padStart(2, '0'),
                            String(activityDate.getDate()).padStart(2, '0')
                        ].join('-');
                    } else if (scheduled && dayShift !== 0) {
                        // Keep any field-specific date adjustments when the base date changes.
                        const parts = scheduled.split('-').map(Number);
                        const shifted = new Date(parts[0], parts[1] - 1, parts[2]);
                        shifted.setDate(shifted.getDate() + dayShift);
                        scheduled = [
                            shifted.getFullYear(),
                            String(shifted.getMonth() + 1).padStart(2, '0'),
                            String(shifted.getDate()).padStart(2, '0')
                        ].join('-');
                    }

                    return { ...item, scheduled_date: scheduled };
                });

                lastEstablishmentDate = dateInput.value || '';
                render();
            });
            establishmentSelect.addEventListener('change', render);
            render();
        })();
    </script>
@endsection
