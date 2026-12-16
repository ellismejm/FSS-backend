<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FieldSetup;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class UserAccountabilityController extends Controller
{
    private const ACCOUNT_ACTIONS = [
        'auth.login.succeeded', 'auth.api_login.succeeded',
        'auth.logout', 'auth.api_logout',
        'auth.login.failed', 'auth.api_login.failed',
        'user.created', 'user.updated', 'user.activated', 'user.deactivated',
        'user.password_reset', 'user.field_assignments_reassigned',
        'field.assignments_changed', 'field.assignments_reassigned',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'channel' => ['nullable', 'in:web,api'],
            'event' => ['nullable', 'in:login,logout,failed,account,assignment'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'season' => ['nullable', 'in:Dry,Wet'],
            'season_year' => ['nullable', 'integer', 'min:2000', 'max:2200'],
        ]);

        $users = User::query()
            ->withCount(['fieldSetups', 'assignedFieldSetups', 'supervisedFieldSetups'])
            ->orderBy('name')
            ->get();

        $thirtyDaysAgoUtc = Carbon::now('Asia/Manila')->subDays(30)->utc();
        $successfulLogins30d = AuditLog::query()
            ->whereIn('action', ['auth.login.succeeded', 'auth.api_login.succeeded'])
            ->where('created_at', '>=', $thirtyDaysAgoUtc)
            ->count();
        $failedLogins30d = AuditLog::query()
            ->whereIn('action', ['auth.login.failed', 'auth.api_login.failed'])
            ->where('created_at', '>=', $thirtyDaysAgoUtc)
            ->count();

        $eventQuery = AuditLog::query()
            ->whereIn('action', self::ACCOUNT_ACTIONS)
            ->when($filters['user_id'] ?? null, function ($query, $userId): void {
                $query->where(function ($nested) use ($userId): void {
                    $nested->where('user_id', $userId)
                        ->orWhere('subject_id', (string) $userId)
                        ->orWhere('metadata', 'like', '%"old_field_owner_id":'.$userId.'%')
                        ->orWhere('metadata', 'like', '%"new_field_owner_id":'.$userId.'%')
                        ->orWhere('metadata', 'like', '%"owner_user_id":'.$userId.'%')
                        ->orWhere('metadata', 'like', '%"old_field_worker_id":'.$userId.'%')
                        ->orWhere('metadata', 'like', '%"new_field_worker_id":'.$userId.'%')
                        ->orWhere('metadata', 'like', '%"field_worker_id":'.$userId.'%')
                        ->orWhere('metadata', 'like', '%"old_field_supervisor_id":'.$userId.'%')
                        ->orWhere('metadata', 'like', '%"new_field_supervisor_id":'.$userId.'%')
                        ->orWhere('metadata', 'like', '%"field_supervisor_id":'.$userId.'%');
                });
            })
            ->when($filters['channel'] ?? null, fn ($query, $channel) => $query->where('metadata->channel', $channel))
            // Filter by Philippine calendar dates against UTC database timestamps.
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->where('created_at', '>=', Carbon::parse($date, 'Asia/Manila')->startOfDay()->utc()))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->where('created_at', '<=', Carbon::parse($date, 'Asia/Manila')->endOfDay()->utc()))
            ->when($filters['event'] ?? null, function ($query, $event): void {
                $actions = match ($event) {
                    'login' => ['auth.login.succeeded', 'auth.api_login.succeeded'],
                    'logout' => ['auth.logout', 'auth.api_logout'],
                    'failed' => ['auth.login.failed', 'auth.api_login.failed'],
                    'assignment' => ['user.field_assignments_reassigned', 'field.assignments_changed', 'field.assignments_reassigned'],
                    'account' => ['user.created', 'user.updated', 'user.activated', 'user.deactivated', 'user.password_reset'],
                };
                $query->whereIn('action', $actions);
            });

        $events = $eventQuery->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString();

        $fieldQuery = FieldSetup::query()
            ->when($filters['season'] ?? null, fn ($query, $season) => $query->where('season', $season))
            ->when($filters['season_year'] ?? null, fn ($query, $year) => $query->where('season_year', $year));

        $fields = $fieldQuery->get();
        $workload = $users->mapWithKeys(fn (User $user) => [$user->id => [
            'owned' => 0, 'assigned' => 0, 'supervised' => 0,
            'unique_fields' => 0, 'field_ids' => [], 'pending' => 0, 'overdue' => 0,
        ]]);

        $today = Carbon::now('Asia/Manila')->startOfDay();
        foreach ($fields as $field) {
            $activityPending = 0;
            $activityOverdue = 0;
            foreach ($field->activity_schedule ?? [] as $activity) {
                $das = (string) (int) ($activity['das'] ?? -1);
                $status = $field->activity_status[$das] ?? [];
                $done = in_array($status['done'] ?? false, [true, 1, '1'], true);
                if (! $done) {
                    $activityPending++;
                    if (! empty($activity['scheduled_date']) && Carbon::parse($activity['scheduled_date'], 'Asia/Manila')->startOfDay()->lt($today)) {
                        $activityOverdue++;
                    }
                }
            }

            foreach ([
                'user_id' => 'owned',
                'field_worker_id' => 'assigned',
                'field_supervisor_id' => 'supervised',
            ] as $foreignKey => $bucket) {
                $staffId = $field->{$foreignKey};
                if (! $staffId || ! $workload->has($staffId)) {
                    continue;
                }
                $current = $workload->get($staffId);
                $current[$bucket]++;
                $current['field_ids'][$field->id] = true;
                $current['pending'] += $activityPending;
                $current['overdue'] += $activityOverdue;
                $workload->put($staffId, $current);
            }
        }

        $workloadRows = $users->map(function (User $user) use ($workload): array {
            $counts = $workload->get($user->id);
            $counts['unique_fields'] = count($counts['field_ids']);
            unset($counts['field_ids']);
            return ['user' => $user, ...$counts];
        })->sortByDesc('unique_fields')->values();

        return view('admin.users.accountability', [
            'users' => $users,
            'events' => $events,
            'filters' => $filters,
            'workloadRows' => $workloadRows,
            'successfulLogins30d' => $successfulLogins30d,
            'failedLogins30d' => $failedLogins30d,
            'activeAccounts' => $users->where('is_active', true)->count(),
            'neverLoggedIn' => $users->whereNull('last_login_at')->count(),
            'totalFields' => $fields->count(),
        ]);
    }
}
