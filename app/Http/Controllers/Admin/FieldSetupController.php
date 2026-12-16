<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CropTemplate;
use App\Models\FieldSetup;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\FieldActivityAudit;
use App\Services\FieldActivitySchedule;
use App\Services\RiceCroppingSeason;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FieldSetupController extends Controller
{
    public function summary(Request $request): View
    {
        Gate::authorize('viewAny', FieldSetup::class);
        $user = $request->user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'template' => ['nullable', 'string', 'exists:crop_templates,id'],
            'establishment' => ['nullable', 'string', 'max:100'],
            'month' => ['nullable', 'date_format:Y-m'],
            'season' => ['nullable', 'in:Dry,Wet'],
            'season_year' => ['nullable', 'integer', 'min:2000', 'max:2200'],
            'status' => ['nullable', 'in:pending,done,all'],
        ]);
        $statusFilter = $filters['status'] ?? 'pending';
        $today = Carbon::now('Asia/Manila')->startOfDay();
        $currentSeason = app(RiceCroppingSeason::class)->current($today);
        $selectedSeason = $filters['season'] ?? $currentSeason['season'];
        $selectedSeasonYear = (int) ($filters['season_year'] ?? $currentSeason['season_year']);
        $seasonStart = $selectedSeason === 'Dry'
            ? Carbon::create($selectedSeasonYear - 1, 11, 1, 0, 0, 0, 'Asia/Manila')
            : Carbon::create($selectedSeasonYear, 5, 1, 0, 0, 0, 'Asia/Manila');
        $seasonEnd = $seasonStart->copy()->addMonths(5)->endOfMonth();
        $isCurrentSeason = $selectedSeason === $currentSeason['season'] && $selectedSeasonYear === $currentSeason['season_year'];
        $fallbackMonth = $isCurrentSeason ? $today->copy()->startOfMonth() : $seasonStart->copy();
        $requestedMonth = isset($filters['month'])
            ? Carbon::createFromFormat('!Y-m', $filters['month'], 'Asia/Manila')
            : $fallbackMonth->copy();
        // Keep the calendar inside the selected six-month rice season.
        $selectedMonth = $requestedMonth->lt($seasonStart) || $requestedMonth->gt($seasonEnd)
            ? $fallbackMonth->copy()
            : $requestedMonth;
        $monthStart = $selectedMonth->copy()->startOfMonth();
        $monthEnd = $selectedMonth->copy()->endOfMonth();

        $query = FieldSetup::query()
            ->with(['cropTemplate', 'fieldWorker', 'fieldSupervisor'])
            ->when($user->isFieldWorker(), fn ($builder) => $builder->where('field_worker_id', $user->id))
            ->when($filters['search'] ?? null, function ($builder, $search): void {
                $builder->where(function ($nested) use ($search): void {
                    $nested->where('field_name', 'like', "%{$search}%")
                        ->orWhere('project_code', 'like', "%{$search}%")
                        ->orWhere('variety', 'like', "%{$search}%")
                        ->orWhere('block', 'like', "%{$search}%")
                        ->orWhere('plot', 'like', "%{$search}%");
                });
            })
            ->when($filters['template'] ?? null, fn ($builder, $template) => $builder->where('crop_id', $template))
            ->when($filters['establishment'] ?? null, fn ($builder, $method) => $builder->where('crop_establishment', $method))
            ->where('season', $selectedSeason)
            ->where('season_year', $selectedSeasonYear);

        $fields = $query->orderBy('field_name')->get();
        $activities = collect();
        $allPending = 0;
        $allCompleted = 0;
        $overdueCount = 0;
        $dueTodayCount = 0;
        $upcomingCount = 0;
        $nextSevenDays = $today->copy()->addDays(7)->endOfDay();
        $monthPending = 0;
        $monthCompleted = 0;

        foreach ($fields as $field) {
            foreach ($field->activity_schedule ?? [] as $activity) {
                if (empty($activity['scheduled_date'])) {
                    continue;
                }
                $das = (string) (int) ($activity['das'] ?? -1);
                $status = $field->activity_status[$das] ?? [];
                $done = in_array($status['done'] ?? false, [true, 1, '1'], true);
                $date = Carbon::parse($activity['scheduled_date'], 'Asia/Manila')->startOfDay();
                if ($done) {
                    $allCompleted++;
                } else {
                    $allPending++;
                    if ($date->lt($today)) {
                        $overdueCount++;
                    }
                    if ($date->equalTo($today)) {
                        $dueTodayCount++;
                    }
                    if ($date->gt($today) && $date->lte($nextSevenDays)) {
                        $upcomingCount++;
                    }
                }
                if ($date->betweenIncluded($monthStart, $monthEnd)) {
                    $done ? $monthCompleted++ : $monthPending++;
                    if ($statusFilter === 'all' || ($statusFilter === 'done' && $done) || ($statusFilter === 'pending' && ! $done)) {
                        $activities->push([
                            'field' => $field,
                            'activity' => $activity['activity'] ?? 'Untitled activity',
                            'date' => $date,
                            'notes' => $activity['notes'] ?? '',
                            'done' => $done,
                            'is_overdue' => ! $done && $date->lt($today),
                            'is_today' => ! $done && $date->equalTo($today),
                        ]);
                    }
                }
            }
        }

        $activityDays = $activities->groupBy(fn ($item) => $item['date']->toDateString());
        $calendarStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);
        $calendarWeeks = collect();
        for ($weekStart = $calendarStart->copy(); $weekStart->lte($calendarEnd); $weekStart->addWeek()) {
            $week = collect();
            for ($day = 0; $day < 7; $day++) {
                $date = $weekStart->copy()->addDays($day);
                $dayItems = $activityDays->get($date->toDateString(), collect());
                $week->push([
                    'date' => $date->copy(),
                    'in_month' => $date->month === $selectedMonth->month,
                    'items' => $dayItems,
                    'pending' => $dayItems->where('done', false)->count(),
                    'done' => $dayItems->where('done', true)->count(),
                ]);
            }
            $calendarWeeks->push($week);
        }

        $templates = CropTemplate::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.fields.summary', [
            'calendarWeeks' => $calendarWeeks,
            'templates' => $templates,
            'filters' => $filters,
            'selectedMonth' => $selectedMonth,
            'seasonStart' => $seasonStart,
            'seasonEnd' => $seasonEnd,
            'isCurrentSeason' => $isCurrentSeason,
            'currentSeason' => $currentSeason,
            'selectedSeason' => $selectedSeason,
            'selectedSeasonYear' => $selectedSeasonYear,
            'hasMonthActivities' => $activities->isNotEmpty(),
            'totalFields' => $fields->count(),
            'allPending' => $allPending,
            'allCompleted' => $allCompleted,
            'overdueCount' => $overdueCount,
            'dueTodayCount' => $dueTodayCount,
            'upcomingCount' => $upcomingCount,
            'monthPending' => $monthPending,
            'monthCompleted' => $monthCompleted,
            'monthActivityTotal' => $monthPending + $monthCompleted,
            'completionPercent' => ($allPending + $allCompleted) > 0 ? (int) round($allCompleted / ($allPending + $allCompleted) * 100) : 0,
            'today' => $today,
        ]);
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', FieldSetup::class);

        $currentSeason = app(RiceCroppingSeason::class)->current();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'season' => ['nullable', 'in:Dry,Wet,all'],
            'season_year' => ['nullable', 'integer', 'min:2000', 'max:2200'],
            'template' => ['nullable', 'string', 'exists:crop_templates,id'],
            'establishment' => ['nullable', 'string', 'max:100'],
        ]);
        $selectedSeason = $filters['season'] ?? 'all';
        $selectedYear = $filters['season_year'] ?? 'all';

        $baseQuery = FieldSetup::query()
            ->with(['cropTemplate', 'fieldWorker', 'fieldSupervisor'])
            ->when($request->user()->isFieldWorker(), fn ($query) => $query->where('field_worker_id', $request->user()->id))
            ->when(($filters['search'] ?? '') !== '', function ($query) use ($filters): void {
                $search = $filters['search'];
                $query->where(function ($nested) use ($search): void {
                    $nested->where('field_name', 'like', "%{$search}%")
                        ->orWhere('project_code', 'like', "%{$search}%")
                        ->orWhere('variety', 'like', "%{$search}%")
                        ->orWhere('block', 'like', "%{$search}%")
                        ->orWhere('plot', 'like', "%{$search}%");
                });
            })
            ->when($selectedSeason !== 'all', fn ($query) => $query->where('season', $selectedSeason))
            ->when($selectedYear !== 'all', fn ($query) => $query->where('season_year', (int) $selectedYear))
            ->when($filters['template'] ?? null, fn ($query, $template) => $query->where('crop_id', $template))
            ->when($filters['establishment'] ?? null, fn ($query, $method) => $query->where('crop_establishment', $method));

        // Calculate summary figures from the same filtered records shown in the table.
        $filteredFields = (clone $baseQuery)->get();
        $activityTotals = ['done' => 0, 'pending' => 0];
        foreach ($filteredFields as $field) {
            foreach ($field->activity_schedule ?? [] as $activity) {
                $das = (string) (int) ($activity['das'] ?? -1);
                $isDone = in_array($field->activity_status[$das]['done'] ?? false, [true, 1, '1'], true);
                $activityTotals[$isDone ? 'done' : 'pending']++;
            }
        }

        $fields = (clone $baseQuery)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $years = FieldSetup::query()
            ->when($request->user()->isFieldWorker(), fn ($query) => $query->where('field_worker_id', $request->user()->id))
            ->whereNotNull('season_year')
            ->distinct()
            ->orderByDesc('season_year')
            ->pluck('season_year')
            ->map(fn ($year) => (string) $year);

        $years = $years->merge(collect(range($currentSeason['season_year'] - 3, $currentSeason['season_year'] + 2))->map(fn ($year) => (string) $year))
            ->unique()->sortDesc()->values();

        return view('admin.fields.index', [
            'fields' => $fields,
            'filters' => $filters,
            'selectedSeason' => $selectedSeason,
            'selectedYear' => (string) $selectedYear,
            'currentSeason' => $currentSeason,
            'years' => $years,
            'templates' => CropTemplate::query()->orderBy('name')->get(['id', 'name']),
            'totalFields' => $filteredFields->count(),
            'totalActivities' => $activityTotals['done'] + $activityTotals['pending'],
            'completedActivities' => $activityTotals['done'],
            'pendingActivities' => $activityTotals['pending'],
            'completionPercent' => array_sum($activityTotals) > 0 ? (int) round($activityTotals['done'] / array_sum($activityTotals) * 100) : 0,
        ]);
    }

    public function show(Request $request, string $id): View
    {
        $field = $this->findForUser($request, $id);
        Gate::authorize('view', $field);

        $activityAuditLogs = AuditLog::query()
            ->where('subject_type', 'field_setup')
            ->where('subject_id', $field->id)
            ->where('action', 'field.activity_status_changed')
            ->latest('created_at')
            ->limit(200)
            ->get();

        return view('admin.fields.show', [
            'field' => $field->load(['cropTemplate', 'fieldWorker', 'fieldSupervisor', 'researchers']),
            'activityAuditLogs' => $activityAuditLogs,
        ]);
    }

    public function updateActivity(Request $request, string $id, int $das, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canUpdateFieldActivities(), 403);
        $field = $this->findForUser($request, $id);
        Gate::authorize('view', $field);
        $data = $request->validate(['done' => ['required', 'boolean'], 'notes' => ['nullable', 'string', 'max:2000']]);
        $schedule = $field->activity_schedule ?? [];
        $index = collect($schedule)->search(fn (array $item) => (int) ($item['das'] ?? -1) === $das);
        abort_if($index === false, 404);
        DB::transaction(function () use ($field, $schedule, $index, $data, $user, $auditLogger): void {
            $before = $field->activity_status ?? [];
            $activity = $schedule[$index];
            $activity['notes'] = $data['notes'] ?? '';
            $schedule[$index] = $activity;
            $key = (string) (int) $activity['das'];
            $status = $before[$key] ?? [];
            $status['done'] = (bool) $data['done'];
            $status['completed_at'] = $status['done'] ? ($status['completed_at'] ?? now('Asia/Manila')->toDateString()) : null;
            $after = [...$before, $key => $status];
            $field->update(['activity_schedule' => array_values($schedule), 'activity_status' => $after]);
            app(FieldActivityAudit::class)->recordChanges($field->refresh(), $before, $after, $user, 'web');
            $auditLogger->record('field.activity_note_updated', 'field_setup', $field->id, 'Updated notes for '.$activity['activity'].' (DAS '.$key.').', $user, ['das'=>$key,'activity'=>$activity['activity'],'source'=>'web']);
        });
        return redirect()->route('admin.fields.show', $field->id)->with('status', 'Activity updated.');
    }

    public function create(): View
    {
        Gate::authorize('create', FieldSetup::class);

        return view('admin.fields.form', ['field' => null, ...$this->formData()]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('create', FieldSetup::class);
        $data = $this->validatedData($request);
        $researcherIds = $data['researcher_ids'] ?? [];
        unset($data['researcher_ids']);
        $user = $request->user();
        if ($user->isFieldWorker()) {
            $data['field_worker_id'] = $user->id;
        }
        $field = DB::transaction(function () use ($data, $researcherIds, $user, $auditLogger): FieldSetup {
            $selectedTemplate = CropTemplate::query()->findOrFail($data['crop_id']);
            $field = FieldSetup::create($data + [
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'crop_template_version' => $selectedTemplate->current_version,
            ]);

            $field->researchers()->sync($researcherIds);
            $auditLogger->record(
                'field.created',
                'field_setup',
                $field->id,
                'Created a field setup.',
                $user,
                $this->auditSummary($field),
            );

            return $field;
        });

        return redirect()->route('admin.fields.index')->with('status', 'Field setup created.');
    }

    public function edit(Request $request, string $id): View
    {
        $field = $this->findForUser($request, $id);
        Gate::authorize('update', $field);

        return view('admin.fields.form', [
            'field' => $field,
            ...$this->formData(),
        ]);
    }

    public function update(Request $request, string $id, AuditLogger $auditLogger): RedirectResponse
    {
        $field = $this->findForUser($request, $id);
        Gate::authorize('update', $field);
        $data = $this->validatedData($request);
        if ($request->user()->isFieldWorker()) {
            unset($data['field_worker_id'], $data['field_supervisor_id']);
        }

        $researcherIds = $data['researcher_ids'] ?? [];
        unset($data['researcher_ids']);
        DB::transaction(function () use ($field, $data, $researcherIds, $request, $auditLogger): void {
            $before = $this->auditSummary($field);
            $activityStatusBefore = $field->activity_status ?? [];
            if ($data['crop_id'] !== $field->crop_id) {
                $data['crop_template_version'] = CropTemplate::query()->findOrFail($data['crop_id'])->current_version;
            }
            $assignmentBefore = [
                'user_id' => $field->user_id,
                'field_worker_id' => $field->field_worker_id,
                'field_supervisor_id' => $field->field_supervisor_id,
            ];
            $field->update($data);
            $field->researchers()->sync($researcherIds);
            $assignmentAfter = [
                'user_id' => $field->user_id,
                'field_worker_id' => $field->field_worker_id,
                'field_supervisor_id' => $field->field_supervisor_id,
            ];
            if ($assignmentBefore !== $assignmentAfter) {
                $auditLogger->record(
                    'field.assignments_changed',
                    'field_setup',
                    $field->id,
                    'Changed field ownership, field worker, and/or supervisor assignments.',
                    $request->user(),
                    [
                        'field_name' => $field->field_name,
                        'old_field_owner_id' => $assignmentBefore['user_id'],
                        'new_field_owner_id' => $assignmentAfter['user_id'],
                        'old_field_worker_id' => $assignmentBefore['field_worker_id'],
                        'new_field_worker_id' => $assignmentAfter['field_worker_id'],
                        'old_field_supervisor_id' => $assignmentBefore['field_supervisor_id'],
                        'new_field_supervisor_id' => $assignmentAfter['field_supervisor_id'],
                        'channel' => 'web',
                    ],
                );
            }
            app(FieldActivityAudit::class)->recordChanges(
                $field->refresh(),
                $activityStatusBefore,
                $field->activity_status ?? [],
                $request->user(),
                'web',
            );
            $auditLogger->record(
                'field.updated',
                'field_setup',
                $field->id,
                'Updated a field setup.',
                $request->user(),
                ['before' => $before, 'after' => $this->auditSummary($field->refresh())],
            );
        });

        return redirect()->route('admin.fields.index')->with('status', 'Field setup updated.');
    }

    public function destroy(Request $request, string $id, AuditLogger $auditLogger): RedirectResponse
    {
        $field = $this->findForUser($request, $id);
        Gate::authorize('delete', $field);

        DB::transaction(function () use ($field, $request, $auditLogger): void {
            $summary = $this->auditSummary($field);
            $field->delete();
            $auditLogger->record(
                'field.deleted',
                'field_setup',
                $field->id,
                'Deleted a field setup.',
                $request->user(),
                $summary,
            );
        });

        return redirect()->route('admin.fields.index')->with('status', 'Field setup deleted.');
    }

    private function findForUser(Request $request, string $id): FieldSetup
    {
        return FieldSetup::query()
            ->findOrFail($id);
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'field_name' => ['required', 'string', 'max:255'],
            'researcher_name' => ['nullable', 'string', 'max:255'],
            'variety' => ['nullable', 'string', 'max:255'],
            'seed_class' => ['nullable', 'string', 'max:100'],
            'block' => ['nullable', 'string', 'max:100'],
            'plot' => ['nullable', 'string', 'max:100'],
            'crop_establishment' => ['required', 'string', 'max:100'],
            'crop_id' => ['required', 'string', 'exists:crop_templates,id'],
            'area' => ['nullable', 'numeric', 'min:0', 'max:9999999.999'],
            'sowing_date' => ['required', 'date'],
            'crop_maturity' => ['nullable', 'string', 'max:100'],
            'field_worker_id' => ['nullable', 'integer', 'exists:users,id'],
            'field_supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
            'researcher_ids' => ['sometimes', 'array'],
            'researcher_ids.*' => ['integer', 'distinct', 'exists:users,id'],
            'project_code' => ['nullable', 'string', 'max:100'],
            'activity_status_json' => ['nullable', 'string', 'max:65535'],
        ]);

        $activityStatus = null;
        $activityStatusJson = $data['activity_status_json'] ?? '';
        if ($request->has('activity_status_json') && $activityStatusJson !== '') {
            try {
                $decodedStatus = json_decode($activityStatusJson, flags: JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                throw ValidationException::withMessages(['activity_status_json' => 'Activity status must be valid JSON.']);
            }

            if (! is_object($decodedStatus)) {
                throw ValidationException::withMessages(['activity_status_json' => 'Activity status must be a JSON object keyed by DAS.']);
            }

            $activityStatus = json_decode($activityStatusJson, true, 512, JSON_THROW_ON_ERROR);
            Validator::make(['status' => $activityStatus], [
                'status' => ['array'],
                'status.*' => ['array'],
                'status.*.done' => ['required', 'boolean'],
                'status.*.remarks' => ['nullable', 'string', 'max:2000'],
                'status.*.completed_at' => ['nullable', 'date_format:Y-m-d'],
            ])->validate();

            // DAS keys must refer to activities in the selected schedule template.
            $templateForStatus = CropTemplate::query()->findOrFail($data['crop_id']);
            $validDasKeys = collect($templateForStatus->schedule ?? [])
                ->pluck('das')
                ->map(fn ($das) => (string) (int) $das)
                ->all();

            foreach (array_keys($activityStatus) as $dasKey) {
                if (! in_array((string) $dasKey, $validDasKeys, true)) {
                    throw ValidationException::withMessages([
                        'activity_status_json' => "Activity status contains DAS '{$dasKey}', which is not present in the selected schedule template.",
                    ]);
                }
            }
        }

        unset($data['activity_status_json']);
        if ($activityStatus !== null) {
            $data['activity_status'] = $activityStatus;
        }

        $this->validateAssignments($data);

        $template = CropTemplate::query()->findOrFail($data['crop_id']);
        $data['study'] = $template->name;
        $riceSeason = app(RiceCroppingSeason::class)->fromDate($data['sowing_date']);
        $data['season'] = $riceSeason['season'];
        $data['season_year'] = $riceSeason['season_year'];

        $templateActivities = collect($template->schedule ?? [])->keyBy(fn ($item) => (string) (int) $item['das']);
        if (! $request->has('activity_schedule_json')) {
            $data['activity_schedule'] = app(FieldActivitySchedule::class)->build($template, $data['sowing_date']);

            return $data;
        }

        $scheduleJson = $request->input('activity_schedule_json', '[]');
        try {
            $submittedSchedule = json_decode($scheduleJson, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw ValidationException::withMessages(['activity_schedule_json' => 'Activity schedule must be valid JSON.']);
        }
        if (! is_array($submittedSchedule) || ! array_is_list($submittedSchedule)) {
            throw ValidationException::withMessages(['activity_schedule_json' => 'Activity schedule must be a list.']);
        }
        $seen = [];
        $schedule = [];
        foreach ($submittedSchedule as $item) {
            if (! is_array($item) || ! isset($item['das'], $item['activity'], $item['scheduled_date'])) {
                throw ValidationException::withMessages(['activity_schedule_json' => 'Each activity needs a DAS, description, and scheduled date.']);
            }
            $das = filter_var($item['das'], FILTER_VALIDATE_INT);
            $key = (string) $das;
            if ($das === false || ! $templateActivities->has($key) || isset($seen[$key]) || (string) $item['activity'] !== (string) $templateActivities[$key]['activity']) {
                throw ValidationException::withMessages(['activity_schedule_json' => 'Activities must match the selected template without duplicates.']);
            }
            $date = Validator::make(['date' => $item['scheduled_date']], ['date' => ['required', 'date']])->validate()['date'];
            $notes = $item['notes'] ?? '';
            Validator::make(['notes' => $notes], ['notes' => ['nullable', 'string', 'max:2000']])->validate();
            $seen[$key] = true;
            $schedule[] = [
                'das' => $das,
                'activity' => (string) $item['activity'],
                'scheduled_date' => Carbon::parse($date)->toDateString(),
                'notes' => $notes ?: '',
            ];
        }
        if (count($schedule) !== $templateActivities->count()) {
            throw ValidationException::withMessages(['activity_schedule_json' => 'All activities from the selected template must be included.']);
        }
        $data['activity_schedule'] = $schedule;

        return $data;
    }

    /** @return array{templates: Collection<int, CropTemplate>, fieldWorkers: Collection<int, User>, fieldSupervisors: Collection<int, User>} */
    private function formData(): array
    {
        return [
            'templates' => CropTemplate::orderBy('name')->get(),
            'fieldWorkers' => User::query()->where('is_active', true)->where('role', User::ROLE_JOB_ORDER)->orderBy('name')->get(),
            'fieldSupervisors' => User::query()->where('is_active', true)->whereIn('role', [User::ROLE_DIVISION_HEAD, User::ROLE_PERMANENT, User::ROLE_COS])->orderBy('name')->get(),
            'researchers' => User::query()->where('is_active', true)->orderBy('name')->get(),
        ];
    }

    /** @param array<string, mixed> $data */
    private function validateAssignments(array $data): void
    {
        if (($data['field_worker_id'] ?? null) !== null && ! User::query()->whereKey($data['field_worker_id'])->where('role', User::ROLE_JOB_ORDER)->exists()) {
            throw ValidationException::withMessages(['field_worker_id' => 'The field worker must have the Job Order role.']);
        }

        if (($data['field_supervisor_id'] ?? null) !== null && ! User::query()->whereKey($data['field_supervisor_id'])->whereIn('role', [User::ROLE_DIVISION_HEAD, User::ROLE_PERMANENT, User::ROLE_COS])->exists()) {
            throw ValidationException::withMessages(['field_supervisor_id' => 'The field supervisor must be a Division Head, Permanent, or COS user.']);
        }

        foreach ($data['researcher_ids'] ?? [] as $researcherId) {
            if (! User::query()->whereKey($researcherId)->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['researcher_ids' => 'Researchers must be active system users.']);
            }
        }
    }

    /**
     * @return array<string, string|null>
     */
    private function auditSummary(FieldSetup $field): array
    {
        return [
            'field_name' => $field->field_name,
            'project_code' => $field->project_code,
            'crop_id' => $field->crop_id,
        ];
    }
}
