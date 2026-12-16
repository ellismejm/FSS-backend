<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CropTemplate;
use App\Models\CropTemplateVersion;
use App\Models\FieldSetup;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CropTemplateController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->canViewSchedules(), 403);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'establishment' => ['nullable', 'in:direct_seeded,transplanted'],
            'usage' => ['nullable', 'in:used,unused'],
        ]);

        $query = CropTemplate::query()
            ->withCount('fieldSetups')
            ->when(($filters['search'] ?? '') !== '', function ($builder) use ($filters): void {
                $search = $filters['search'];
                $builder->where(function ($nested) use ($search): void {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('id', 'like', "%{$search}%");
                });
            })
            ->when($filters['establishment'] ?? null, fn ($builder, $method) => $builder->where('crop_establishment', $method))
            ->when(($filters['usage'] ?? null) === 'used', fn ($builder) => $builder->has('fieldSetups'))
            ->when(($filters['usage'] ?? null) === 'unused', fn ($builder) => $builder->doesntHave('fieldSetups'));

        $templates = $query->orderBy('name')->paginate(12)->withQueryString();

        $allTemplates = CropTemplate::query()->withCount('fieldSetups')->get();
        $totalActivities = $allTemplates->sum(fn ($template) => count($template->schedule ?? []));

        return view('admin.schedules.index', [
            'templates' => $templates,
            'filters' => $filters,
            'totalTemplates' => $allTemplates->count(),
            'totalActivities' => $totalActivities,
            'usedTemplates' => $allTemplates->where('field_setups_count', '>', 0)->count(),
            'unusedTemplates' => $allTemplates->where('field_setups_count', 0)->count(),
        ]);
    }

    public function create(): View
    {
        abort_unless(request()->user()?->canManageSchedules(), 403);

        return view('admin.schedules.form', ['template' => null]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->canManageSchedules(), 403);
        $data = $this->validatedSchedule($request);
        $schedule = $data['schedule'];
        DB::transaction(function () use ($data, $schedule, $auditLogger): void {
            $template = CropTemplate::create([
                'id' => (string) Str::uuid(),
                'name' => $data['name'],
                'crop_establishment' => $data['crop_establishment'],
                'schedule' => $schedule,
                'current_version' => 1,
            ]);
            $auditLogger->record(
                'schedule.created',
                'crop_template',
                $template->id,
                'Created a schedule template.',
                metadata: ['name' => $template->name, 'activity_count' => count($schedule)],
            );
        });

        return redirect()->route('admin.schedules.index')->with('status', 'Schedule template created.');
    }

    public function edit(string $id): View
    {
        abort_unless(request()->user()?->canManageSchedules(), 403);

        $template = CropTemplate::query()->with(['revisions.creator'])->findOrFail($id);
        return view('admin.schedules.form', [
            'template' => $template,
            'revisionHistory' => $template->revisions()->with('creator')->get(),
            'assignedFields' => $template->fieldSetups()->count(),
        ]);
    }

    public function update(Request $request, string $id, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->canManageSchedules(), 403);
        $data = $this->validatedSchedule($request);
        $data['change_summary'] = $request->validate(['change_summary' => ['nullable', 'string', 'max:1000']])['change_summary'] ?? null;
        $schedule = $data['schedule'];
        DB::transaction(function () use ($data, $id, $schedule, $auditLogger, $request): void {
            $template = CropTemplate::findOrFail($id);
            $before = [
                'version' => $template->current_version,
                'name' => $template->name,
                'crop_establishment' => $template->crop_establishment,
                'schedule' => $template->schedule,
            ];
            $nextVersion = (int) $template->current_version + 1;
            $template->update([
                'name' => $data['name'],
                'crop_establishment' => $data['crop_establishment'],
                'schedule' => $schedule,
                'current_version' => $nextVersion,
            ]);
            $template->revisions()->create([
                'version' => $nextVersion,
                'name' => $template->name,
                'crop_establishment' => $template->crop_establishment,
                'schedule' => $template->schedule,
                'change_summary' => $request->input('change_summary'),
                'created_by' => $request->user()->id,
                'created_at' => now(),
            ]);
            $auditLogger->record(
                'schedule.updated',
                'crop_template',
                $template->id,
                'Updated a schedule template.',
                metadata: [
                    'before' => $before,
                    'after' => [
                        'version' => $template->current_version,
                        'name' => $template->name,
                        'crop_establishment' => $template->crop_establishment,
                        'schedule' => $template->schedule,
                    ],
                    'assigned_field_setup_count' => FieldSetup::where('crop_id', $template->id)->count(),
                    'existing_field_snapshots_changed' => false,
                ],
            );
        });

        return redirect()->route('admin.schedules.index')->with('status', 'Schedule template updated.');
    }

    public function restoreRevision(Request $request, string $id, int $version, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->canManageSchedules(), 403);

        DB::transaction(function () use ($request, $id, $version, $auditLogger): void {
            $template = CropTemplate::query()->lockForUpdate()->findOrFail($id);
            $revision = $template->revisions()->where('version', $version)->firstOrFail();
            $previousVersion = (int) $template->current_version;
            $newVersion = $previousVersion + 1;

            // Restoring history creates a new version; historical records remain immutable.
            $template->update([
                'name' => $revision->name,
                'crop_establishment' => $revision->crop_establishment,
                'schedule' => $revision->schedule,
                'current_version' => $newVersion,
            ]);
            $template->revisions()->create([
                'version' => $newVersion,
                'name' => $template->name,
                'crop_establishment' => $template->crop_establishment,
                'schedule' => $template->schedule,
                'change_summary' => "Restored from version {$version}.",
                'created_by' => $request->user()->id,
                'created_at' => now(),
            ]);

            $auditLogger->record(
                'schedule.revision_restored',
                'crop_template',
                $template->id,
                'Restored a previous schedule template revision as a new version.',
                $request->user(),
                [
                    'restored_from_version' => $version,
                    'previous_current_version' => $previousVersion,
                    'new_current_version' => $newVersion,
                    'existing_field_snapshots_changed' => false,
                ],
            );
        });

        return redirect()->route('admin.schedules.edit', $id)->with('status', "Revision {$version} restored as a new version.");
    }

    public function destroy(string $id, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless(request()->user()?->canManageSchedules(), 403);
        DB::transaction(function () use ($id, $auditLogger): void {
            $template = CropTemplate::query()->lockForUpdate()->findOrFail($id);
            if (FieldSetup::where('crop_id', $id)->exists()) {
                throw ValidationException::withMessages(['delete' => 'This template is assigned to field setups and cannot be deleted.']);
            }

            $template->delete();
            $auditLogger->record(
                'schedule.deleted',
                'crop_template',
                $template->id,
                'Deleted a schedule template.',
                metadata: ['name' => $template->name],
            );
        });

        return redirect()->route('admin.schedules.index')->with('status', 'Schedule template deleted.');
    }

    /**
     * @return array{name: string, crop_establishment: 'direct_seeded'|'transplanted', schedule: array<int, array{das: int, activity: string}>}
     */
    private function validatedSchedule(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'crop_establishment' => ['required', 'in:direct_seeded,transplanted'],
            'schedule' => ['required', 'array', 'min:1'],
            'schedule.*' => ['required', 'array:das,activity'],
            'schedule.*.das' => ['required', 'integer', 'min:-365', 'max:730'],
            'schedule.*.activity' => ['required', 'string', 'max:500'],
        ], [
            'schedule.*.das.min' => 'DAS/DAT cannot be earlier than 365 days before establishment.',
            'schedule.*.das.max' => 'DAS/DAT cannot exceed 730 days after establishment.',
            'schedule.*.activity.required' => 'Every schedule row needs an activity description.',
        ]);

        $schedule = array_values(array_map(
            fn (array $item): array => [
                'das' => (int) $item['das'],
                'activity' => trim($item['activity']),
            ],
            $data['schedule'],
        ));

        foreach ($schedule as $index => $item) {
            if ($item['activity'] === '') {
                throw ValidationException::withMessages(["schedule.{$index}.activity" => 'Activity description cannot be blank.']);
            }
        }

        $days = array_column($schedule, 'das');
        if (count(array_unique($days)) !== count($days)) {
            throw ValidationException::withMessages(['schedule' => 'Each activity must have a unique DAS value.']);
        }

        usort($schedule, fn (array $a, array $b) => $a['das'] <=> $b['das']);

        return [
            'name' => $data['name'],
            'crop_establishment' => $data['crop_establishment'],
            'schedule' => $schedule,
        ];
    }
}
