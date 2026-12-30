<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceCalendarController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'employee_id' => 'nullable|integer|exists:employees,id',
            'department_id' => 'nullable|integer|exists:departments,id',
            'month' => ['nullable', 'date_format:Y-m', 'regex:/^(19|20|21)\d{2}-(0[1-9]|1[0-2])$/'],
        ]);
        $departments = DB::table('departments')->where('status', 'active')->orderBy('name')->get(['id', 'name']);
        $departmentId = $request->input('department_id');
        $employeesQuery = \App\Models\Employee::with(['manager', 'managerL2']);
        if ($departmentId) {
            $employeesQuery->where('department_id', $departmentId);
        }
        $employees = $employeesQuery->orderBy('name')->orderBy('employee_code')->get();
        $canFilterEmployees = auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isHR());
        $canEditPunch = auth()->check() && auth()->user()->canEditAttendancePunch();
        if (auth()->check() && !$canFilterEmployees) {
            $employeeId = auth()->user()->employee_id;
        } else {
            $requestedEmployee = $employees->firstWhere('id', (int) $request->input('employee_id'));
            $employeeId = $requestedEmployee?->id ?: (auth()->check() && auth()->user()->employee_id && !$departmentId ? auth()->user()->employee_id : optional($employees->first())->id);
        }
        $employee = $employeeId ? DB::table('employees as e')->leftJoin('departments as d', 'd.id', '=', 'e.department_id')
            ->where('e.id', $employeeId)->select('e.*', 'd.name as department_name')->first() : null;
        $latest = $employee ? DB::table('attendance_entries')->where('employee_id', $employee->id)->max('work_date') : null;
        if ($request->filled('month')) {
            $month = CarbonImmutable::createFromFormat('!Y-m', $request->input('month'));
        } else {
            $refDate = CarbonImmutable::now('Asia/Ho_Chi_Minh');
            $month = $refDate->day >= 16 ? $refDate->startOfMonth()->addMonth() : $refDate->startOfMonth();
        }
            
        $periodStart = $month->copy()->subMonth()->day(16);
        $periodEnd = $month->copy()->day(15);
        
        $entries = $employee ? DB::table('attendance_entries')->where('employee_id', $employee->id)
            ->whereBetween('work_date', [$periodStart->toDateString(), $periodEnd->toDateString()])->get()->keyBy('work_date') : collect();

        $holidays = \Illuminate\Support\Facades\Schema::hasTable('holidays')
            ? DB::table('holidays')
                ->whereBetween('holiday_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
                ->get()
                ->keyBy(fn ($h) => substr((string) $h->holiday_date, 0, 10))
            : collect();
            
        $requests = $employee ? DB::table('attendance_requests')
            ->where('employee_id', $employee->id)
            ->whereIn('status', ['approved', 'pending'])
            ->whereDate('start_date', '<=', $periodEnd->toDateString())
            ->whereDate('end_date', '>=', $periodStart->toDateString())
            ->orderByRaw("CASE WHEN status = 'approved' THEN 0 ELSE 1 END")
            ->get() : collect();

        $schedules = DB::table('work_schedules')->get(['id', 'name', 'status', 'grace_period']);
        $activeSchedules = $schedules->where('status', 'active');
        $defaultSchedule = $activeSchedules->firstWhere('name', 'Giờ hành chính');
        $selectedSchedule = $defaultSchedule ? $defaultSchedule->id : ($activeSchedules->count() === 1 ? $activeSchedules->first()->id : null);
        $assignments = $employee ? DB::table('employee_schedules')->where('employee_id', $employee->id)->orderByDesc('effective_from')->get() : collect();
        $rules = DB::table('work_schedule_rules')->whereIn('work_schedule_id', $schedules->pluck('id'))->get()
            ->keyBy(fn ($rule) => $rule->work_schedule_id.':'.$rule->day_of_week);

        $labels = [
            'complete' => 'Hợp lệ', 'missing' => 'Thiếu một giờ chấm',
            'blank' => 'Vắng', 'overnight' => 'Kiểm tra ca qua đêm', 'no_data' => '',
            'leave' => 'Phép năm/thường', 'adjustment' => 'B.sung công', 'business' => 'c.tác',
            'holiday' => 'Nghỉ lễ',
        ];
        $totals = array_fill_keys(array_keys($labels), 0);
        $days = [];
        $today = CarbonImmutable::now('Asia/Ho_Chi_Minh')->toDateString();
        $employeeJoinDate = ($employee && !empty($employee->join_date)) ? substr((string) $employee->join_date, 0, 10) : null;
        $totalCongThucTe = 0;
        $totalCongTinhLuong = 0;
        $totalCongChuan = 0;
        $lateCount = 0;
        $earlyCount = 0;
        $lateMinutes = 0;
        $earlyMinutes = 0;

        for ($date = $periodStart->copy()->startOfWeek(); $date->lte($periodEnd->copy()->endOfWeek()); $date = $date->addDay()) {
            $inMonth = $date->between($periodStart, $periodEnd);
            $dateStr = $date->toDateString();
            $entry = $inMonth ? clone ($entries->get($dateStr) ?? (object)['checkin' => null, 'checkout' => null]) : null;
            if ($entry && !isset($entry->id)) { $entry = null; } // Only keep it if it's a real entry initially
            $status = 'no_data';
            $label = $labels[$status];
            
            // Find applicable approved request
            $req = $requests->first(function($r) use ($dateStr) {
                return $dateStr >= substr($r->start_date, 0, 10) && $dateStr <= substr($r->end_date, 0, 10);
            });

            // Chỉ tính phiếu đã duyệt (hoặc dùng để hiển thị ký hiệu)
            $isApprovedReq = $req && $req->status === 'approved';
            
            $matches = $assignments->filter(fn ($a) => $a->effective_from <= $dateStr && ($a->effective_to === null || $a->effective_to >= $dateStr));
            $scheduleId = $matches->first() ? $matches->first()->work_schedule_id : $selectedSchedule;
            $rule = $matches->count() > 1 ? null : $rules->get($scheduleId.':'.$date->dayOfWeek);
            $schedule = $schedules->firstWhere('id', $scheduleId);
            $gracePeriod = $schedule ? ($schedule->grace_period ?? 0) : 0;
            
            $isNonWorkingDay = ($date->dayOfWeek == 0) || ($rule && !$rule->is_working_day);

            if ($req && $isApprovedReq && $req->type === 'attendance_adjustment' && $inMonth && $rule && !$isNonWorkingDay) {
                if (!$entry) $entry = (object)['checkin' => null, 'checkout' => null];
                
                $adjSession = $req->start_session;
                
                if ($adjSession === 'morning' || $adjSession === 'full') {
                    $entry->checkin = substr($rule->start_time, 0, 5);
                }
                if ($adjSession === 'afternoon' || $adjSession === 'full') {
                    $entry->checkout = substr($rule->end_time, 0, 5);
                }
            }
            
            $cong = null;
            $workedCong = 0;
            $metrics = null;
            if ($entry && $rule && $inMonth) {
                $metrics = app(\App\Services\AttendanceHourCalculator::class)->calculate($entry, $rule);
                if ($rule->is_working_day && !$isNonWorkingDay) {
                    $cong = $metrics['cong'] ?? 0;
                    $workedCong = $cong;
                }
            }

            if ($entry) {
                if ($entry->checkin === null && $entry->checkout === null) {
                    $status = 'blank';
                } elseif ($entry->checkin === null || $entry->checkout === null) {
                    $status = 'missing';
                } elseif ($entry->checkout < $entry->checkin) {
                    $status = 'overnight';
                } else {
                    $status = 'complete';
                }
                $label = $status === 'missing' ? ($entry->checkin === null ? 'Thiếu vào' : 'Thiếu ra') : $labels[$status];
            }
            
            $paidCong = 0;
            $dayReq = $req ? clone $req : null;

            // Override status with request if it exists
            if ($dayReq && $inMonth && $isApprovedReq) {
                if ($dayReq->type === 'paid_leave' || $dayReq->type === 'unpaid_leave') {
                    $status = 'leave';
                    $label = ($dayReq->type === 'paid_leave') ? 'Phép năm' : 'Phép thường';
                    if ($dayReq->type === 'paid_leave' && !$isNonWorkingDay) {
                        if ($rule && $rule->is_working_day) {
                            if ($date->dayOfWeek == 6) {
                                $paidCong = 0.5;
                                if ($dayReq->start_session === 'afternoon' && substr($dayReq->start_date, 0, 10) == $dateStr) {
                                    $paidCong = 0;
                                }
                            } else {
                                $paidCong = 1;
                                if (($dayReq->start_session === 'afternoon' && substr($dayReq->start_date, 0, 10) == $dateStr) || ($dayReq->end_session === 'morning' && substr($dayReq->end_date, 0, 10) == $dateStr)) {
                                    $paidCong = 0.5;
                                }
                            }
                        }
                    }
                } elseif ($dayReq->type === 'attendance_adjustment') {
                    if (!$isNonWorkingDay) {
                        $status = 'adjustment';
                        $label = 'B.sung công';
                    }
                } elseif ($dayReq->type === 'business_trip') {
                    $status = 'business';
                    $label = 'c.tác';
                    
                    if ($rule && $rule->is_working_day && !$isNonWorkingDay) {
                        $seconds = fn ($time) => (int) substr($time, 0, 2) * 3600 + (int) substr($time, 3, 2) * 60 + (int) substr($time, 6, 2);
                        $overlap = fn ($a, $b, $c, $d) => max(0, min($b, $d) - max($a, $c));
                        
                        $rStart = $seconds($rule->start_time);
                        $rEnd = $seconds($rule->end_time);
                        $bStartSec = $rule->break_start ? $seconds($rule->break_start) : null;
                        $bEndSec = $rule->break_end ? $seconds($rule->break_end) : null;
                        
                        $dayStartStr = $dateStr . ' 00:00:00';
                        $dayEndStr = $dateStr . ' 23:59:59';
                        
                        $reqStartStr = $dayReq->start_date instanceof \Carbon\Carbon ? $dayReq->start_date->format('Y-m-d H:i:s') : (string)$dayReq->start_date;
                        $reqEndStr = $dayReq->end_date instanceof \Carbon\Carbon ? $dayReq->end_date->format('Y-m-d H:i:s') : (string)$dayReq->end_date;
                        
                        $actStart = max($reqStartStr, $dayStartStr);
                        $actEnd = min($reqEndStr, $dayEndStr);
                        
                        $bHours = 0;
                        if ($actEnd > $actStart) {
                            $t1 = $seconds(substr($actStart, 11, 8));
                            $t2 = $seconds(substr($actEnd, 11, 8));
                            
                            $workOverlap = $overlap($t1, $t2, $rStart, $rEnd);
                            $breakOverlap = ($bStartSec && $bEndSec) ? $overlap($t1, $t2, $bStartSec, $bEndSec) : 0;
                            
                            $bHours = ($workOverlap - $breakOverlap) / 3600;
                        }
                        
                        // A missing punch should not erase the hours covered by the other
                        // punch. Treat it as the scheduled boundary when adding business time.
                        $hasPunch = $entry && ($entry->checkin !== null || $entry->checkout !== null);
                        if ($hasPunch) {
                            $punchStart = $entry->checkin !== null ? $seconds($entry->checkin) : $rStart;
                            $punchEnd = $entry->checkout !== null ? $seconds($entry->checkout) : $rEnd;
                            $punchWorkOverlap = $overlap($punchStart, $punchEnd, $rStart, $rEnd);
                            $punchBreakOverlap = ($bStartSec && $bEndSec) ? $overlap($punchStart, $punchEnd, $bStartSec, $bEndSec) : 0;
                            $totalWorked = max(0, $punchWorkOverlap - $punchBreakOverlap) / 3600;
                        } else {
                            $totalWorked = 0;
                        }
                        $combined = $totalWorked + $bHours;
                        
                        if ($combined > 0 || $entry) {
                            if ($date->dayOfWeek == 6) {
                                $cong = ($combined > 2) ? 0.5 : 0;
                            } else {
                                if ($combined >= 6) {
                                    $cong = 1;
                                } elseif ($combined >= 2) {
                                    $cong = 0.5;
                                } else {
                                    $cong = 0;
                                }
                            }
                        } else {
                            $cong = null;
                        }

                        $defaultStartTime = ($rule && $rule->start_time) ? substr($rule->start_time, 0, 5) : '08:30';
                        $defaultEndTime = ($rule && $rule->end_time) ? substr($rule->end_time, 0, 5) : ($date->dayOfWeek == 6 ? '12:30' : '17:30');

                        $isStartDay = ($dateStr === substr($reqStartStr, 0, 10));
                        $isEndDay = ($dateStr === substr($reqEndStr, 0, 10));

                        $bStart = $isStartDay ? substr($reqStartStr, 11, 5) : $defaultStartTime;
                        if ($bStart === '00:00') $bStart = $defaultStartTime;

                        $bEnd = $isEndDay ? substr($reqEndStr, 11, 5) : $defaultEndTime;
                        if ($bEnd === '00:00' || $bEnd === '23:59') $bEnd = $defaultEndTime;

                        $dayReq->business_hours = $bHours;
                        $dayReq->business_start_time = $bStart;
                        $dayReq->business_end_time = $bEnd;
                    } elseif (!$isNonWorkingDay) {
                        // Fallback if no rule
                        $dayStartStr = $dateStr . ' 00:00:00';
                        $dayEndStr = $dateStr . ' 23:59:59';
                        $reqStartStr = $dayReq->start_date instanceof \Carbon\Carbon ? $dayReq->start_date->format('Y-m-d H:i:s') : (string)$dayReq->start_date;
                        $reqEndStr = $dayReq->end_date instanceof \Carbon\Carbon ? $dayReq->end_date->format('Y-m-d H:i:s') : (string)$dayReq->end_date;
                        $actStart = max($reqStartStr, $dayStartStr);
                        $actEnd = min($reqEndStr, $dayEndStr);
                        $bHours = 0;
                        if ($actEnd > $actStart) {
                            $bHours = (\Carbon\Carbon::parse($actEnd)->diffInMinutes(\Carbon\Carbon::parse($actStart))) / 60;
                            if ($bHours > 8) $bHours = 8;
                        }
                        if ($bHours > 0 || $entry) {
                            if ($date->dayOfWeek == 6) {
                                $cong = ($bHours > 2) ? 0.5 : 0;
                            } else {
                                if ($bHours >= 6) {
                                    $cong = 1;
                                } elseif ($bHours >= 2) {
                                    $cong = 0.5;
                                } else {
                                    $cong = 0;
                                }
                            }
                        } else {
                            $cong = null;
                        }

                        $defaultStartTime = '08:30';
                        $defaultEndTime = ($date->dayOfWeek == 6 ? '12:30' : '17:30');
                        $isStartDay = ($dateStr === substr($reqStartStr, 0, 10));
                        $isEndDay = ($dateStr === substr($reqEndStr, 0, 10));
                        $bStart = $isStartDay ? substr($reqStartStr, 11, 5) : $defaultStartTime;
                        if ($bStart === '00:00') $bStart = $defaultStartTime;
                        $bEnd = $isEndDay ? substr($reqEndStr, 11, 5) : $defaultEndTime;
                        if ($bEnd === '00:00' || $bEnd === '23:59') $bEnd = $defaultEndTime;

                        $dayReq->business_hours = $bHours;
                        $dayReq->business_start_time = $bStart;
                        $dayReq->business_end_time = $bEnd;
                    } else {
                        // Sunday or non-working day: 0 hours, no cong
                        $bHours = 0;
                        $cong = null;
                        $dayReq->business_hours = 0;
                        $dayReq->business_start_time = null;
                        $dayReq->business_end_time = null;
                    }
                }
                
                // If it's a paid leave, we also want to display the badge for 'công'
                if ($paidCong > 0 && !$isNonWorkingDay) {
                    if ($cong === null) {
                        $cong = $paidCong;
                    } else {
                        $maxCong = ($rule && $rule->day_of_week == 6) ? 0.5 : 1;
                        $cong = min($maxCong, $cong + $paidCong);
                    }
                }
            }

            if ($isNonWorkingDay) {
                $cong = null;
            } elseif ($inMonth && ($holiday = $holidays->get($dateStr)) && $holiday->type !== 'working_day' && (!$employeeJoinDate || $dateStr >= $employeeJoinDate)) {
                $cong = max($cong ?? 0, (float) $holiday->work_value);
                $status = 'holiday';
                $label = 'Nghỉ lễ: ' . $holiday->name;
            } elseif ($inMonth && $dateStr <= $today && !empty($employee->attendance_exempt) && !($req && $isApprovedReq)) {
                // Attendance-exempt employees receive the scheduled full-day credit without punch data.
                $cong = $date->dayOfWeek == 6 ? 0.5 : 1.0;
                $status = 'complete';
                $label = $labels['complete'];
            }

            if (!empty($employee->attendance_exempt) && $metrics !== null) {
                $metrics['late_arrival'] = 0;
                $metrics['early_departure'] = 0;
            }

            if ($inMonth) {
                if (!$isNonWorkingDay) {
                    if ($date->dayOfWeek == 6) {
                        $totalCongChuan += 0.5;
                    } else {
                        $totalCongChuan += 1.0;
                    }
                }

                if (!$isNonWorkingDay && $status === 'complete' && $metrics !== null && empty($employee->attendance_exempt)) {
                    $late = max(0, ($metrics['late_arrival'] ?? 0) - $gracePeriod);
                    $early = max(0, $metrics['early_departure'] ?? 0);
                    if ($late > 0) {
                        $lateCount++;
                        $lateMinutes += $late;
                    }
                    if ($early > 0) {
                        $earlyCount++;
                        $earlyMinutes += $early;
                    }
                }

                if (!isset($totals[$status])) $totals[$status] = 0;
                $totals[$status]++;
                
                if ($cong !== null) {
                    if ($req && in_array($req->type, ['paid_leave'])) {
                        $totalCongThucTe += $workedCong;
                    } else {
                        $totalCongThucTe += $cong;
                    }
                    $totalCongTinhLuong += $cong;
                }
            }
            $days[] = [
                'date' => clone $date,
                'in_month' => $inMonth,
                'today' => $dateStr === $today,
                'entry' => $entry,
                'status' => $status,
                'label' => $label,
                'request' => $inMonth ? $dayReq : null,
                'cong' => $cong,
                'metrics' => $metrics,
                'grace_period' => $gracePeriod,
                'is_non_working_day' => $isNonWorkingDay,
            ];
        }

        $currentUserEmployee = null;
        if (auth()->check() && auth()->user()->employee_id) {
            $currentUserEmployee = \App\Models\Employee::with(['manager', 'managerL2'])->find(auth()->user()->employee_id);
        }

        $lateEarlyCount = $lateCount + $earlyCount;
        $lateEarlyMinutes = $lateMinutes + $earlyMinutes;

        $monthlyEvaluation = ($employee && \Illuminate\Support\Facades\Schema::hasTable('evaluations'))
            ? \App\Models\Evaluation::with('grade')
                ->where('employee_id', $employee->id)
                ->where('month', (int) $month->month)
                ->where('year', (int) $month->year)
                ->first()
            : null;

        return view('backend.attendance.calendar', compact('employees', 'departments', 'departmentId', 'employee', 'currentUserEmployee', 'month', 'periodStart', 'periodEnd', 'days', 'totals', 'labels', 'latest', 'totalCongThucTe', 'totalCongTinhLuong', 'totalCongChuan', 'lateCount', 'earlyCount', 'lateMinutes', 'earlyMinutes', 'lateEarlyCount', 'lateEarlyMinutes', 'monthlyEvaluation', 'canFilterEmployees', 'canEditPunch'));
    }

    public function updatePunch(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->canEditAttendancePunch()) {
            return response()->json([
                'success' => false,
                'message' => 'Chỉ Super Admin và Nhân sự (HR) mới có quyền chỉnh sửa giờ vào/ra.',
            ], 403);
        }

        $request->merge([
            'checkin' => $request->filled('checkin') ? trim((string) $request->input('checkin')) : null,
            'checkout' => $request->filled('checkout') ? trim((string) $request->input('checkout')) : null,
        ]);

        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'work_date' => ['required', 'date_format:Y-m-d'],
            'checkin' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'checkout' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
        ], [
            'employee_id.required' => 'Vui lòng chọn nhân viên.',
            'employee_id.exists' => 'Nhân viên không tồn tại.',
            'work_date.required' => 'Ngày chấm công không hợp lệ.',
            'work_date.date_format' => 'Định dạng ngày không hợp lệ (YYYY-MM-DD).',
            'checkin.regex' => 'Giờ vào không đúng định dạng HH:mm (ví dụ: 08:30).',
            'checkout.regex' => 'Giờ ra không đúng định dạng HH:mm (ví dụ: 17:30).',
        ]);

        $checkin = $validated['checkin'] !== null
            ? (strlen($validated['checkin']) === 5 ? $validated['checkin'] . ':00' : $validated['checkin'])
            : null;
        $checkout = $validated['checkout'] !== null
            ? (strlen($validated['checkout']) === 5 ? $validated['checkout'] . ':00' : $validated['checkout'])
            : null;

        $employee = DB::table('employees')->where('id', $validated['employee_id'])->first();
        $existing = DB::table('attendance_entries')
            ->where('employee_id', $employee->id)
            ->where('work_date', $validated['work_date'])
            ->first();

        $now = now();
        $entryId = null;

        if ($existing) {
            $entryId = $existing->id;
            DB::table('attendance_entries')
                ->where('id', $existing->id)
                ->update([
                    'checkin' => $checkin,
                    'checkout' => $checkout,
                    'updated_at' => $now,
                ]);
        } elseif ($checkin !== null || $checkout !== null) {
            $manualFilename = '[Hệ thống] Chỉnh sửa giờ chấm trực tiếp';
            $manualImportId = DB::table('attendance_imports')
                ->where('filename', $manualFilename)
                ->value('id');

            if (!$manualImportId) {
                $importInsert = [
                    'filename' => $manualFilename,
                    'uploaded_by' => $user->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if (\Illuminate\Support\Facades\Schema::hasColumn('attendance_imports', 'status')) {
                    $importInsert['status'] = 'completed';
                }
                $manualImportId = DB::table('attendance_imports')->insertGetId($importInsert);
            }

            $insertData = [
                'employee_id' => $employee->id,
                'employee_name' => $employee->name,
                'work_date' => $validated['work_date'],
                'checkin' => $checkin,
                'checkout' => $checkout,
                'attendance_import_id' => $manualImportId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('attendance_entries', 'department_id')) {
                $insertData['department_id'] = $employee->department_id ?? null;
            }
            $entryId = DB::table('attendance_entries')->insertGetId($insertData);
        }

        if ($entryId && \Illuminate\Support\Facades\Schema::hasTable('audit_logs')) {
            DB::table('audit_logs')->insert([
                'user_id' => $user->id,
                'action' => $existing ? 'attendance_manual_punch_update' : 'attendance_manual_punch_create',
                'model_type' => 'attendance_entries',
                'model_id' => $entryId,
                'old_values' => $existing ? json_encode(['checkin' => $existing->checkin, 'checkout' => $existing->checkout]) : null,
                'new_values' => json_encode([
                    'employee_id' => $employee->id,
                    'work_date' => $validated['work_date'],
                    'checkin' => $checkin,
                    'checkout' => $checkout,
                ]),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật giờ vào/ra thành công.',
            'checkin' => $checkin ? substr($checkin, 0, 5) : null,
            'checkout' => $checkout ? substr($checkout, 0, 5) : null,
        ]);
    }

    public function swapPunch(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:attendance_entries,id'
        ]);

        $entry = DB::table('attendance_entries')->where('id', $request->input('id'))->first();
        if ($entry) {
            DB::table('attendance_entries')->where('id', $entry->id)->update([
                'checkin' => $entry->checkout,
                'checkout' => $entry->checkin,
            ]);
            return response()->json([
                'success' => true,
                'checkin' => $entry->checkout !== null ? substr($entry->checkout, 0, 5) : '—',
                'checkout' => $entry->checkin !== null ? substr($entry->checkin, 0, 5) : '—'
            ]);
        }
        return response()->json(['success' => false], 404);
    }
}
