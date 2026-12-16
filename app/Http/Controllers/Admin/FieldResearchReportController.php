<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CropTemplate;
use App\Models\CropTemplateVersion;
use App\Models\FieldSetup;
use App\Services\RiceCroppingSeason;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class FieldResearchReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->canViewSchedules() && ! $user->isFieldWorker(), 403);

        $currentSeason = app(RiceCroppingSeason::class)->current();
        $filters = $request->validate([
            'season' => ['nullable', 'in:Dry,Wet,all'],
            'season_year' => ['nullable', 'integer', 'min:2000', 'max:2200'],
            'template' => ['nullable', 'string', 'exists:crop_templates,id'],
            'establishment' => ['nullable', 'in:Direct seeding,Transplanting'],
        ]);

        $season = $filters['season'] ?? $currentSeason['season'];
        $seasonYear = (int) ($filters['season_year'] ?? $currentSeason['season_year']);

        $query = FieldSetup::query()
            ->with('cropTemplate')
            ->when($user->isFieldWorker(), fn ($builder) => $builder->where('field_worker_id', $user->id))
            ->when($season !== 'all', fn ($builder) => $builder->where('season', $season)->where('season_year', $seasonYear))
            ->when($filters['template'] ?? null, fn ($builder, $template) => $builder->where('crop_id', $template))
            ->when($filters['establishment'] ?? null, fn ($builder, $method) => $builder->where('crop_establishment', $method));

        $fields = $query->orderBy('field_name')->get();
        $templateIds = $fields->pluck('crop_id')->unique()->values();
        $versions = CropTemplateVersion::query()
            ->whereIn('template_id', $templateIds)
            ->get()
            ->keyBy(fn ($revision) => $revision->template_id.':'.$revision->version);

        $groups = [];
        $totals = [
            'fields' => $fields->count(), 'activities' => 0, 'done' => 0, 'pending' => 0,
            'early' => 0, 'on_time' => 0, 'late' => 0, 'without_completion_date' => 0,
            'late_days_total' => 0, 'late_records' => 0,
        ];
        $dateValues = [];

        foreach ($fields as $field) {
            $versionNumber = (int) ($field->crop_template_version ?: 1);
            $groupKey = $field->crop_id.':'.$versionNumber;
            $revision = $versions->get($groupKey);
            $templateName = $revision?->name ?? $field->cropTemplate?->name ?? 'Unknown template';
            $groupLabel = $templateName.' · v'.$versionNumber;

            if (! isset($groups[$groupKey])) {
                $groups[$groupKey] = [
                    'key' => $groupKey,
                    'template_id' => $field->crop_id,
                    'template_name' => $templateName,
                    'version' => $versionNumber,
                    'establishment' => $revision?->crop_establishment ?? $field->cropTemplate?->crop_establishment ?? 'Unknown',
                    'change_summary' => $revision?->change_summary,
                    'created_at' => $revision?->created_at,
                    'fields' => 0,
                    'activities' => 0,
                    'done' => 0,
                    'pending' => 0,
                    'early' => 0,
                    'on_time' => 0,
                    'late' => 0,
                    'without_completion_date' => 0,
                    'late_days_total' => 0,
                    'late_records' => 0,
                    'activity_rows' => [],
                    'field_names' => [],
                ];
            }

            $groups[$groupKey]['fields']++;
            $groups[$groupKey]['field_names'][] = $field->field_name;

            foreach ($field->activity_schedule ?? [] as $activity) {
                $das = (string) (int) ($activity['das'] ?? -1);
                $activityName = trim((string) ($activity['activity'] ?? 'Untitled activity'));
                $activityKey = $das.'|'.mb_strtolower($activityName);
                $status = $field->activity_status[$das] ?? [];
                $done = in_array($status['done'] ?? false, [true, 1, '1'], true);
                $date = ! empty($activity['scheduled_date'])
                    ? Carbon::parse($activity['scheduled_date'], 'Asia/Manila')->startOfDay()
                    : null;
                $completedAt = $done && ! empty($status['completed_at'])
                    ? Carbon::parse($status['completed_at'], 'Asia/Manila')->startOfDay()
                    : null;
                $timing = null;
                if ($done && $completedAt && $date) {
                    $timing = (int) $date->diffInDays($completedAt, false);
                    $category = $timing < 0 ? 'early' : ($timing > 0 ? 'late' : 'on_time');
                    $groups[$groupKey][$category]++;
                    $totals[$category]++;
                    if ($timing > 0) {
                        $groups[$groupKey]['late_days_total'] += $timing;
                        $groups[$groupKey]['late_records']++;
                        $totals['late_days_total'] += $timing;
                        $totals['late_records']++;
                    }
                } elseif ($done && ! $completedAt) {
                    $groups[$groupKey]['without_completion_date']++;
                    $totals['without_completion_date']++;
                }

                $groups[$groupKey]['activities']++;
                $groups[$groupKey][$done ? 'done' : 'pending']++;
                $totals['activities']++;
                $totals[$done ? 'done' : 'pending']++;

                if ($date) {
                    $dateValues[] = $date;
                }

                if (! isset($groups[$groupKey]['activity_rows'][$activityKey])) {
                    $groups[$groupKey]['activity_rows'][$activityKey] = [
                        'das' => (int) $das,
                        'activity' => $activityName,
                        'fields' => 0,
                        'done' => 0,
                        'pending' => 0,
                        'early' => 0,
                        'on_time' => 0,
                        'late' => 0,
                        'without_completion_date' => 0,
                        'late_days_total' => 0,
                        'late_records' => 0,
                        'dates' => [],
                    ];
                }

                $groups[$groupKey]['activity_rows'][$activityKey]['fields']++;
                $groups[$groupKey]['activity_rows'][$activityKey][$done ? 'done' : 'pending']++;
                if ($timing !== null) {
                    $category = $timing < 0 ? 'early' : ($timing > 0 ? 'late' : 'on_time');
                    $groups[$groupKey]['activity_rows'][$activityKey][$category]++;
                    if ($timing > 0) {
                        $groups[$groupKey]['activity_rows'][$activityKey]['late_days_total'] += $timing;
                        $groups[$groupKey]['activity_rows'][$activityKey]['late_records']++;
                    }
                } elseif ($done && ! $completedAt) {
                    $groups[$groupKey]['activity_rows'][$activityKey]['without_completion_date']++;
                }
                if ($date) {
                    $groups[$groupKey]['activity_rows'][$activityKey]['dates'][] = $date;
                }
            }
        }

        foreach ($groups as &$group) {
            $group['completion'] = $group['activities'] > 0
                ? (int) round($group['done'] / $group['activities'] * 100)
                : 0;
            $group['average_late_days'] = $group['late_records'] > 0 ? round($group['late_days_total'] / $group['late_records'], 1) : null;
            $group['activity_rows'] = collect($group['activity_rows'])
                ->sortBy([['das', 'asc'], ['activity', 'asc']])
                ->map(function (array $row): array {
                    $row['completion'] = $row['fields'] > 0 ? (int) round($row['done'] / $row['fields'] * 100) : 0;
                    $row['average_late_days'] = $row['late_records'] > 0 ? round($row['late_days_total'] / $row['late_records'], 1) : null;
                    $row['date_from'] = collect($row['dates'])->min();
                    $row['date_to'] = collect($row['dates'])->max();
                    unset($row['dates']);
                    return $row;
                })->values();
            $group['field_names'] = array_values(array_unique($group['field_names']));
        }
        unset($group);

        $groups = collect($groups)->sortBy(fn ($group) => $group['template_name'].'-'.$group['version'])->values();
        $overallCompletion = $totals['activities'] > 0
            ? (int) round($totals['done'] / $totals['activities'] * 100)
            : 0;
        $totals['average_late_days'] = $totals['late_records'] > 0
            ? round($totals['late_days_total'] / $totals['late_records'], 1)
            : null;

        return view('admin.fields.research-report', [
            'groups' => $groups,
            'totals' => $totals,
            'overallCompletion' => $overallCompletion,
            'templates' => CropTemplate::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
            'selectedSeason' => $season,
            'selectedSeasonYear' => $seasonYear,
            'currentSeason' => $currentSeason,
            'dateFrom' => collect($dateValues)->min(),
            'dateTo' => collect($dateValues)->max(),
        ]);
    }
}
