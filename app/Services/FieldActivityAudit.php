<?php

namespace App\Services;

use App\Models\FieldSetup;
use App\Models\User;

class FieldActivityAudit
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * Record only meaningful changes to activity completion data.
     *
     * @param array<string, mixed>|null $before
     * @param array<string, mixed>|null $after
     */
    public function recordChanges(
        FieldSetup $field,
        ?array $before,
        ?array $after,
        ?User $actor = null,
        string $source = 'web',
    ): void {
        $before ??= [];
        $after ??= [];
        $schedule = collect($field->activity_schedule ?? [])->keyBy(
            fn (array $activity): string => (string) (int) ($activity['das'] ?? -1),
        );
        $keys = collect(array_keys($before))->merge(array_keys($after))->unique();

        foreach ($keys as $key) {
            $old = is_array($before[$key] ?? null) ? $before[$key] : [];
            $new = is_array($after[$key] ?? null) ? $after[$key] : [];
            $oldTracked = [
                'done' => (bool) ($old['done'] ?? false),
                'completed_at' => $old['completed_at'] ?? $old['completedAt'] ?? null,
            ];
            $newTracked = [
                'done' => (bool) ($new['done'] ?? false),
                'completed_at' => $new['completed_at'] ?? $new['completedAt'] ?? null,
            ];

            if ($oldTracked === $newTracked) {
                continue;
            }

            $activity = $schedule->get((string) $key);
            $activityName = $activity['activity'] ?? 'Unknown activity';
            $changedFields = [];
            foreach (['done', 'completed_at'] as $fieldName) {
                if ($oldTracked[$fieldName] !== $newTracked[$fieldName]) {
                    $changedFields[] = $fieldName;
                }
            }

            $this->auditLogger->record(
                'field.activity_status_changed',
                'field_setup',
                $field->id,
                "Updated completion details for {$activityName} (DAS {$key}).",
                $actor,
                [
                    'source' => $source,
                    'field_name' => $field->field_name,
                    'das' => (string) $key,
                    'activity' => $activityName,
                    'changed_fields' => $changedFields,
                    'before' => $oldTracked,
                    'after' => $newTracked,
                ],
            );
        }
    }
}
