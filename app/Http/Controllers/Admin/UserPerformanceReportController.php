<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FieldSetup;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserPerformanceReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $report = $this->buildReport($filters);
        $report['trends'] = $this->buildSeasonTrends($filters['user_id'] ?? null);

        return view('admin.users.performance', [
            ...$report,
            'filters' => $filters,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'divisions' => \App\Models\Division::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $report = $this->buildReport($filters);
        $trends = $this->buildSeasonTrends($filters['user_id'] ?? null);
        $book = new Spreadsheet();

        $summary = $book->getActiveSheet();
        $summary->setTitle('Staff Performance');
        $headers = [
            'Staff Member', 'Email', 'Role', 'Division', 'Account Status', 'Owned Fields',
            'Assigned Fields', 'Supervised Fields', 'Unique Fields', 'Total Activities',
            'Completed', 'Completion Rate', 'Pending', 'Overdue', 'Early', 'On Time',
            'Late', 'Unclassified Completed',
        ];
        foreach ($headers as $i => $header) {
            $summary->setCellValue([$i + 1, 1], $header);
        }

        $row = 2;
        foreach ($report['rows'] as $item) {
            $staff = $item['user'];
            $values = [
                $staff->name, $staff->email, $staff->role, $staff->division?->name ?? 'Unassigned', $staff->is_active ? 'Active' : 'Inactive',
                $item['owned'], $item['assigned'], $item['supervised'], $item['unique_fields'],
                $item['total'], $item['completed'], $item['completion_rate'].'%',
                $item['pending'], $item['overdue'], $item['early'], $item['on_time'],
                $item['late'], $item['unclassified'],
            ];
            foreach ($values as $i => $value) {
                $summary->setCellValueExplicit([$i + 1, $row], (string) $value, DataType::TYPE_STRING);
            }
            $row++;
        }
        $this->styleSheet($summary, 'A1:R'.max(1, $row - 1), 'R');

        $details = $book->createSheet();
        $details->setTitle('Activity Details');
        $detailHeaders = [
            'Staff Member', 'Email', 'Responsibility', 'Field Setup', 'Season',
            'Season Year', 'Activity', 'DAS', 'Scheduled Date', 'Actual Completion Date',
            'Result', 'Days Early / Late',
        ];
        foreach ($detailHeaders as $i => $header) {
            $details->setCellValue([$i + 1, 1], $header);
        }
        $row = 2;
        foreach ($report['activityRows'] as $item) {
            $values = [
                $item['staff'], $item['email'], $item['responsibility'], $item['field'],
                $item['season'], $item['season_year'], $item['activity'], $item['das'],
                $item['scheduled'] ? \App\Support\PhilippineDate::numericDate($item['scheduled']) : '',
                $item['completed_at'] ? \App\Support\PhilippineDate::numericDate($item['completed_at']) : '',
                $item['result'], $item['variance'],
            ];
            foreach ($values as $i => $value) {
                $details->setCellValueExplicit([$i + 1, $row], (string) ($value ?? ''), DataType::TYPE_STRING);
            }
            $row++;
        }
        $this->styleSheet($details, 'A1:L'.max(1, $row - 1), 'L');

        $divisionSheet = $book->createSheet();
        $divisionSheet->setTitle('Division Comparisons');
        $divisionHeaders = ['Division', 'Staff Members', 'Field Assignments', 'Activities', 'Completed', 'Completion Rate', 'Pending', 'Overdue'];
        foreach ($divisionHeaders as $i => $header) $divisionSheet->setCellValue([$i + 1, 1], $header);
        $row = 2;
        foreach ($report['divisionComparisons'] as $comparison) {
            $values = [$comparison['label'], $comparison['staff_count'], $comparison['field_assignments'], $comparison['activities'], $comparison['completed'], $comparison['completion_rate'].'%', $comparison['pending'], $comparison['overdue']];
            foreach ($values as $i => $value) $divisionSheet->setCellValueExplicit([$i + 1, $row], (string) $value, DataType::TYPE_STRING);
            $row++;
        }
        $this->styleSheet($divisionSheet, 'A1:H'.max(1, $row - 1), 'H');

        $roleSheet = $book->createSheet();
        $roleSheet->setTitle('Role Comparisons');
        $roleHeaders = ['Role', 'Staff Members', 'Field Assignments', 'Activities', 'Completed', 'Completion Rate', 'Pending', 'Overdue'];
        foreach ($roleHeaders as $i => $header) {
            $roleSheet->setCellValue([$i + 1, 1], $header);
        }
        $row = 2;
        foreach ($report['roleComparisons'] as $comparison) {
            $values = [$comparison['label'], $comparison['staff_count'], $comparison['field_assignments'], $comparison['activities'], $comparison['completed'], $comparison['completion_rate'].'%', $comparison['pending'], $comparison['overdue']];
            foreach ($values as $i => $value) {
                $roleSheet->setCellValueExplicit([$i + 1, $row], (string) $value, DataType::TYPE_STRING);
            }
            $row++;
        }
        $this->styleSheet($roleSheet, 'A1:H'.max(1, $row - 1), 'H');

        $trendSheet = $book->createSheet();
        $trendSheet->setTitle('Seasonal Trends');
        $trendHeaders = [
            'Season', 'Season Year', 'Unique Fields', 'Total Activities',
            'Completed', 'Completion Rate', 'Pending', 'Overdue',
            'Early', 'On Time', 'Late', 'Unclassified Completed',
        ];
        foreach ($trendHeaders as $i => $header) {
            $trendSheet->setCellValue([$i + 1, 1], $header);
        }
        $row = 2;
        foreach ($trends as $trend) {
            $values = [
                $trend['season'], $trend['season_year'], $trend['unique_fields'],
                $trend['total'], $trend['completed'], $trend['completion_rate'].'%',
                $trend['pending'], $trend['overdue'], $trend['early'],
                $trend['on_time'], $trend['late'], $trend['unclassified'],
            ];
            foreach ($values as $i => $value) {
                $trendSheet->setCellValueExplicit([$i + 1, $row], (string) $value, DataType::TYPE_STRING);
            }
            $row++;
        }
        $this->styleSheet($trendSheet, 'A1:L'.max(1, $row - 1), 'L');

        $meta = $book->createSheet();
        $meta->setTitle('Report Details');
        $metaRows = [
            ['FSS - Staff Performance Report', ''],
            ['Generated at (Philippine time)', \App\Support\PhilippineDate::dateTime(now('Asia/Manila'))],
            ['Generated by', $request->user()->name],
            ['Staff included', count($report['rows'])],
            ['Activity detail rows', count($report['activityRows'])],
            ['Division groups in comparison', count($report['divisionComparisons'])],
            ['Role groups in comparison', count($report['roleComparisons'])],
            ['Historical seasons in trend', count($trends)],
            ['Trend scope', 'All available Dry and Wet seasons for the selected staff member, independent of the main season/year filters.'],
            ['Division filter', ($filters['division_id'] ?? null) ? (string) \App\Models\Division::find($filters['division_id'])?->name : 'All divisions'],
            ['Season', $filters['season'] ?? 'All'],
            ['Season year', $filters['season_year'] ?? 'All'],
            ['Staff filter', ($filters['user_id'] ?? null) ? (string) User::find($filters['user_id'])?->name : 'All staff'],
            ['Attribution', 'Activities are attributed separately to the field owner, assigned worker, and supervisor.'],
            ['Timing note', 'Early/on-time/late require both scheduled and actual completion dates. Completed legacy records without actual dates are classified as unclassified completed.'],
        ];
        foreach ($metaRows as $i => $values) {
            $meta->setCellValue('A'.($i + 1), $values[0]);
            $meta->setCellValueExplicit('B'.($i + 1), (string) $values[1], DataType::TYPE_STRING);
        }
        $meta->getStyle('A1:B1')->getFont()->setBold(true)->setSize(15);
        $meta->getColumnDimension('A')->setAutoSize(true);
        $meta->getColumnDimension('B')->setAutoSize(true);

        $filename = 'fss-staff-performance-'.now('Asia/Manila')->format('Ymd-His').'.xlsx';

        return response()->streamDownload(function () use ($book): void {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'season' => ['nullable', 'in:Dry,Wet'],
            'season_year' => ['nullable', 'integer', 'min:2000', 'max:2200'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'division_id' => ['nullable', 'integer', 'exists:divisions,id'],
        ]);
    }

    private function buildReport(array $filters): array
    {
        $users = User::query()->with('division')->when($filters['division_id'] ?? null, fn ($q, $id) => $q->where('division_id', $id))->orderBy('name')->get();
        $fields = FieldSetup::query()
            ->when($filters['season'] ?? null, fn ($q, $v) => $q->where('season', $v))
            ->when($filters['season_year'] ?? null, fn ($q, $v) => $q->where('season_year', $v))
            ->get();

        $metrics = [];
        foreach ($users as $user) {
            $metrics[$user->id] = [
                'user' => $user, 'owned' => 0, 'assigned' => 0, 'supervised' => 0,
                'field_ids' => [], 'total' => 0, 'completed' => 0, 'pending' => 0,
                'overdue' => 0, 'early' => 0, 'on_time' => 0, 'late' => 0,
                'unclassified' => 0,
            ];
        }

        $activityRows = [];
        $today = Carbon::now('Asia/Manila')->startOfDay();
        $responsibilities = [
            'user_id' => ['key' => 'owned', 'label' => 'Field owner'],
            'field_worker_id' => ['key' => 'assigned', 'label' => 'Field worker'],
            'field_supervisor_id' => ['key' => 'supervised', 'label' => 'Field supervisor'],
        ];

        foreach ($fields as $field) {
            foreach ($responsibilities as $foreignKey => $responsibility) {
                $staffId = $field->{$foreignKey};
                if (! $staffId || ! isset($metrics[$staffId])) {
                    continue;
                }
                if (! empty($filters['user_id']) && (int) $filters['user_id'] !== (int) $staffId) {
                    continue;
                }

                $entry = &$metrics[$staffId];
                $entry[$responsibility['key']]++;
                $entry['field_ids'][$field->id] = true;

                foreach ($field->activity_schedule ?? [] as $activity) {
                    $das = (string) (int) ($activity['das'] ?? -1);
                    $status = $field->activity_status[$das] ?? [];
                    $done = in_array($status['done'] ?? false, [true, 1, '1'], true);
                    $scheduled = $activity['scheduled_date'] ?? null;
                    $completedAt = $status['completed_at'] ?? $status['completedAt'] ?? null;
                    $result = 'Pending';
                    $variance = null;

                    $entry['total']++;
                    if ($done) {
                        $entry['completed']++;
                        if ($scheduled && $completedAt) {
                            $scheduledDate = Carbon::parse($scheduled, 'Asia/Manila')->startOfDay();
                            $actualDate = Carbon::parse($completedAt, 'Asia/Manila')->startOfDay();
                            if ($actualDate->lt($scheduledDate)) {
                                $result = 'Early';
                                $variance = -$actualDate->diffInDays($scheduledDate);
                                $entry['early']++;
                            } elseif ($actualDate->gt($scheduledDate)) {
                                $result = 'Late';
                                $variance = $actualDate->diffInDays($scheduledDate);
                                $entry['late']++;
                            } else {
                                $result = 'On Time';
                                $variance = 0;
                                $entry['on_time']++;
                            }
                        } else {
                            $result = 'Completed - No actual date';
                            $entry['unclassified']++;
                        }
                    } else {
                        $entry['pending']++;
                        if ($scheduled && Carbon::parse($scheduled, 'Asia/Manila')->startOfDay()->lt($today)) {
                            $result = 'Overdue';
                            $entry['overdue']++;
                        }
                    }

                    $activityRows[] = [
                        'staff' => $entry['user']->name,
                        'email' => $entry['user']->email,
                        'responsibility' => $responsibility['label'],
                        'field' => $field->field_name,
                        'season' => $field->season,
                        'season_year' => $field->season_year,
                        'activity' => $activity['activity'] ?? 'Activity',
                        'das' => $das,
                        'scheduled' => $scheduled,
                        'completed_at' => $completedAt,
                        'result' => $result,
                        'variance' => $variance,
                    ];
                }
                unset($entry);
            }
        }

        $rows = collect($metrics)->map(function (array $item): array {
            $item['unique_fields'] = count($item['field_ids']);
            unset($item['field_ids']);
            $item['completion_rate'] = $item['total'] > 0
                ? round($item['completed'] / $item['total'] * 100, 1)
                : 0;
            return $item;
        })->sortByDesc('unique_fields')->values();

        if (! empty($filters['user_id'])) {
            $rows = $rows->filter(fn ($item) => (int) $item['user']->id === (int) $filters['user_id'])->values();
        }

        $roleComparisons = $rows->groupBy(fn (array $item) => $item['user']->role)
            ->map(function ($roleRows, string $role): array {
                $activities = (int) $roleRows->sum('total');
                $completed = (int) $roleRows->sum('completed');

                return [
                    'role' => $role,
                    'label' => str($role)->replace('_', ' ')->title()->toString(),
                    'staff_count' => $roleRows->count(),
                    'field_assignments' => (int) $roleRows->sum(fn ($item) => $item['owned'] + $item['assigned'] + $item['supervised']),
                    'activities' => $activities,
                    'completed' => $completed,
                    'completion_rate' => $activities > 0 ? round($completed / $activities * 100, 1) : 0,
                    'pending' => (int) $roleRows->sum('pending'),
                    'overdue' => (int) $roleRows->sum('overdue'),
                ];
            })->sortBy('label')->values();

        $divisionComparisons = $rows->groupBy(fn (array $item) => $item['user']->division_id ?? 'unassigned')
            ->map(function ($divisionRows, $divisionId): array {
                $activities = (int) $divisionRows->sum('total');
                $completed = (int) $divisionRows->sum('completed');
                $division = $divisionRows->first()['user']->division;
                return [
                    'division_id' => $divisionId === 'unassigned' ? null : (int) $divisionId,
                    'label' => $division?->name ?? 'Unassigned division',
                    'staff_count' => $divisionRows->count(),
                    'field_assignments' => (int) $divisionRows->sum(fn ($item) => $item['owned'] + $item['assigned'] + $item['supervised']),
                    'activities' => $activities, 'completed' => $completed,
                    'completion_rate' => $activities > 0 ? round($completed / $activities * 100, 1) : 0,
                    'pending' => (int) $divisionRows->sum('pending'), 'overdue' => (int) $divisionRows->sum('overdue'),
                ];
            })->sortBy('label')->values();

        $totals = [
            'staff' => $rows->count(),
            'fields' => $fields->count(),
            'activities' => $rows->sum('total'),
            'completed' => $rows->sum('completed'),
            'pending' => $rows->sum('pending'),
            'overdue' => $rows->sum('overdue'),
        ];
        $totals['completion_rate'] = $totals['activities'] > 0
            ? round($totals['completed'] / $totals['activities'] * 100, 1)
            : 0;

        return compact('rows', 'activityRows', 'totals', 'roleComparisons', 'divisionComparisons');
    }

    private function buildSeasonTrends(?int $userId): array
    {
        $fields = FieldSetup::query()
            ->whereNotNull('season')
            ->whereNotNull('season_year')
            ->orderBy('season_year')
            ->get();

        $groups = [];
        $today = Carbon::now('Asia/Manila')->startOfDay();
        $responsibilities = ['user_id', 'field_worker_id', 'field_supervisor_id'];

        foreach ($fields as $field) {
            $season = ucfirst(strtolower((string) $field->season));
            if (! in_array($season, ['Dry', 'Wet'], true)) {
                continue;
            }

            $key = $field->season_year.'-'.$season;
            $groups[$key] ??= [
                'season' => $season,
                'season_year' => (int) $field->season_year,
                'field_ids' => [],
                'total' => 0, 'completed' => 0, 'pending' => 0, 'overdue' => 0,
                'early' => 0, 'on_time' => 0, 'late' => 0, 'unclassified' => 0,
            ];

            foreach ($responsibilities as $foreignKey) {
                $staffId = $field->{$foreignKey};
                if (! $staffId || ($userId && (int) $staffId !== (int) $userId)) {
                    continue;
                }

                $groups[$key]['field_ids'][$field->id] = true;
                foreach ($field->activity_schedule ?? [] as $activity) {
                    $das = (string) (int) ($activity['das'] ?? -1);
                    $status = $field->activity_status[$das] ?? [];
                    $done = in_array($status['done'] ?? false, [true, 1, '1'], true);
                    $scheduled = $activity['scheduled_date'] ?? null;
                    $completedAt = $status['completed_at'] ?? $status['completedAt'] ?? null;
                    $groups[$key]['total']++;

                    if (! $done) {
                        $groups[$key]['pending']++;
                        if ($scheduled && Carbon::parse($scheduled, 'Asia/Manila')->startOfDay()->lt($today)) {
                            $groups[$key]['overdue']++;
                        }
                        continue;
                    }

                    $groups[$key]['completed']++;
                    if (! $scheduled || ! $completedAt) {
                        $groups[$key]['unclassified']++;
                        continue;
                    }

                    $scheduledDate = Carbon::parse($scheduled, 'Asia/Manila')->startOfDay();
                    $actualDate = Carbon::parse($completedAt, 'Asia/Manila')->startOfDay();
                    if ($actualDate->lt($scheduledDate)) {
                        $groups[$key]['early']++;
                    } elseif ($actualDate->gt($scheduledDate)) {
                        $groups[$key]['late']++;
                    } else {
                        $groups[$key]['on_time']++;
                    }
                }
            }
        }

        return collect($groups)->map(function (array $item): array {
            $item['unique_fields'] = count($item['field_ids']);
            unset($item['field_ids']);
            $item['completion_rate'] = $item['total'] > 0
                ? round($item['completed'] / $item['total'] * 100, 1)
                : 0;
            $item['label'] = $item['season'].' '.$item['season_year'];
            return $item;
        })->sortBy(fn ($item) => sprintf('%04d-%d', $item['season_year'], $item['season'] === 'Dry' ? 0 : 1))
            ->values()
            ->all();
    }

    private function styleSheet($sheet, string $range, string $lastColumn): void
    {
        $sheet->getStyle('A1:'.$lastColumn.'1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '395120']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter($range);
        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
    }
}
