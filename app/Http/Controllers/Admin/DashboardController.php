<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CropTemplate;
use App\Models\FieldSetup;
use App\Models\User;
use App\Services\RiceCroppingSeason;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', FieldSetup::class);

        $user = $request->user();
        if ($user->isFieldWorker()) {
            return redirect()->route('admin.fields.index');
        }
        $today = Carbon::now('Asia/Manila')->startOfDay();
        $season = app(RiceCroppingSeason::class)->current($today);
        $from = now('Asia/Manila')->startOfMonth()->subMonths(5);
        $to = now('Asia/Manila');
        $monthKeys = collect(range(0, 5))
            ->map(static fn (int $offset): string => $from->copy()->addMonths($offset)->format('Y-m'))
            ->all();
        $monthlyCounts = array_fill_keys($monthKeys, 0);

        $visibleFields = FieldSetup::query()
            ->when($user->isFieldWorker(), fn ($query) => $query->where('field_worker_id', $user->id));

        $visibleFields->clone()->whereBetween('created_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->get(['created_at'])
            ->each(function (FieldSetup $field) use (&$monthlyCounts): void {
                $month = $field->created_at->timezone('Asia/Manila')->format('Y-m');
                if (array_key_exists($month, $monthlyCounts)) {
                    $monthlyCounts[$month]++;
                }
            });

        $maxMonthlyCount = max(1, ...array_values($monthlyCounts));
        $monthlyActivity = collect($monthlyCounts)->map(
            fn (int $count, string $month): array => [
                'label' => Carbon::createFromFormat('!Y-m', $month, 'Asia/Manila')->isoFormat('MMM'),
                'count' => $count,
                'bar_percent' => (int) round($count / $maxMonthlyCount * 100),
            ],
        )->values();

        $seasonFields = $visibleFields->clone()
            ->where('season', $season['season'])
            ->where('season_year', $season['season_year'])
            ->with(['cropTemplate', 'fieldWorker', 'fieldSupervisor'])
            ->orderByDesc('created_at')
            ->get();

        $activityCounts = ['overdue' => 0, 'today' => 0, 'upcoming' => 0, 'pending' => 0, 'completed' => 0];
        $nextSevenDays = $today->copy()->addDays(7)->endOfDay();

        foreach ($seasonFields as $field) {
            foreach ($field->activity_schedule ?? [] as $activity) {
                if (empty($activity['scheduled_date'])) {
                    continue;
                }

                $das = (string) (int) ($activity['das'] ?? -1);
                $status = $field->activity_status[$das] ?? [];
                $done = in_array($status['done'] ?? false, [true, 1, '1'], true);
                $date = Carbon::parse($activity['scheduled_date'], 'Asia/Manila')->startOfDay();

                if ($done) {
                    $activityCounts['completed']++;
                    continue;
                }

                $activityCounts['pending']++;
                if ($date->lt($today)) {
                    $activityCounts['overdue']++;
                } elseif ($date->equalTo($today)) {
                    $activityCounts['today']++;
                } elseif ($date->lte($nextSevenDays)) {
                    $activityCounts['upcoming']++;
                }
            }
        }

        $templates = CropTemplate::query()
            ->whereHas('fieldSetups', function ($query) use ($user): void {
                if ($user->isFieldWorker()) {
                    $query->where('field_worker_id', $user->id);
                }
            })
            ->withCount(['fieldSetups' => function ($query) use ($user): void {
                if ($user->isFieldWorker()) {
                    $query->where('field_worker_id', $user->id);
                }
            }])
            ->orderByDesc('field_setups_count')
            ->limit(6)
            ->get(['id', 'name']);

        $maxTemplateCount = max(1, (int) $templates->max('field_setups_count'));
        $cropBreakdown = $templates->map(
            fn (CropTemplate $template): array => [
                'name' => $template->name,
                'count' => $template->field_setups_count,
                'bar_percent' => (int) round($template->field_setups_count / $maxTemplateCount * 100),
            ],
        );

        $attentionFields = $seasonFields->filter(function (FieldSetup $field) use ($today): bool {
            foreach ($field->activity_schedule ?? [] as $activity) {
                if (empty($activity['scheduled_date'])) continue;
                $das = (string) (int) ($activity['das'] ?? -1);
                $done = in_array($field->activity_status[$das]['done'] ?? false, [true, 1, '1'], true);
                if (! $done && Carbon::parse($activity['scheduled_date'], 'Asia/Manila')->startOfDay()->lte($today)) {
                    return true;
                }
            }
            return false;
        })->take(5)->values();

        return view('admin.dashboard', [
            'season' => $season,
            'today' => $today,
            'fieldCount' => $seasonFields->count(),
            'allFieldCount' => $visibleFields->clone()->count(),
            'templateCount' => CropTemplate::count(),
            'userCount' => $user->isSuperAdmin() ? User::count() : null,
            'activityCounts' => $activityCounts,
            'completionPercent' => ($activityCounts['pending'] + $activityCounts['completed']) > 0
                ? (int) round($activityCounts['completed'] / ($activityCounts['pending'] + $activityCounts['completed']) * 100)
                : 0,
            'monthlyActivity' => $monthlyActivity,
            'cropBreakdown' => $cropBreakdown,
            'attentionFields' => $attentionFields,
            'recentActivity' => $user->isSuperAdmin()
                ? AuditLog::query()->orderByDesc('created_at')->orderByDesc('id')->limit(8)->get()
                : collect(),
        ]);
    }
}
