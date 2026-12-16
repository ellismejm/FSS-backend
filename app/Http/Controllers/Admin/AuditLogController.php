<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    private function filteredQuery(array $filters): Builder
    {
        return AuditLog::query()
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested->where('actor_name', 'like', "%{$search}%")
                        ->orWhere('actor_email', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('subject_type', 'like', "%{$search}%")
                        ->orWhere('subject_id', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%");
                });
            })
            ->when($filters['action'] ?? null, fn (Builder $query, string $action) => $query->where('action', $action))
            ->when($filters['category'] ?? null, function (Builder $query, string $category): void {
                $prefixes = match ($category) {
                    'authentication' => ['auth.%'],
                    'fields' => ['field.%'],
                    'schedules' => ['schedule.%'],
                    'users' => ['user.%'],
                    'divisions' => ['division.%'],
                    'database' => ['database.%'],
                    default => [],
                };
                if ($prefixes) {
                    $query->where(function (Builder $nested) use ($prefixes): void {
                        foreach ($prefixes as $prefix) {
                            $nested->orWhere('action', 'like', $prefix);
                        }
                    });
                }
            })
            ->when($filters['subject_type'] ?? null, fn (Builder $query, string $type) => $query->where('subject_type', $type))
            ->when($filters['actor'] ?? null, function (Builder $query, string $actor): void {
                $query->where(function (Builder $nested) use ($actor): void {
                    $nested->where('actor_name', 'like', "%{$actor}%")->orWhere('actor_email', 'like', "%{$actor}%");
                });
            })
            // Filter by Philippine calendar dates while timestamps remain stored in UTC.
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->where('created_at', '>=', Carbon::parse($date, 'Asia/Manila')->startOfDay()->utc()))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->where('created_at', '<=', Carbon::parse($date, 'Asia/Manila')->endOfDay()->utc()));
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'action' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'in:authentication,fields,schedules,users,divisions,database'],
            'subject_type' => ['nullable', 'string', 'max:100'],
            'actor' => ['nullable', 'string', 'max:150'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'in:30,50,100'],
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $base = $this->filteredQuery($filters);
        $logs = (clone $base)->orderByDesc('created_at')->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 30))->withQueryString();

        $todayStartUtc = Carbon::now('Asia/Manila')->startOfDay()->utc();
        $todayEndUtc = Carbon::now('Asia/Manila')->endOfDay()->utc();
        $weekStartUtc = Carbon::now('Asia/Manila')->subDays(6)->startOfDay()->utc();
        $today = AuditLog::query()->whereBetween('created_at', [$todayStartUtc, $todayEndUtc])->count();
        $lastSevenDays = AuditLog::query()->where('created_at', '>=', $weekStartUtc)->count();
        $failedLogins = AuditLog::query()->where('action', 'auth.login.failed')->where('created_at', '>=', $weekStartUtc)->count()
            + AuditLog::query()->where('action', 'auth.api_login.denied')->where('created_at', '>=', $weekStartUtc)->count();

        return view('admin.audit.index', [
            'logs' => $logs,
            'filters' => $filters,
            'actions' => AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action'),
            'subjectTypes' => AuditLog::query()->select('subject_type')->distinct()->orderBy('subject_type')->pluck('subject_type'),
            'totalMatching' => (clone $base)->count(),
            'todayCount' => $today,
            'weekCount' => $lastSevenDays,
            'failedLogins' => $failedLogins,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $query = $this->filteredQuery($filters)->orderBy('created_at')->orderBy('id');
        $filename = 'fss-audit-logs-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Timestamp (PHT, DD/MM/YYYY)', 'Actor', 'Actor Email', 'Action', 'Category', 'Record Type', 'Record ID', 'Description', 'IP Address', 'User Agent', 'Metadata']);
            $query->chunk(500, function ($logs) use ($output): void {
                foreach ($logs as $log) {
                    $values = [
                        $log->created_at?->timezone('Asia/Manila')->format('d/m/Y h:i:s A'),
                        $log->actor_name, $log->actor_email, $log->action, $this->categoryFor($log->action),
                        $log->subject_type, $log->subject_id, $log->description, $log->ip_address,
                        $log->user_agent, json_encode($log->metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    ];
                    fputcsv($output, array_map(fn ($value) => $this->safeCsvValue($value), $values));
                }
            });
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safeCsvValue(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return preg_match('/^[\s]*[=+@\-]/u', $value) ? "'".$value : $value;
    }

    private function categoryFor(string $action): string
    {
        return match (true) {
            str_starts_with($action, 'auth.') => 'Authentication',
            str_starts_with($action, 'field.') => 'Field management',
            str_starts_with($action, 'schedule.') => 'Schedule templates',
            str_starts_with($action, 'user.') => 'User management',
            str_starts_with($action, 'division.') => 'Division management',
            str_starts_with($action, 'database.') => 'Database',
            default => 'Other',
        };
    }
}
