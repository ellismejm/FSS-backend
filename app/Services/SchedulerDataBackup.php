<?php

namespace App\Services;

use App\Models\CropTemplate;
use App\Models\CropTemplateVersion;
use App\Models\DatabaseBackup;
use App\Models\FieldSetup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;
use RuntimeException;

class SchedulerDataBackup
{
    public function create(User $creator, AuditLogger $auditLogger, string $backupType = 'manual'): DatabaseBackup
    {
        return DB::transaction(function () use ($creator, $auditLogger, $backupType): DatabaseBackup {
            $id = (string) Str::uuid();
            $templates = CropTemplate::query()->orderBy('id')->get()->map(
                static fn (CropTemplate $template): array => [
                    'id' => $template->id,
                    'name' => $template->name,
                    'crop_establishment' => $template->crop_establishment,
                    'schedule' => $template->schedule,
                    'current_version' => $template->current_version ?? 1,
                    'created_at' => $template->created_at?->toDateTimeString(),
                    'updated_at' => $template->updated_at?->toDateTimeString(),
                ],
            )->all();
            $templateVersions = CropTemplateVersion::query()->orderBy('template_id')->orderBy('version')->get()->map(
                static fn ($revision): array => [
                    'template_id' => $revision->template_id,
                    'version' => $revision->version,
                    'name' => $revision->name,
                    'crop_establishment' => $revision->crop_establishment,
                    'schedule' => $revision->schedule,
                    'change_summary' => $revision->change_summary,
                    'created_by' => $revision->created_by,
                    'created_at' => $revision->created_at?->toDateTimeString(),
                ],
            )->all();
            // Support templates created by seeders, imports, or older application code.
            foreach ($templates as $template) {
                $hasCurrentRevision = collect($templateVersions)->contains(
                    fn (array $revision): bool => $revision['template_id'] === $template['id']
                        && (int) $revision['version'] === (int) $template['current_version'],
                );
                if (! $hasCurrentRevision) {
                    $templateVersions[] = [
                        'template_id' => $template['id'],
                        'version' => (int) $template['current_version'],
                        'name' => $template['name'],
                        'crop_establishment' => $template['crop_establishment'] ?? 'direct_seeded',
                        'schedule' => $template['schedule'],
                        'change_summary' => 'Initial version captured during backup.',
                        'created_by' => null,
                        'created_at' => $template['updated_at'] ?? now()->toDateTimeString(),
                    ];
                }
            }
            $seasonService = app(RiceCroppingSeason::class);
            $fields = FieldSetup::query()->orderBy('id')->get()->map(
                static function (FieldSetup $field) use ($seasonService): array {
                    $season = $field->season && $field->season_year
                        ? ['season' => $field->season, 'season_year' => $field->season_year]
                        : $seasonService->fromDate($field->sowing_date);

                    return [
                        'id' => $field->id,
                        'user_id' => $field->user_id,
                        'field_name' => $field->field_name,
                        'variety' => $field->variety,
                        'seed_class' => $field->seed_class,
                        'block' => $field->block,
                        'plot' => $field->plot,
                        'crop_establishment' => $field->crop_establishment,
                        'crop_id' => $field->crop_id,
                        'crop_template_version' => $field->crop_template_version,
                        'area' => $field->area,
                        'sowing_date' => $field->sowing_date->toDateTimeString(),
                        'season' => $season['season'],
                        'season_year' => $season['season_year'],
                        'study' => $field->study,
                        'crop_maturity' => $field->crop_maturity,
                        'field_worker_id' => $field->field_worker_id,
                        'field_supervisor_id' => $field->field_supervisor_id,
                        'project_code' => $field->project_code,
                        'activity_status' => $field->activity_status ?? [],
                        'activity_schedule' => $field->activity_schedule ?? [],
                        'created_at' => $field->created_at?->toDateTimeString(),
                        'updated_at' => $field->updated_at?->toDateTimeString(),
                    ];
                },
            )->all();

            try {
                $contents = json_encode([
                    'format_version' => 2,
                    'created_at' => now()->toIso8601String(),
                    'crop_templates' => $templates,
                    'crop_template_versions' => $templateVersions,
                    'field_setups' => $fields,
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new RuntimeException('The scheduler data could not be encoded for backup.', previous: $exception);
            }

            $filePath = "database-backups/{$id}.json";
            if (! Storage::disk('local')->put($filePath, $contents)) {
                throw new RuntimeException('The scheduler data backup could not be written to private storage.');
            }

            $backup = DatabaseBackup::create([
                'id' => $id,
                'created_by' => $creator->id,
                'file_path' => $filePath,
                'sha256' => hash('sha256', $contents),
                'template_count' => count($templates),
                'field_count' => count($fields),
                'file_size_bytes' => strlen($contents),
                'backup_type' => $backupType,
                'created_at' => now(),
            ]);

            $auditLogger->record(
                'database.backup.created',
                'database_backup',
                $backup->id,
                'Created a scheduler data backup.',
                $creator,
                ['template_count' => count($templates), 'field_count' => count($fields), 'backup_type' => $backupType],
            );

            return $backup;
        });
    }

    public function verify(DatabaseBackup $backup, User $actor, AuditLogger $auditLogger): bool
    {
        $expectedPath = "database-backups/{$backup->id}.json";
        $valid = $backup->file_path === $expectedPath
            && Storage::disk('local')->exists($expectedPath);

        if ($valid) {
            $contents = Storage::disk('local')->get($expectedPath);
            $valid = hash_equals($backup->sha256, hash('sha256', $contents));

            if ($valid) {
                try {
                    $payload = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
                    $valid = is_array($payload)
                        && ($payload['format_version'] ?? null) === 2
                        && is_array($payload['crop_templates'] ?? null)
                        && is_array($payload['crop_template_versions'] ?? null)
                        && is_array($payload['field_setups'] ?? null)
                        && count($payload['crop_templates']) === $backup->template_count
                        && count($payload['field_setups']) === $backup->field_count;
                } catch (JsonException) {
                    $valid = false;
                }
            }
        }

        if ($valid) {
            $backup->forceFill(['verified_at' => now(), 'file_size_bytes' => Storage::disk('local')->size($expectedPath)])->save();
        }

        $auditLogger->record(
            $valid ? 'database.backup.verified' : 'database.backup.verification_failed',
            'database_backup',
            $backup->id,
            $valid ? 'Verified backup integrity and payload structure.' : 'Backup integrity verification failed.',
            $actor,
            ['valid' => $valid],
        );

        return $valid;
    }

    public function restore(DatabaseBackup $backup, User $actor, AuditLogger $auditLogger): void
    {
        $expectedPath = "database-backups/{$backup->id}.json";
        if ($backup->file_path !== $expectedPath || ! Storage::disk('local')->exists($expectedPath)) {
            throw ValidationException::withMessages(['backup' => 'The selected backup file is unavailable.']);
        }

        $contents = Storage::disk('local')->get($expectedPath);
        if (! hash_equals($backup->sha256, hash('sha256', $contents))) {
            throw ValidationException::withMessages(['backup' => 'The selected backup failed its integrity check.']);
        }

        try {
            $payload = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw ValidationException::withMessages(['backup' => 'The selected backup is not valid JSON.']);
        }

        if (! is_array($payload)) {
            throw ValidationException::withMessages(['backup' => 'The selected backup has an invalid format.']);
        }

        $data = Validator::make($payload, [
            'format_version' => ['required', 'integer', 'in:2'],
            'crop_templates' => ['required', 'array'],
            'crop_templates.*' => ['required', 'array:id,name,crop_establishment,schedule,current_version,created_at,updated_at'],
            'crop_templates.*.id' => ['required', 'string', 'max:255', 'distinct'],
            'crop_templates.*.name' => ['required', 'string', 'max:255'],
            'crop_templates.*.crop_establishment' => ['nullable', 'in:direct_seeded,transplanted'],
            'crop_templates.*.schedule' => ['required', 'array', 'min:1'],
            'crop_templates.*.current_version' => ['required', 'integer', 'min:1'],
            'crop_templates.*.schedule.*' => ['required', 'array:das,activity'],
            'crop_templates.*.schedule.*.das' => ['required', 'integer'],
            'crop_templates.*.schedule.*.activity' => ['required', 'string', 'max:500'],
            'crop_templates.*.created_at' => ['required', 'date_format:Y-m-d H:i:s'],
            'crop_templates.*.updated_at' => ['required', 'date_format:Y-m-d H:i:s'],
            'field_setups' => ['required', 'array'],
            'crop_template_versions' => ['required', 'array'],
            'crop_template_versions.*' => ['required', 'array:template_id,version,name,crop_establishment,schedule,change_summary,created_by,created_at'],
            'crop_template_versions.*.template_id' => ['required', 'string', 'max:255'],
            'crop_template_versions.*.version' => ['required', 'integer', 'min:1'],
            'crop_template_versions.*.name' => ['required', 'string', 'max:255'],
            'crop_template_versions.*.crop_establishment' => ['required', 'in:direct_seeded,transplanted'],
            'crop_template_versions.*.schedule' => ['required', 'array', 'min:1'],
            'crop_template_versions.*.change_summary' => ['nullable', 'string', 'max:1000'],
            'crop_template_versions.*.created_by' => ['nullable', 'integer'],
            'crop_template_versions.*.created_at' => ['required', 'date_format:Y-m-d H:i:s'],
            'field_setups.*' => ['required', 'array:id,user_id,field_name,researcher_name,variety,seed_class,block,plot,crop_establishment,crop_id,crop_template_version,area,sowing_date,season,season_year,study,crop_maturity,field_worker_id,field_supervisor_id,project_code,activity_status,activity_schedule,created_at,updated_at'],
            'field_setups.*.id' => ['required', 'string', 'max:255', 'distinct'],
            'field_setups.*.user_id' => ['nullable', 'integer'],
            'field_setups.*.field_name' => ['required', 'string', 'max:255'],
            'field_setups.*.researcher_name' => ['nullable', 'string', 'max:255'],
            'field_setups.*.variety' => ['nullable', 'string', 'max:255'],
            'field_setups.*.seed_class' => ['nullable', 'string', 'max:100'],
            'field_setups.*.block' => ['nullable', 'string', 'max:100'],
            'field_setups.*.plot' => ['nullable', 'string', 'max:100'],
            'field_setups.*.crop_establishment' => ['required', 'string', 'max:100'],
            'field_setups.*.crop_id' => ['required', 'string', 'max:255'],
            'field_setups.*.crop_template_version' => ['nullable', 'integer', 'min:1'],
            'field_setups.*.area' => ['nullable', 'numeric', 'min:0', 'max:9999999.999'],
            'field_setups.*.sowing_date' => ['required', 'date_format:Y-m-d H:i:s'],
            'field_setups.*.season' => ['required', 'in:Dry,Wet'],
            'field_setups.*.season_year' => ['required', 'integer', 'min:2000', 'max:2200'],
            'field_setups.*.study' => ['nullable', 'string', 'max:255'],
            'field_setups.*.crop_maturity' => ['nullable', 'string', 'max:100'],
            'field_setups.*.field_worker_id' => ['nullable', 'integer'],
            'field_setups.*.field_supervisor_id' => ['nullable', 'integer'],
            'field_setups.*.project_code' => ['nullable', 'string', 'max:100'],
            'field_setups.*.activity_status' => ['present', 'array'],
            'field_setups.*.activity_schedule' => ['sometimes', 'array'],
            'field_setups.*.activity_schedule.*' => ['array:das,activity,scheduled_date,notes'],
            'field_setups.*.activity_schedule.*.das' => ['required', 'integer'],
            'field_setups.*.activity_schedule.*.activity' => ['required', 'string', 'max:500'],
            'field_setups.*.activity_schedule.*.scheduled_date' => ['required', 'date_format:Y-m-d'],
            'field_setups.*.activity_schedule.*.notes' => ['nullable', 'string', 'max:2000'],
            'field_setups.*.activity_status.*' => ['array:done,remarks,completed_at'],
            'field_setups.*.activity_status.*.done' => ['required', 'boolean'],
            'field_setups.*.activity_status.*.remarks' => ['nullable', 'string', 'max:2000'],
            'field_setups.*.activity_status.*.completed_at' => ['nullable', 'date_format:Y-m-d'], 
            'field_setups.*.created_at' => ['required', 'date_format:Y-m-d H:i:s'],
            'field_setups.*.updated_at' => ['required', 'date_format:Y-m-d H:i:s'],
        ])->validate();

        $templateIds = array_column($data['crop_templates'], 'id');
        if (count($data['crop_templates']) !== $backup->template_count || count($data['field_setups']) !== $backup->field_count) {
            throw ValidationException::withMessages(['backup' => 'The selected backup does not match its stored record counts.']);
        }
        $ownerIds = array_values(array_unique(array_filter(array_column($data['field_setups'], 'user_id'))));
        $existingOwnerIds = User::query()->whereIn('id', $ownerIds)->pluck('id')->map(
            static fn (mixed $id): int => (int) $id,
        )->all();

        foreach ($data['field_setups'] as $field) {
            if (! in_array($field['crop_id'], $templateIds, true)) {
                throw ValidationException::withMessages(['backup' => 'The backup contains a field linked to a missing schedule template.']);
            }

            if ($field['user_id'] !== null && ! in_array((int) $field['user_id'], $existingOwnerIds, true)) {
                throw ValidationException::withMessages(['backup' => 'The backup contains a field linked to a user account that no longer exists.']);
            }
        }

        $revisionKeys = [];
        foreach ($data['crop_template_versions'] as $revision) {
            if (! in_array($revision['template_id'], $templateIds, true)) {
                throw ValidationException::withMessages(['backup' => 'The backup contains a revision for a missing schedule template.']);
            }
            $key = $revision['template_id'].':'.$revision['version'];
            if (isset($revisionKeys[$key])) {
                throw ValidationException::withMessages(['backup' => 'The backup contains duplicate template revision numbers.']);
            }
            $revisionKeys[$key] = true;
        }

        foreach ($data['crop_templates'] as $template) {
            if (! isset($revisionKeys[$template['id'].':'.$template['current_version']])) {
                throw ValidationException::withMessages(['backup' => 'A template current version is missing from the backup history.']);
            }
            $days = array_column($template['schedule'], 'das');
            if (! array_is_list($template['schedule']) || count(array_unique($days)) !== count($days)) {
                throw ValidationException::withMessages(['backup' => 'The backup contains an invalid crop schedule.']);
            }
        }

        DB::transaction(function () use ($backup, $actor, $auditLogger, $data): void {
            DB::table('field_setups')->delete();
            DB::table('crop_templates')->delete();

            foreach ($data['crop_templates'] as $template) {
                DB::table('crop_templates')->insert([
                    ...$template,
                    'crop_establishment' => $template['crop_establishment'] ?? 'direct_seeded',
                    'schedule' => json_encode($template['schedule'], JSON_THROW_ON_ERROR),
                    'current_version' => $template['current_version'],
                ]);
            }

            foreach ($data['crop_template_versions'] as $revision) {
                DB::table('crop_template_versions')->insert([
                    ...$revision,
                    'schedule' => json_encode($revision['schedule'], JSON_THROW_ON_ERROR),
                ]);
            }

            foreach (array_chunk($data['field_setups'], 200) as $fields) {
                DB::table('field_setups')->insert(array_map(
                    static fn (array $field): array => [
                        ...$field,
                        'activity_status' => json_encode($field['activity_status'], JSON_THROW_ON_ERROR),
                        'activity_schedule' => json_encode($field['activity_schedule'] ?? [], JSON_THROW_ON_ERROR),
                    ],
                    $fields,
                ));
            }

            $auditLogger->record(
                'database.backup.restored',
                'database_backup',
                $backup->id,
                'Restored scheduler data from a backup.',
                $actor,
                [
                    'template_count' => count($data['crop_templates']),
                    'field_count' => count($data['field_setups']),
                ],
            );
        });
    }
}
