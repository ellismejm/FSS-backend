<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FieldSetup;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FieldActivityHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user !== null && in_array($user->role, User::ROLES, true) && ! $user->isFieldWorker(), 403);

        $filters = $this->validatedFilters($request);
        $query = $this->historyQuery($user, $filters);
        $logs = (clone $query)->orderByDesc('created_at')->orderByDesc('id')->paginate(30)->withQueryString();
        $summary = (clone $query)->get(['metadata']);

        $fields = FieldSetup::query()
            ->when($user->isFieldWorker(), fn ($builder) => $builder->where('field_worker_id', $user->id))
            ->orderBy('field_name')
            ->get(['id', 'field_name', 'season', 'season_year']);
        $visibleFieldIds = FieldSetup::query()
            ->when($user->isFieldWorker(), fn ($builder) => $builder->where('field_worker_id', $user->id))
            ->select('id');
        $actors = User::query()
            ->whereIn('id', AuditLog::query()
                ->where('action', 'field.activity_status_changed')
                ->where('subject_type', 'field_setup')
                ->whereIn('subject_id', $visibleFieldIds)
                ->whereNotNull('user_id')
                ->select('user_id'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.fields.activity-history', [
            'logs' => $logs,
            'fields' => $fields,
            'actors' => $actors,
            'filters' => $filters,
            'summary' => [
                'total' => $summary->count(),
                'status' => $summary->filter(fn ($log) => in_array('done', $log->metadata['changed_fields'] ?? [], true))->count(),
                'dates' => $summary->filter(fn ($log) => in_array('completed_at', $log->metadata['changed_fields'] ?? [], true))->count(),
                'actors' => $summary->pluck('metadata')->map(fn ($metadata) => $metadata['source'] ?? null)->filter()->unique()->count(),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user !== null && in_array($user->role, User::ROLES, true) && ! $user->isFieldWorker(), 403);

        $filters = $this->validatedFilters($request);
        $logs = $this->historyQuery($user, $filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Activity Changes');

        $headers = [
            'Date and Time (PHT, DD/MM/YYYY)' , 'Field Setup', 'Season', 'Season Year',
            'Activity', 'DAS', 'Changed By', 'Account Email', 'Change Type',
            'Previous Status', 'New Status', 'Previous Completion Date',
            'New Completion Date', 'Source', 'Audit Description',
        ];
        foreach ($headers as $index => $header) {
            $sheet->setCellValue([$index + 1, 1], $header);
        }

        $row = 2;
        foreach ($logs as $log) {
            $meta = $log->metadata ?? [];
            $before = $meta['before'] ?? [];
            $after = $meta['after'] ?? [];
            $changed = $meta['changed_fields'] ?? [];
            $values = [
                $log->created_at?->timezone('Asia/Manila')->format('d/m/Y h:i:s A') ?? '',
                $meta['field_name'] ?? '',
                $meta['season'] ?? '',
                $meta['season_year'] ?? '',
                $meta['activity'] ?? 'Activity',
                $meta['das'] ?? '',
                $log->actor_name ?? 'Unknown user',
                $log->actor_email ?? '',
                collect($changed)->map(fn ($item) => $item === 'completed_at' ? 'Actual completion date' : 'Done status')->join(', '),
                ! empty($before['done']) ? 'Done' : 'Pending',
                ! empty($after['done']) ? 'Done' : 'Pending',
                ! empty($before['completed_at']) ? \App\Support\PhilippineDate::numericDate($before['completed_at']) : '',
                ! empty($after['completed_at']) ? \App\Support\PhilippineDate::numericDate($after['completed_at']) : '',
                ($meta['source'] ?? '') === 'mobile_api' ? 'Mobile app' : 'Web system',
                $log->description ?? '',
            ];

            foreach ($values as $index => $value) {
                // Explicit text cells prevent spreadsheet formula injection from user-controlled values.
                $sheet->setCellValueExplicit([$index + 1, $row], (string) $value, DataType::TYPE_STRING);
            }
            $row++;
        }

        $lastRow = max(1, $row - 1);
        $sheet->getStyle('A1:O1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '395120']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:O{$lastRow}");
        foreach (range('A', 'O') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $summarySheet = $spreadsheet->createSheet();
        $summarySheet->setTitle('Export Details');
        $summaryRows = [
            ['FSS - Activity Change History Export', ''],
            ['Exported at (Philippine time)', \App\Support\PhilippineDate::dateTime(now('Asia/Manila'))],
            ['Exported by', $user->name],
            ['Total records', $logs->count()],
            ['Status changes', $logs->filter(fn ($log) => in_array('done', $log->metadata['changed_fields'] ?? [], true))->count()],
            ['Completion date changes', $logs->filter(fn ($log) => in_array('completed_at', $log->metadata['changed_fields'] ?? [], true))->count()],
            ['', ''],
            ['Applied filters', 'Value'],
        ];
        foreach ($summaryRows as $index => $values) {
            $summarySheet->setCellValue('A'.($index + 1), $values[0]);
            $summarySheet->setCellValue('B'.($index + 1), $values[1]);
        }
        $labels = [
            'search' => 'Search', 'field' => 'Field setup ID', 'actor' => 'User ID',
            'season' => 'Season', 'season_year' => 'Season year', 'change' => 'Change type',
            'source' => 'Source', 'date_from' => 'Changed from', 'date_to' => 'Changed until',
        ];
        $summaryRow = count($summaryRows) + 1;
        foreach ($labels as $key => $label) {
            if (($filters[$key] ?? '') !== '') {
                $summarySheet->setCellValue('A'.$summaryRow, $label);
                $summarySheet->setCellValueExplicit('B'.$summaryRow, (string) $filters[$key], DataType::TYPE_STRING);
                $summaryRow++;
            }
        }
        $summarySheet->getStyle('A1:B1')->getFont()->setBold(true)->setSize(15);
        $summarySheet->getStyle('A8:B8')->getFont()->setBold(true);
        $summarySheet->getStyle('A8:B8')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DCE8D2');
        $summarySheet->getColumnDimension('A')->setAutoSize(true);
        $summarySheet->getColumnDimension('B')->setAutoSize(true);

        $filename = 'fss-activity-change-history-'.now('Asia/Manila')->format('Ymd-His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'field' => ['nullable', 'string', 'max:100'],
            'actor' => ['nullable', 'integer', 'exists:users,id'],
            'season' => ['nullable', 'in:Dry,Wet'],
            'season_year' => ['nullable', 'integer', 'min:2000', 'max:2200'],
            'source' => ['nullable', 'in:web,mobile_api'],
            'change' => ['nullable', 'in:done,completed_at'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);
    }

    private function historyQuery(User $user, array $filters): Builder
    {
        $visibleFields = FieldSetup::query()
            ->when($user->isFieldWorker(), fn ($query) => $query->where('field_worker_id', $user->id))
            ->select('id');

        return AuditLog::query()
            ->where('action', 'field.activity_status_changed')
            ->where('subject_type', 'field_setup')
            ->whereIn('subject_id', $visibleFields)
            ->when($filters['field'] ?? null, fn ($builder, $field) => $builder->where('subject_id', $field))
            ->when($filters['actor'] ?? null, fn ($builder, $actor) => $builder->where('user_id', $actor))
            ->when($filters['source'] ?? null, fn ($builder, $source) => $builder->where('metadata->source', $source))
            ->when($filters['change'] ?? null, fn ($builder, $change) => $builder->whereJsonContains('metadata->changed_fields', $change))
            // User-entered dates are Philippine calendar dates; audit timestamps remain UTC.
            ->when($filters['date_from'] ?? null, fn ($builder, $date) => $builder->where('created_at', '>=', \Illuminate\Support\Carbon::parse($date, 'Asia/Manila')->startOfDay()->utc()))
            ->when($filters['date_to'] ?? null, fn ($builder, $date) => $builder->where('created_at', '<=', \Illuminate\Support\Carbon::parse($date, 'Asia/Manila')->endOfDay()->utc()))
            ->when($filters['search'] ?? null, function ($builder, $search): void {
                $builder->where(function ($nested) use ($search): void {
                    $nested->where('actor_name', 'like', "%{$search}%")
                        ->orWhere('actor_email', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('metadata->activity', 'like', "%{$search}%")
                        ->orWhere('metadata->field_name', 'like', "%{$search}%");
                });
            })
            ->when(($filters['season'] ?? null) || ($filters['season_year'] ?? null), function ($builder) use ($filters): void {
                $fieldIds = FieldSetup::query()
                    ->when($filters['season'] ?? null, fn ($fields, $season) => $fields->where('season', $season))
                    ->when($filters['season_year'] ?? null, fn ($fields, $year) => $fields->where('season_year', $year))
                    ->select('id');
                $builder->whereIn('subject_id', $fieldIds);
            });
    }
}
