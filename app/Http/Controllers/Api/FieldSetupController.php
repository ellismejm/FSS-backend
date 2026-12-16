<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FieldSetup;
use App\Services\AuditLogger;
use App\Services\FieldActivitySchedule;
use App\Services\RiceCroppingSeason;
use App\Models\CropTemplate;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class FieldSetupController extends Controller
{
    public function personnel(Request $request): JsonResponse
    {
        abort_unless(! $request->user()->isFieldWorker(), 403);
        $active = User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'role']);
        return response()->json(['data' => [
            'fieldWorkers' => $active->where('role', User::ROLE_JOB_ORDER)->values(),
            'fieldSupervisors' => $active->whereIn('role', [User::ROLE_DIVISION_HEAD, User::ROLE_PERMANENT, User::ROLE_COS])->values(),
            'researchers' => $active->values(),
        ]]);
    }

    public function index(Request $request): JsonResponse
    {
        $fields = FieldSetup::query()
            ->when(
                ! $request->user()->canManageAllFields() && $request->user()->role !== \App\Models\User::ROLE_DIVISION_HEAD,
                fn ($query) => $query->where('field_worker_id', $request->user()->id),
            )
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['data' => $fields->map(fn (FieldSetup $field) => $this->toApiArray($field))]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $field = $this->findForUser($request, $id);
        Gate::authorize('view', $field);

        return response()->json(['data' => $this->toApiArray($field)]);
    }

    public function updateActivity(Request $request, string $id, int $das, AuditLogger $auditLogger): JsonResponse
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
            app(\App\Services\FieldActivityAudit::class)->recordChanges($field->refresh(), $before, $after, $user, 'mobile_api');
            $auditLogger->record('field.activity_note_updated', 'field_setup', $field->id, 'Updated notes for '.$activity['activity'].' (DAS '.$key.').', $user, ['das'=>$key,'activity'=>$activity['activity'],'source'=>'mobile_api']);
        });
        return response()->json(['data' => $this->toApiArray($field->refresh())]);
    }

    public function store(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        Gate::authorize('create', FieldSetup::class);
        $data = $this->validatedData($request);
        $data['id'] = $request->validate(['id' => ['required', 'string', 'max:80', Rule::unique('field_setups', 'id')]])['id'];
        $data['user_id'] = $request->user()->id;
        $data['field_worker_id'] = $data['field_worker_id'] ?? ($request->user()->isFieldWorker() ? $request->user()->id : null);
        $field = DB::transaction(function () use ($data, $request, $auditLogger): FieldSetup {
            $data['crop_template_version'] = CropTemplate::query()->findOrFail($data['crop_id'])->current_version;
            $researcherIds = $data['researcher_ids'] ?? [];
            unset($data['researcher_ids']);
            $field = FieldSetup::create($data);
            $field->researchers()->sync($researcherIds);
            $auditLogger->record(
                'field.created',
                'field_setup',
                $field->id,
                'Created a field setup through the mobile API.',
                $request->user(),
                $this->auditSummary($field),
            );

            return $field;
        });

        return response()->json(['data' => $this->toApiArray($field)], 201);
    }

    public function update(Request $request, string $id, AuditLogger $auditLogger): JsonResponse
    {
        $field = $this->findForUser($request, $id);
        Gate::authorize('update', $field);
        DB::transaction(function () use ($field, $request, $auditLogger): void {
            $before = $this->auditSummary($field);
            $activityStatusBefore = $field->activity_status ?? [];
            $data = $this->validatedData($request);
            $researcherIds = $data['researcher_ids'] ?? [];
            unset($data['researcher_ids']);
            if ($request->user()->isFieldWorker()) {
                unset($data['field_worker_id'], $data['field_supervisor_id']);
            }

            // Older mobile builds send only the done flag and remarks. Do not let
            // those clients erase a completion date already recorded by the web UI.
            foreach ($data['activity_status'] ?? [] as $das => &$status) {
                $previousStatus = $activityStatusBefore[(string) $das] ?? [];
                if (! ($status['done'] ?? false)) {
                    $status['completed_at'] = null;
                } elseif (empty($status['completed_at']) && ! empty($previousStatus['completed_at'])) {
                    $status['completed_at'] = $previousStatus['completed_at'];
                } elseif (empty($status['completed_at'])) {
                    $status['completed_at'] = now('Asia/Manila')->toDateString();
                }
            }
            unset($status);

            // Preserve field-specific date adjustments and notes when the mobile
            // client edits other field details without changing its template.
            if ($data['crop_id'] === $field->crop_id) {
                $schedule = $field->activity_schedule ?? [];
                $manila = new \DateTimeZone('Asia/Manila');
                $oldDateValue = substr((string) $field->getRawOriginal('sowing_date'), 0, 10);
                $oldDate = new \DateTimeImmutable($oldDateValue, $manila);
                $newDate = new \DateTimeImmutable($data['sowing_date'], $manila);
                $dayShift = (int) $oldDate->diff($newDate)->format('%r%a');

                // If the establishment date changes on mobile, move the existing
                // field-specific schedule by the same number of days. Preserve notes,
                // activity labels, and any custom date offsets relative to the base date.
                if ($dayShift !== 0) {
                    $schedule = collect($schedule)->map(function (array $activity) use ($dayShift): array {
                        if (! empty($activity['scheduled_date'])) {
                            $activity['scheduled_date'] = \Illuminate\Support\Carbon::parse(
                                $activity['scheduled_date'],
                                'Asia/Manila',
                            )->addDays($dayShift)->toDateString();
                        }

                        return $activity;
                    })->all();
                }

                $data['activity_schedule'] = $request->has('activitySchedule')
                    ? $data['activity_schedule']
                    : ($schedule ?: app(\App\Services\FieldActivitySchedule::class)
                        ->build(CropTemplate::query()->findOrFail($data['crop_id']), $data['sowing_date']));
                $data['crop_template_version'] = $field->crop_template_version;
            } else {
                $data['crop_template_version'] = CropTemplate::query()->findOrFail($data['crop_id'])->current_version;
            }
            $field->update($data);
            $field->researchers()->sync($researcherIds);
            app(\App\Services\FieldActivityAudit::class)->recordChanges(
                $field->refresh(),
                $activityStatusBefore,
                $field->activity_status ?? [],
                $request->user(),
                'mobile_api',
            );
            $auditLogger->record(
                'field.updated',
                'field_setup',
                $field->id,
                'Updated a field setup through the mobile API.',
                $request->user(),
                ['before' => $before, 'after' => $this->auditSummary($field->refresh())],
            );
        });

        return response()->json(['data' => $this->toApiArray($field->refresh())]);
    }

    public function destroy(Request $request, string $id, AuditLogger $auditLogger): Response
    {
        $field = $this->findForUser($request, $id);
        abort_unless($request->user()->canManageAllFields(), 403);
        DB::transaction(function () use ($field, $request, $auditLogger): void {
            $summary = $this->auditSummary($field);
            $field->delete();
            $auditLogger->record(
                'field.deleted',
                'field_setup',
                $field->id,
                'Deleted a field setup through the mobile API.',
                $request->user(),
                $summary,
            );
        });

        return response()->noContent();
    }

    private function findForUser(Request $request, string $id): FieldSetup
    {
        return FieldSetup::query()
            ->when(
                ! $request->user()->canManageAllFields()
                    && $request->user()->role !== \App\Models\User::ROLE_DIVISION_HEAD,
                fn ($query) => $query->where('field_worker_id', $request->user()->id),
            )
            ->findOrFail($id);
    }

    private function validatedData(Request $request): array
    {
        $validated = $request->validate([
            'fieldName' => ['required', 'string', 'max:255'],
            'researcherName' => ['nullable', 'string', 'max:255'],
            'researcherIds' => ['sometimes', 'array'],
            'researcherIds.*' => ['integer', 'distinct', 'exists:users,id'],
            'fieldWorkerId' => ['nullable', 'integer', 'exists:users,id'],
            'fieldSupervisorId' => ['nullable', 'integer', 'exists:users,id'],
            'variety' => ['nullable', 'string', 'max:255'], 
            'seedClass' => ['nullable', 'string', 'max:100'],
            'block' => ['nullable', 'string', 'max:100'],
            'plot' => ['nullable', 'string', 'max:100'],
            'cropEstablishment' => ['required', 'string', 'max:100'],
            'cropId' => ['required', 'string', 'exists:crop_templates,id'],
            'area' => ['nullable', 'numeric', 'min:0', 'max:9999999.999'],
            'sowingDate' => ['required', 'date'],
            'cropMaturity' => ['nullable', 'string', 'max:100'],
            'projectCode' => ['nullable', 'string', 'max:100'],
            'activityStatus' => ['required', 'array'],
            'activityStatus.*.done' => ['required', 'boolean'],
            'activityStatus.*.remarks' => ['nullable', 'string', 'max:2000'],
            'activityStatus.*.completedAt' => ['nullable', 'date_format:Y-m-d'],
            'activitySchedule' => ['sometimes', 'array'],
            'activitySchedule.*.das' => ['required', 'integer'],
            'activitySchedule.*.activity' => ['required', 'string', 'max:1000'],
            'activitySchedule.*.scheduled_date' => ['required', 'date'],
            'activitySchedule.*.notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! empty($validated['fieldWorkerId']) && ! User::query()->whereKey($validated['fieldWorkerId'])->where('is_active', true)->where('role', User::ROLE_JOB_ORDER)->exists()) {
            abort(422, 'The selected field worker must be an active Job Order user.');
        }
        if (! empty($validated['fieldSupervisorId']) && ! User::query()->whereKey($validated['fieldSupervisorId'])->where('is_active', true)->whereIn('role', [User::ROLE_DIVISION_HEAD, User::ROLE_PERMANENT, User::ROLE_COS])->exists()) {
            abort(422, 'The selected field supervisor is not eligible.');
        }
        foreach ($validated['researcherIds'] ?? [] as $researcherId) {
            if (! User::query()->whereKey($researcherId)->where('is_active', true)->exists()) {
                abort(422, 'Researchers must be active system users.');
            }
        }

        $template = CropTemplate::query()->findOrFail($validated['cropId']);
        $riceSeason = app(RiceCroppingSeason::class)->fromDate($validated['sowingDate']);
        $activitySchedule = app(FieldActivitySchedule::class)->build($template, $validated['sowingDate']);
        if (array_key_exists('activitySchedule', $validated)) {
            $templateActivities = collect($template->schedule ?? [])->keyBy(fn (array $item) => (string) (int) $item['das']);
            $seen = [];
            $activitySchedule = [];
            foreach ($validated['activitySchedule'] as $item) {
                $key = (string) (int) $item['das'];
                if (! $templateActivities->has($key) || isset($seen[$key]) || (string) $item['activity'] !== (string) $templateActivities[$key]['activity']) {
                    abort(422, 'Submitted activities must match the selected schedule template without duplicates.');
                }
                $seen[$key] = true;
                $activitySchedule[] = [
                    'das' => (int) $item['das'],
                    'activity' => (string) $item['activity'],
                    'scheduled_date' => \Illuminate\Support\Carbon::parse($item['scheduled_date'], 'Asia/Manila')->toDateString(),
                    'notes' => $item['notes'] ?? '',
                ];
            }
            if (count($activitySchedule) !== $templateActivities->count()) {
                abort(422, 'All activities from the selected schedule template must be included.');
            }
        }

        return [
            'field_name' => $validated['fieldName'],
            'researcher_name' => $validated['researcherName'] ?? null,
            'field_worker_id' => $validated['fieldWorkerId'] ?? null,
            'field_supervisor_id' => $validated['fieldSupervisorId'] ?? null,
            'researcher_ids' => $validated['researcherIds'] ?? [],
            'variety' => $validated['variety'] ?? null,
            'seed_class' => $validated['seedClass'] ?? null,
            'block' => $validated['block'] ?? null,
            'plot' => $validated['plot'] ?? null,
            'crop_establishment' => $validated['cropEstablishment'],
            'crop_id' => $validated['cropId'],
            'area' => $validated['area'] ?? null,
            'sowing_date' => $validated['sowingDate'],
            'season' => $riceSeason['season'],
            'season_year' => $riceSeason['season_year'],
            'study' => $template->name,
            'crop_maturity' => $validated['cropMaturity'] ?? null,
            'project_code' => $validated['projectCode'] ?? null,
            'activity_schedule' => $activitySchedule,
            'activity_status' => collect($validated['activityStatus'] ?? [])->map(function (array $status): array {
                $status['completed_at'] = $status['completedAt'] ?? $status['completed_at'] ?? null;
                unset($status['completedAt']);
                return $status;
            })->all(),

        ];
    }

    private function toApiArray(FieldSetup $field): array
    {
        return [
            'id' => $field->id,
            'fieldName' => $field->field_name,
            'researcherName' => $field->researcher_name,
            'variety' => $field->variety,
            'seedClass' => $field->seed_class,
            'block' => $field->block,
            'plot' => $field->plot,
            'cropEstablishment' => $field->crop_establishment,
            'cropId' => $field->crop_id,
            'cropTemplateVersion' => $field->crop_template_version,
            'area' => (string) ($field->area ?? ''),
            'sowingDate' => $field->sowing_date->toDateString(),
            'season' => $field->season,
            'seasonYear' => $field->season_year,
            'study' => $field->study,
            'cropMaturity' => $field->crop_maturity,
            'fieldWorkerId' => $field->field_worker_id,
            'fieldSupervisorId' => $field->field_supervisor_id,
            'researcherIds' => $field->researchers()->pluck('users.id')->map(fn ($id) => (int) $id)->all(),
            'researcherNames' => $field->researchers()->orderBy('users.name')->pluck('users.name')->all(),
            'projectCode' => $field->project_code,
            'activityStatus' => collect($field->activity_status ?? [])->map(fn (array $status): array => [
                ...$status,
                'completedAt' => $status['completed_at'] ?? null,
            ])->all(),
            'activitySchedule' => $field->activity_schedule ?? [],
        ];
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
