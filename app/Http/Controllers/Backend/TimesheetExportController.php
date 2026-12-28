<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Services\AttendanceHourCalculator;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TimesheetExportController extends Controller
{
    public function index(Request $request)
    {
        $tab = $this->resolveTab($request);
        $data = $this->buildReportData($request);
        $data['tab'] = $tab;

        if ($request->ajax()) {
            $partial = $tab === 'penalty'
                ? 'backend.timesheet_export._penalty_table'
                : 'backend.timesheet_export._table';

            return response()->json([
                'table_html' => view($partial, $data)->render(),
                'tab' => $tab,
            ]);
        }

        return view('backend.timesheet_export.index', $data);
    }

    private function resolveTab(Request $request): string
    {
        return $request->input('tab') === 'penalty' ? 'penalty' : 'cong';
    }

    public function export(Request $request)
    {
        $tab = $this->resolveTab($request);
        $data = $this->buildReportData($request);
        $reportData = $data['reportData'];
        $dates = $data['dates'];
        $from = $data['from'];
        $to = $data['to'];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($tab === 'penalty' ? 'Bảng lỗi phạt' : 'Bảng xuất công');

        $fixedLeft = ['Mã NV DXMB', 'HỌ TÊN', 'PHÒNG BAN', 'TÌNH TRẠNG', 'Ngày vào làm', 'Ngày hết thử việc'];
        $dateCount = count($dates);
        $totalColIndex = 6 + $dateCount + 1;

        foreach ($fixedLeft as $idx => $heading) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue($col . '1', $heading);
            $sheet->mergeCells($col . '1:' . $col . '2');
        }

        if ($dateCount > 0) {
            $startDateCol = Coordinate::stringFromColumnIndex(7);
            $endDateCol = Coordinate::stringFromColumnIndex(6 + $dateCount);
            $sheet->setCellValue($startDateCol . '1', 'THỨ/NGÀY');
            if ($dateCount > 1) {
                $sheet->mergeCells($startDateCol . '1:' . $endDateCol . '1');
            }

            $dayLabels = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
            foreach ($dates as $i => $dateStr) {
                $d = Carbon::parse($dateStr);
                $col = Coordinate::stringFromColumnIndex(7 + $i);
                $sheet->setCellValue($col . '2', $d->format('d/m') . "\n" . $dayLabels[$d->dayOfWeek]);
                $sheet->getStyle($col . '2')->getAlignment()->setWrapText(true);
                if ($d->dayOfWeek == 0) {
                    $sheet->getStyle($col . '2')->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setARGB('FF405189');
                    $sheet->getStyle($col . '2')->getFont()->getColor()->setARGB('FFFFFFFF');
                }
            }
        }

        $isPenalty = $tab === 'penalty';
        $rightHeadings = $isPenalty
            ? ["S.lần\nv.phạm", "Tổng phút\nv.phạm"]
            : ['Tổng công tính lương', "S.lần\nv.phạm", "S.phút\nv.phạm"];
        foreach ($rightHeadings as $offset => $heading) {
            $col = Coordinate::stringFromColumnIndex($totalColIndex + $offset);
            $sheet->setCellValue($col . '1', $heading);
            $sheet->mergeCells($col . '1:' . $col . '2');
        }

        $lastCol = Coordinate::stringFromColumnIndex($totalColIndex + count($rightHeadings) - 1);
        $sheet->getStyle('A1:' . $lastCol . '2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 11],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FFF3F6F9'],
            ],
        ]);
        // Re-apply Sunday header fill after header range fill
        foreach ($dates as $i => $dateStr) {
            if (Carbon::parse($dateStr)->dayOfWeek == 0) {
                $col = Coordinate::stringFromColumnIndex(7 + $i);
                $sheet->getStyle($col . '2')->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FF405189');
                $sheet->getStyle($col . '2')->getFont()->getColor()->setARGB('FFFFFFFF');
            }
        }

        $statusMap = [
            'active' => 'CT',
            'probation' => 'HTV',
            'collaborator' => 'CTV',
            'ctv' => 'CTV',
            'freelancer' => 'CTV',
        ];

        $rowNum = 3;
        foreach ($reportData as $emp) {
            $sheet->setCellValueExplicit('A' . $rowNum, (string) $emp['employee_code'], DataType::TYPE_STRING);
            $sheet->setCellValue('B' . $rowNum, $emp['name']);
            $sheet->setCellValue('C' . $rowNum, $emp['department_name']);
            $sheet->setCellValue('D' . $rowNum, $statusMap[$emp['status']] ?? strtoupper((string) $emp['status']));
            $sheet->setCellValue('E' . $rowNum, $emp['join_date']);
            $sheet->setCellValue('F' . $rowNum, $emp['probation_end']);

            foreach ($dates as $i => $dateStr) {
                $col = Coordinate::stringFromColumnIndex(7 + $i);
                $dayData = $emp['days'][$dateStr];
                if ($isPenalty) {
                    if ($dayData['is_non_working']) {
                        $sheet->setCellValue($col . $rowNum, '');
                    } else {
                        $sheet->setCellValue($col . $rowNum, (int) $dayData['penalty_minutes']);
                    }
                } else {
                    $val = $dayData['value'];
                    if ($val !== '' && is_numeric($val)) {
                        $sheet->setCellValue($col . $rowNum, (float) $val);
                    } else {
                        $sheet->setCellValue($col . $rowNum, $val);
                    }
                }
                $sheet->getStyle($col . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            if ($isPenalty) {
                $lateCountCol = Coordinate::stringFromColumnIndex($totalColIndex);
                $lateMinCol = Coordinate::stringFromColumnIndex($totalColIndex + 1);
                $sheet->setCellValue($lateCountCol . $rowNum, (int) $emp['late_early_count']);
                $sheet->setCellValue($lateMinCol . $rowNum, (int) $emp['late_early_minutes']);
                $sheet->getStyle($lateCountCol . $rowNum . ':' . $lateMinCol . $rowNum)
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            } else {
                $totalCongCol = Coordinate::stringFromColumnIndex($totalColIndex);
                $lateCountCol = Coordinate::stringFromColumnIndex($totalColIndex + 1);
                $lateMinCol = Coordinate::stringFromColumnIndex($totalColIndex + 2);

                $sheet->setCellValue($totalCongCol . $rowNum, round($emp['total_cong'], 2));
                $sheet->getStyle($totalCongCol . $rowNum)->getNumberFormat()->setFormatCode('0.##');
                $sheet->setCellValue($lateCountCol . $rowNum, (int) $emp['late_early_count']);
                $sheet->setCellValue($lateMinCol . $rowNum, (int) $emp['late_early_minutes']);
                $sheet->getStyle($totalCongCol . $rowNum . ':' . $lateMinCol . $rowNum)
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            $rowNum++;
        }

        $lastRow = max(2, $rowNum - 1);
        $sheet->getStyle('A1:' . $lastCol . $lastRow)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setARGB('FFDEE2E6');

        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(2)->setRowHeight(32);
        $sheet->getColumnDimension('A')->setWidth(15);
        $sheet->getColumnDimension('B')->setWidth(24);
        $sheet->getColumnDimension('C')->setWidth(20);
        $sheet->getColumnDimension('D')->setWidth(10);
        $sheet->getColumnDimension('E')->setWidth(14);
        $sheet->getColumnDimension('F')->setWidth(16);
        for ($i = 0; $i < $dateCount; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex(7 + $i))->setWidth(7);
        }
        for ($offset = 0; $offset < count($rightHeadings); $offset++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($totalColIndex + $offset))->setWidth(14);
        }

        $sheet->freezePane('C3');

        $filenamePrefix = $isPenalty ? 'bang-loi-phat-' : 'bang-xuat-cong-';
        $filename = $filenamePrefix . $from . '-den-' . $to . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function buildReportData(Request $request): array
    {
        $q = $request->input('q');
        $departmentId = $request->input('department');
        
        $now = Carbon::now();
        $today = $now->format('Y-m-d');
        // default 16 last month to 15 this month
        $defaultFrom = $now->copy()->subMonth()->format('Y-m-16');
        $defaultTo = $now->format('Y-m-15');
        
        $from = $request->input('from', $defaultFrom);
        $to = $request->input('to', $defaultTo);
        
        $startDate = Carbon::parse($from);
        $endDate = Carbon::parse($to);
        
        $dates = [];
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $dates[] = $date->format('Y-m-d');
        }

        $employeesQuery = DB::table('employees as e')
            ->leftJoin('departments as d', 'e.department_id', '=', 'd.id')
            ->select('e.id', 'e.employee_code', 'e.name', 'e.position', 'e.join_date', 'e.status', 'e.attendance_exempt', 'd.name as department_name')
            ->whereIn('e.status', ['active', 'probation']);
            
        if ($q) {
            $employeesQuery->where(function($query) use ($q) {
                $query->where('e.employee_code', 'like', '%'.$q.'%')
                      ->orWhere('e.name', 'like', '%'.$q.'%');
            });
        }
        if ($departmentId) {
            $employeesQuery->where('e.department_id', $departmentId);
        }
        
        $employees = $employeesQuery->orderBy('e.employee_code')->get();
        $employeeIds = $employees->pluck('id');

        $entries = DB::table('attendance_entries')
            ->whereIn('employee_id', $employeeIds)
            ->whereBetween('work_date', [$from, $to])
            ->get();
            
        $entriesGrouped = $entries->groupBy('employee_id');

        $schedules = DB::table('work_schedules')->get(['id', 'name', 'status', 'grace_period']);
        $activeSchedules = $schedules->where('status', 'active');
        $defaultSchedule = $activeSchedules->firstWhere('name', 'Giờ hành chính');
        $selectedSchedule = $defaultSchedule ? $defaultSchedule->id : ($activeSchedules->count() === 1 ? $activeSchedules->first()->id : null);
        
        $assignments = DB::table('employee_schedules')->whereIn('employee_id', $employeeIds)
            ->orderByDesc('effective_from')->get()->groupBy('employee_id');
        $rules = DB::table('work_schedule_rules')->whereIn('work_schedule_id', $schedules->pluck('id'))->get()
            ->keyBy(fn ($rule) => $rule->work_schedule_id.':'.$rule->day_of_week);
        
        $calculator = app(AttendanceHourCalculator::class);
        
        $requests = collect();
        if ($employeeIds->isNotEmpty()) {
            $requests = DB::table('attendance_requests')
                ->whereIn('employee_id', $employeeIds)
                ->where('status', 'approved')
                ->where(function($q) use ($from, $to) {
                    $q->whereBetween('start_date', [$from, $to])
                      ->orWhereBetween('end_date', [$from, $to])
                      ->orWhere(function($sq) use ($from, $to) {
                          $sq->where('start_date', '<', $from)->where('end_date', '>', $to);
                      });
                })->get();
        }
            
        $departments = DB::table('departments')->where('status', 'active')->orderBy('name')->pluck('name', 'id');

        $holidays = DB::table('holidays')
            ->whereBetween('holiday_date', [$from, $to])
            ->get()
            ->keyBy(fn ($h) => substr((string) $h->holiday_date, 0, 10));

        $reportData = [];
        
        foreach ($employees as $emp) {
            $empData = [
                'employee_code' => $emp->employee_code,
                'name' => $emp->name,
                'department_name' => $emp->department_name,
                'position' => $emp->position,
                'status' => $emp->status,
                'join_date' => $emp->join_date ? Carbon::parse($emp->join_date)->format('d/m/Y') : null,
                'probation_end' => $emp->join_date ? Carbon::parse($emp->join_date)->addMonths(2)->format('d/m/Y') : null,
                'days' => [],
                'total_hours' => 0,
                'total_cong' => 0,
                'late_early_count' => 0,
                'late_early_minutes' => 0,
            ];
            
            $empEntries = $entriesGrouped->get($emp->id, collect())->keyBy('work_date');
            $isExempt = !empty($emp->attendance_exempt);
            
            foreach ($dates as $dateStr) {
                $dayOfWeek = Carbon::parse($dateStr)->dayOfWeek;
                $entry = $empEntries->get($dateStr);
                if ($entry) {
                    $entry = clone $entry;
                }
                
                $matches = ($assignments->get($emp->id) ?? collect())->filter(fn ($assignment) => $assignment->effective_from <= $dateStr && ($assignment->effective_to === null || $assignment->effective_to >= $dateStr));
                $assignment = $matches->first();
                $scheduleId = $assignment ? $assignment->work_schedule_id : $selectedSchedule;
                $rule = $matches->count() > 1 ? null : $rules->get($scheduleId.':'.$dayOfWeek);
                $schedule = $schedules->firstWhere('id', $scheduleId);
                $gracePeriod = $schedule ? ($schedule->grace_period ?? 0) : 0;
                $isNonWorkingDay = ($dayOfWeek == 0) || (!$rule || !$rule->is_working_day);
                
                $dayRequests = $requests->filter(function ($r) use ($emp, $dateStr) {
                    return $r->employee_id == $emp->id
                        && $dateStr >= substr((string) $r->start_date, 0, 10)
                        && $dateStr <= substr((string) $r->end_date, 0, 10);
                });
                $req = $dayRequests->first();

                if ($rule && !$isNonWorkingDay) {
                    foreach ($dayRequests->where('type', 'attendance_adjustment') as $adjReq) {
                        if (!$entry) {
                            $entry = (object) ['checkin' => null, 'checkout' => null];
                        }
                        $adjSession = $adjReq->start_session;
                        if ($adjSession === 'morning' || $adjSession === 'full') {
                            $entry->checkin = substr($rule->start_time, 0, 5);
                        }
                        if ($adjSession === 'afternoon' || $adjSession === 'full') {
                            $entry->checkout = substr($rule->end_time, 0, 5);
                        }
                    }
                }
                
                $displayVal = '';
                $hours = 0;
                $cong = 0;
                $metrics = null;
                
                if ($entry) {
                    $metrics = $calculator->calculate($entry, $rule);
                    $hours = $metrics['regular_hours'] ?? 0;
                    $cong = $isNonWorkingDay ? 0 : ($metrics['cong'] ?? 0);
                    $displayVal = $isNonWorkingDay ? '' : $cong;
                } elseif ($rule && $rule->is_working_day) {
                    $displayVal = '0';
                    $hours = 0;
                    $cong = 0;
                }
                
                $empJoinDate = !empty($emp->join_date) ? substr((string) $emp->join_date, 0, 10) : null;
                $holiday = $holidays->get($dateStr);
                $isHoliday = $holiday && $holiday->type !== 'working_day' && (!$empJoinDate || $dateStr >= $empJoinDate);

                $dailyPenaltyMinutes = 0;
                if (!$isExempt && !$isNonWorkingDay && !$req && !$isHoliday && $entry && $entry->checkin !== null && $entry->checkout !== null && $entry->checkout >= $entry->checkin && $metrics !== null) {
                    $late = max(0, ($metrics['late_arrival'] ?? 0) - $gracePeriod);
                    $early = max(0, $metrics['early_departure'] ?? 0);
                    $dailyPenaltyMinutes = $late + $early;
                    if ($late > 0) {
                        $empData['late_early_count']++;
                        $empData['late_early_minutes'] += $late;
                    }
                    if ($early > 0) {
                        $empData['late_early_count']++;
                        $empData['late_early_minutes'] += $early;
                    }
                }

                if ($dayRequests->isNotEmpty() && !$isNonWorkingDay) {
                    $paidLeaveRequests = $dayRequests->where('type', 'paid_leave');
                    $unpaidLeaveReq = $dayRequests->firstWhere('type', 'unpaid_leave');
                    $businessTripReq = $dayRequests->firstWhere('type', 'business_trip');

                    if ($paidLeaveRequests->isNotEmpty()) {
                        $maxCong = ($dayOfWeek == 6 ? 0.5 : 1);
                        $paidCong = 0;
                        foreach ($paidLeaveRequests as $pReq) {
                            $pStart = substr((string) $pReq->start_date, 0, 10);
                            $pEnd = substr((string) $pReq->end_date, 0, 10);
                            if ($dayOfWeek == 6) {
                                $pVal = ($pReq->start_session == 'afternoon' && $pStart == $dateStr) ? 0 : 0.5;
                            } else {
                                $pVal = 1.0;
                                if ($pReq->start_session == 'afternoon' && $pStart == $dateStr) {
                                    $pVal -= 0.5;
                                }
                                if ($pReq->end_session == 'morning' && $pEnd == $dateStr) {
                                    $pVal -= 0.5;
                                }
                                $pVal = max(0, $pVal);
                            }
                            $paidCong += $pVal;
                        }
                        $paidCong = min($maxCong, $paidCong);

                        if ($paidCong > 0) {
                            $cong = min($maxCong, $cong + $paidCong);
                            $maxH = ($dayOfWeek == 6 ? 4 : 8);
                            $hours = min($maxH, $hours + ($paidCong * 8));
                            $displayVal = $paidCong >= 1 ? 'P' : 'P/2';
                        }
                    } elseif ($unpaidLeaveReq) {
                        $cong = 0;
                        $hours = 0;
                        $displayVal = '0';
                    } elseif ($businessTripReq) {
                        $bHours = $this->calculateBusinessTripHours($businessTripReq, $dateStr, $rule, $dayOfWeek);
                        $combinedHours = $hours + $bHours;
                        $cong = $calculator->calculateCongFromHours($combinedHours, $dayOfWeek == 6);
                        $maxH = ($dayOfWeek == 6 ? 4 : 8);
                        $hours = min($maxH, $combinedHours);
                        $displayVal = $cong;
                    }
                }
                
                if ($isHoliday && !$isNonWorkingDay) {
                    $holidayCong = (float) ($holiday->work_value ?? 1);
                    $cong = max($cong, $holidayCong);
                    $holidayHours = $holidayCong * 8;
                    $hours = max($hours, $holidayHours);
                    if ($displayVal === '' || $displayVal === '0' || $displayVal === 0) {
                        $displayVal = 'NL';
                    }
                }
                
                if ($isExempt && !$isNonWorkingDay && !$req && !$isHoliday && $dateStr <= $today) {
                    $cong = $dayOfWeek == 6 ? 0.5 : 1.0;
                    $hours = $dayOfWeek == 6 ? 4 : 8;
                    $displayVal = $cong;
                }

                if (is_numeric($displayVal)) {
                    $displayVal = $displayVal == floor($displayVal) ? number_format($displayVal, 0) : rtrim(rtrim(number_format($displayVal, 2, '.', ''), '0'), '.');
                }
                
                if ($isNonWorkingDay) {
                    $hours = 0;
                    $cong = 0;
                    if ($displayVal === '0' || $displayVal === '') {
                        $displayVal = ''; 
                    }
                }
                
                $empData['days'][$dateStr] = [
                    'value' => $displayVal,
                    'penalty_minutes' => $dailyPenaltyMinutes,
                    'is_sunday' => $dayOfWeek == 0,
                    'is_non_working' => $isNonWorkingDay,
                ];
                
                $empData['total_hours'] += $hours;
                $empData['total_cong'] += $cong;
            }
            
            $reportData[] = $empData;
        }

        return compact('reportData', 'dates', 'departments', 'from', 'to');
    }

    private function calculateBusinessTripHours(object $req, string $dateStr, ?object $rule, int $dayOfWeek): float
    {
        $dayStartStr = $dateStr . ' 00:00:00';
        $dayEndStr = $dateStr . ' 23:59:59';
        $reqStartStr = (string) $req->start_date;
        $reqEndStr = (string) $req->end_date;

        $actStart = max($reqStartStr, $dayStartStr);
        $actEnd = min($reqEndStr, $dayEndStr);
        if ($actEnd <= $actStart) {
            return 0;
        }

        if ($rule && $rule->start_time && $rule->end_time) {
            $seconds = fn (string $time) => (int) substr($time, 0, 2) * 3600 + (int) substr($time, 3, 2) * 60 + (int) substr($time, 6, 2);
            $overlap = fn (int $a, int $b, int $c, int $d) => max(0, min($b, $d) - max($a, $c));

            $t1 = $seconds(substr($actStart, 11, 8));
            $t2 = $seconds(substr($actEnd, 11, 8));
            $rStart = $seconds($rule->start_time);
            $rEnd = $seconds($rule->end_time);
            $workOverlap = $overlap($t1, $t2, $rStart, $rEnd);
            $breakOverlap = ($rule->break_start && $rule->break_end)
                ? $overlap($t1, $t2, $seconds($rule->break_start), $seconds($rule->break_end))
                : 0;

            return max(0, $workOverlap - $breakOverlap) / 3600;
        }

        $bHours = Carbon::parse($actEnd)->diffInMinutes(Carbon::parse($actStart)) / 60;

        return min($dayOfWeek == 6 ? 4 : 8, $bHours);
    }
}
