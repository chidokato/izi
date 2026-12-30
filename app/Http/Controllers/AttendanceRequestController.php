<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRequest;
use App\Models\Employee;
use App\Models\User;
use App\Models\RequestApproval;
use App\Models\Department;
use Illuminate\Http\Request;

class AttendanceRequestController extends Controller
{
    public function index(Request $request)
    {
        $baseQuery = AttendanceRequest::latest();

        $user = auth()->user();
        if ($user && !$user->isAdmin() && optional($user->employee)->level !== 'HR') {
            $baseQuery->where(function($q) use ($user) {
                $q->where('employee_id', $user->employee_id)
                  ->orWhereHas('requestApprovals', function($q2) use ($user) {
                      $q2->where('approver_id', $user->id);
                  })
                  ->orWhereHas('employee', function($q3) use ($user) {
                      $q3->where('manager_id', $user->employee_id)
                         ->orWhere('manager_l2_id', $user->employee_id);
                  });
            });
        }

        if ($request->filled('type')) {
            $baseQuery->where('type', $request->type);
        }

        if ($request->filled('department_id')) {
            $baseQuery->whereHas('employee', function($q) use ($request) {
                $q->where('department_id', $request->department_id);
            });
        }

        if ($request->filled('search_employee')) {
            $keyword = $request->search_employee;
            $baseQuery->whereHas('employee', function($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('employee_code', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('date')) {
            $dateInput = trim($request->date);
            $parts = preg_split('/\s+(?:to|đến)\s+/u', $dateInput);
            $parseFilterDate = function (string $raw): string {
                $raw = trim($raw);
                if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $raw)) {
                    return \Carbon\Carbon::createFromFormat('d/m/Y', $raw)->toDateString();
                }
                try {
                    return \Carbon\Carbon::parse($raw)->toDateString();
                } catch (\Exception $e) {
                    return $raw;
                }
            };

            $startDate = $parseFilterDate($parts[0]);
            $endDate = isset($parts[1]) ? $parseFilterDate($parts[1]) : $startDate;

            $baseQuery->whereDate('start_date', '<=', $endDate)
                      ->whereDate('end_date', '>=', $startDate);
        }

        $isHR = optional($user->employee)->level === 'HR' || $user->isAdmin();
        $empId = $user->employee_id;
        $userId = $user->id;

        $applyWaitingForMe = function($q) use ($isHR, $empId, $userId) {
            $q->where('attendance_requests.status', 'pending');

            $q->where(function($sub) use ($isHR, $empId, $userId) {
                // Step 1: current_approval_step == 1
                $sub->where(function($q1) use ($empId, $userId) {
                    $q1->where('current_approval_step', 1)
                       ->where(function($sub1) use ($empId, $userId) {
                           $sub1->whereHas('requestApprovals', function($qa) use ($userId) {
                               $qa->where('step', 1)->where('status', 'pending')->where('approver_id', $userId);
                           });
                           if ($empId) {
                               $sub1->orWhereHas('employee', function($qe) use ($empId) {
                                   $qe->where('manager_id', $empId);
                               });
                           }
                       });
                });

                // Step 2: current_approval_step == 2
                $sub->orWhere(function($q2) use ($empId, $userId) {
                    $q2->where('current_approval_step', 2)
                       ->where(function($sub2) use ($empId, $userId) {
                           $sub2->whereHas('requestApprovals', function($qa) use ($userId) {
                               $qa->where('step', 2)->where('status', 'pending')->where('approver_id', $userId);
                           });
                           if ($empId) {
                               $sub2->orWhereHas('employee', function($qe) use ($empId) {
                                   $qe->where('manager_l2_id', $empId);
                               });
                           }
                       });
                });

                // Step 3: current_approval_step == 3
                $sub->orWhere(function($q3) use ($isHR, $userId) {
                    $q3->where('current_approval_step', 3)
                       ->where(function($sub3) use ($isHR, $userId) {
                           $sub3->whereHas('requestApprovals', function($qa) use ($userId) {
                               $qa->where('step', 3)->where('status', 'pending')->where('approver_id', $userId);
                           });
                           if ($isHR) {
                               $sub3->orWhereRaw('1 = 1');
                           }
                       });
                });
            });
        };

        $waitingQuery = (clone $baseQuery);
        $applyWaitingForMe($waitingQuery);
        $waitingCount = $waitingQuery->count();

        $mineQuery = clone $baseQuery;
        $mineQuery->where('employee_id', $user->employee_id ?? 0);

        $counts = [
            'mine' => (clone $mineQuery)->count(),
            'waiting' => $waitingCount,
            'all' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'approved' => (clone $baseQuery)->where('status', 'approved')->count(),
            'rejected' => (clone $baseQuery)->where('status', 'rejected')->count(),
        ];

        $defaultStatus = $waitingCount > 0 ? 'waiting' : 'pending';
        $currentStatus = $request->input('status', $defaultStatus);
        if ($currentStatus === 'waiting' && $waitingCount == 0) {
            $currentStatus = 'pending';
        }

        $query = clone ($currentStatus === 'mine' ? $mineQuery : $baseQuery);
        $query->with(['employee.department', 'employee.manager', 'employee.managerL2', 'requestApprovals.approver']);

        if ($currentStatus === 'mine') {
            // The owner filter is already applied to $mineQuery.
        } elseif ($currentStatus === 'waiting') {
            $applyWaitingForMe($query);
        } elseif ($currentStatus !== 'all') {
            $query->where('status', $currentStatus);
        }

        $requests = $query->paginate(20)->withQueryString();

        $canBulkApprove = $user->isAdmin();
        if (!$canBulkApprove && $user->employee_id) {
            $canBulkApprove = Employee::where('manager_id', $user->employee_id)->exists() || 
                              Employee::where('manager_l2_id', $user->employee_id)->exists() ||
                              optional($user->employee)->level === 'HR' ||
                              \App\Models\RequestApproval::where('approver_id', $user->id)->exists();
        }

        $canFilterDepartment = optional($user->employee)->level === 'HR' || $user->isAdmin();
        $canSearchEmployee = $canFilterDepartment || strtolower(trim((string) optional($user->employee)->position)) === 'director';
        $canViewMineTab = $canFilterDepartment;
        $departments = collect();
        if ($canFilterDepartment) {
            $departmentQuery = Department::where('status', 'active');
            if ($request->filled('department_id')) {
                $departmentQuery->orWhere('id', $request->department_id);
            }
            $departments = $departmentQuery->orderBy('name')->get();
        }

        $data = compact('requests', 'canBulkApprove', 'counts', 'currentStatus', 'departments', 'canFilterDepartment', 'canSearchEmployee', 'canViewMineTab');

        if ($request->ajax()) {
            return response()->json([
                'tabs_html' => view('backend.attendance_requests._tabs', $data)->render(),
                'table_html' => view('backend.attendance_requests._table', $data)->render(),
                'current_status' => $currentStatus,
            ]);
        }

        return view('backend.attendance_requests.index', $data);
    }

    public function create()
    {
        $employees = Employee::with(['manager', 'managerL2'])->orderBy('name')->get();
        $currentUserEmployee = null;
        if (auth()->check() && auth()->user()->employee_id) {
            $currentUserEmployee = Employee::with(['manager', 'managerL2'])->find(auth()->user()->employee_id);
        }
        return view('backend.attendance_requests.create', compact('employees', 'currentUserEmployee'));
    }

    public function store(Request $request)
    {
        $type = $request->input('type');

        $rules = [
            'employee_id' => 'required|exists:employees,id',
            'type' => 'required|in:paid_leave,unpaid_leave,business_trip,attendance_adjustment,work_from_home,other,overtime',
            'reason' => 'required|string|max:1000',
        ];

        $messages = [
            'employee_id.required' => 'Vui lòng chọn nhân viên.',
            'employee_id.exists' => 'Nhân viên không tồn tại trong hệ thống.',
            'type.required' => 'Vui lòng chọn loại phiếu.',
            'reason.required' => 'Vui lòng nhập lý do/diễn giải.',
            'start_date_leave.required' => 'Vui lòng chọn ngày xin nghỉ.',
            'start_session_leave.required' => 'Vui lòng chọn buổi bắt đầu nghỉ.',
            'leave_days.required' => 'Vui lòng nhập số ngày nghỉ.',
            'leave_days.min' => 'Số ngày nghỉ tối thiểu là 0.5 ngày.',
            'start_date.required' => 'Vui lòng chọn ngày tháng hợp lệ.',
            'end_date.required' => 'Vui lòng chọn ngày kết thúc.',
            'end_date.after_or_equal' => 'Ngày kết thúc không được nhỏ hơn ngày bắt đầu.',
            'start_session.required' => 'Vui lòng chọn xác nhận công ra/vào.'
        ];

        if ($type === 'business_trip') {
            $request->merge([
                'start_date' => $request->input('start_date_business'),
                'end_date' => $request->input('end_date_business'),
            ]);
            $rules['start_date'] = 'required|date';
            $rules['end_date'] = 'required|date|after_or_equal:start_date';
        } elseif ($type === 'overtime') {
            $request->merge([
                'start_date' => $request->input('date_overtime') . ' ' . $request->input('start_time_overtime'),
                'end_date' => $request->input('date_overtime') . ' ' . $request->input('end_time_overtime'),
            ]);
            $rules['start_date'] = 'required|date';
            $rules['end_date'] = 'required|date|after_or_equal:start_date';
        } elseif ($type === 'attendance_adjustment') {
            $request->merge([
                'start_date' => $request->input('start_date_adj'),
                'end_date' => $request->input('start_date_adj'),
                'start_session' => $request->input('start_session_adj'),
                'end_session' => $request->input('start_session_adj'),
            ]);
            $rules['start_date'] = 'required|date';
            $rules['start_session'] = 'required|in:morning,afternoon';
        } else {
            // Leave request logic
            $startDate = $request->input('start_date_leave');
            $startSession = $request->input('start_session_leave');
            $leaveDays = (float) $request->input('leave_days');
            
            $rules['start_date_leave'] = 'required|date';
            $rules['start_session_leave'] = 'required|in:morning,afternoon';
            $rules['leave_days'] = 'required|numeric|min:0.5';

            if ($startDate && $startSession && $leaveDays > 0) {
                $current = \Carbon\Carbon::parse($startDate)->startOfDay();
                $daysAccumulated = 0;
                $lastLeaveDate = $current->copy();
                $isFirstDay = true;
                $lastDayValConsumed = 0;

                while ($daysAccumulated < $leaveDays) {
                    $dayOfWeek = $current->dayOfWeek;
                    $dailyValue = 0;
                    
                    if ($dayOfWeek >= 1 && $dayOfWeek <= 5) {
                        $dailyValue = 1;
                    } elseif ($dayOfWeek == 6) {
                        $dailyValue = 0.5;
                    }

                    if ($isFirstDay && $startSession === 'afternoon' && $dailyValue === 1) {
                        $dailyValue = 0.5;
                    } elseif ($isFirstDay && $startSession === 'afternoon' && $dailyValue === 0.5) {
                        $dailyValue = 0;
                    }

                    if ($dailyValue > 0) {
                        if ($daysAccumulated + $dailyValue > $leaveDays) {
                            $consumed = $leaveDays - $daysAccumulated;
                            $daysAccumulated += $consumed;
                            $lastDayValConsumed = $consumed;
                        } else {
                            $daysAccumulated += $dailyValue;
                            $lastDayValConsumed = $dailyValue;
                        }
                        $lastLeaveDate = $current->copy();
                    }

                    if ($daysAccumulated < $leaveDays) {
                        $current->addDay();
                        $isFirstDay = false;
                    }
                }

                $endsMidDay = false;
                if ($lastLeaveDate->dayOfWeek >= 1 && $lastLeaveDate->dayOfWeek <= 5) {
                    $startedAfternoonOnLastDay = ($lastLeaveDate->isSameDay(\Carbon\Carbon::parse($startDate))) && ($startSession === 'afternoon');
                    if ($lastDayValConsumed == 0.5 && !$startedAfternoonOnLastDay) {
                        $endsMidDay = true;
                    }
                }

                $request->merge([
                    'start_date' => $startDate,
                    'start_session' => $startSession,
                    'end_date' => $lastLeaveDate->toDateString(),
                    'end_session' => $endsMidDay ? 'morning' : 'afternoon',
                ]);
            }
        }

        $request->validate($rules, $messages);

        // Kiểm tra trùng thời gian (Overlap)
        $newStart = \Carbon\Carbon::parse($request->start_date);
        $newEnd = \Carbon\Carbon::parse($request->end_date);
        
        if ($newStart->format('H:i:s') === '00:00:00') {
            $newStart->setTime($request->start_session === 'afternoon' ? 13 : 0, 0, 0);
        }
        if ($newEnd->format('H:i:s') === '00:00:00') {
            $newEnd->setTime($request->end_session === 'morning' ? 12 : 23, 59, 59);
        }

        // Kiểm tra hạn chốt công ngày 20
        $cycleMonth = $newStart->month;
        $cycleYear = $newStart->year;
        
        if ($newStart->day > 15) {
            $cycleMonth += 1;
            if ($cycleMonth > 12) {
                $cycleMonth = 1;
                $cycleYear += 1;
            }
        }
        
        $deadline = \Carbon\Carbon::create($cycleYear, $cycleMonth, 22, 23, 59, 59);
        
        if (now() > $deadline) {
            $msg = 'Đã quá hạn chốt công. Các phiếu của kỳ công tháng ' . $cycleMonth . '/' . $cycleYear . ' (từ 16/' . ($cycleMonth == 1 ? 12 : $cycleMonth - 1) . ' đến 15/' . $cycleMonth . ') chỉ được tạo trước ngày 23 tháng ' . $cycleMonth . '.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['message' => $msg, 'errors' => ['time' => [$msg]]], 422);
            }
            return back()->withInput()->withErrors(['time' => $msg]);
        }

        $existingRequests = AttendanceRequest::where('employee_id', $request->employee_id)
            ->whereIn('status', ['pending', 'approved'])
            ->get();

        foreach ($existingRequests as $existing) {
            $existingStart = \Carbon\Carbon::parse($existing->start_date);
            $existingEnd = \Carbon\Carbon::parse($existing->end_date);
            
            if ($existingStart->format('H:i:s') === '00:00:00') {
                $existingStart->setTime($existing->start_session === 'afternoon' ? 13 : 0, 0, 0);
            }
            if ($existingEnd->format('H:i:s') === '00:00:00') {
                $existingEnd->setTime($existing->end_session === 'morning' ? 12 : 23, 59, 59);
            }

            if ($newStart <= $existingEnd && $newEnd >= $existingStart) {
                $msg = 'Thời gian này đã bị trùng với một phiếu khác đã tạo. Vui lòng chọn khoảng thời gian khác.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['message' => $msg, 'errors' => ['time' => [$msg]]], 422);
                }
                return back()->withInput()->withErrors(['time' => $msg]);
            }
        }

        if ($type === 'attendance_adjustment') {
            $startDate = \Carbon\Carbon::parse($request->start_date);
            $cycle = $this->getPayrollCycleBounds($startDate);
            $count = AttendanceRequest::where('employee_id', $request->employee_id)
                ->where('type', 'attendance_adjustment')
                ->whereDate('start_date', '>=', $cycle['start']->toDateString())
                ->whereDate('start_date', '<=', $cycle['end']->toDateString())
                ->whereIn('status', ['pending', 'approved'])
                ->count();
            
            if ($count >= 3) {
                $msg = 'Nhân viên này đã sử dụng hết 3 phiếu bổ sung công trong kỳ công ' . $cycle['label'] . '.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['message' => $msg, 'errors' => ['type' => [$msg]]], 422);
                }
                return back()->withInput()->withErrors(['type' => $msg]);
            }
        }

        $attendanceRequest = AttendanceRequest::create($request->all());

        $employee = Employee::find($request->employee_id);
        
        $adminUser = User::whereIn('permission', [1,2])->first();
        $hrEmployee = Employee::where('level', 'HR')->first();
        $hrUser = $hrEmployee ? User::where('employee_id', $hrEmployee->id)->first() : $adminUser;

        if ($employee && $employee->manager_id) {
            $managerUser = User::where('employee_id', $employee->manager_id)->first();
            $attendanceRequest->update(['current_approval_step' => 1]);
            RequestApproval::create([
                'request_id' => $attendanceRequest->id,
                'approver_id' => $managerUser ? $managerUser->id : ($adminUser->id ?? 1),
                'step' => 1,
                'status' => 'pending',
            ]);
        } else if ($employee && $employee->manager_l2_id) {
            $managerL2User = User::where('employee_id', $employee->manager_l2_id)->first();
            $attendanceRequest->update(['current_approval_step' => 2]);
            RequestApproval::create([
                'request_id' => $attendanceRequest->id,
                'approver_id' => $managerL2User ? $managerL2User->id : ($adminUser->id ?? 1),
                'step' => 2,
                'status' => 'pending',
            ]);
        } else {
            $attendanceRequest->update(['current_approval_step' => 3]);
            RequestApproval::create([
                'request_id' => $attendanceRequest->id,
                'approver_id' => $hrUser ? $hrUser->id : ($adminUser->id ?? 1),
                'step' => 3,
                'status' => 'pending',
            ]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã tạo phiếu thành công.'
            ]);
        }

        return redirect()->route('backend.attendance-requests.index')->with('success', 'Đã tạo phiếu thành công.');
    }

    public function edit($id)
    {
        $attendanceRequest = AttendanceRequest::with(['requestApprovals.approver', 'employee'])->findOrFail($id);
        $employees = Employee::orderBy('name')->get();
        return view('backend.attendance_requests.edit', compact('attendanceRequest', 'employees'));
    }

    public function update(Request $request, AttendanceRequest $attendanceRequest)
    {
        $request->validate([
            'status' => 'required|in:pending,approved,rejected,cancelled',
        ]);

        $user = auth()->user();
        $status = $request->status;
        $originalStatus = $attendanceRequest->status;

        $targetStep = $request->input('step', $attendanceRequest->current_approval_step);

        $adminUser = User::whereIn('permission', [1,2])->first();

        if ($status === 'approved') {
            RequestApproval::where('request_id', $attendanceRequest->id)
                ->where('step', $targetStep)
                ->update(['status' => 'approved', 'acted_at' => now(), 'approver_id' => $user->id]);

            if ($targetStep == 1) {
                $employee = $attendanceRequest->employee;
                if ($employee && $employee->manager_l2_id) {
                    $nextStep = 2;
                    $managerL2User = User::where('employee_id', $employee->manager_l2_id)->first();
                    $nextApproverId = $managerL2User ? $managerL2User->id : ($adminUser->id ?? 1);
                } else {
                    $nextStep = 3;
                    $hrEmployee = Employee::where('level', 'HR')->first();
                    $hrUser = $hrEmployee ? User::where('employee_id', $hrEmployee->id)->first() : $adminUser;
                    $nextApproverId = $hrUser ? $hrUser->id : ($adminUser->id ?? 1);
                }

                $nextReqApproval = RequestApproval::where('request_id', $attendanceRequest->id)->where('step', $nextStep)->first();
                if (!$nextReqApproval) {
                    RequestApproval::create([
                        'request_id' => $attendanceRequest->id,
                        'approver_id' => $nextApproverId,
                        'step' => $nextStep,
                        'status' => 'pending',
                    ]);
                }
                
                $attendanceRequest->update([
                    'current_approval_step' => $nextStep,
                    'status' => 'pending',
                ]);
                
                if ($originalStatus === 'approved' && $attendanceRequest->type === 'paid_leave') {
                    $days = $this->calculateLeaveDays($attendanceRequest);
                    $attendanceRequest->employee()->increment('annual_leave_balance', $days);
                }

                $message = 'Đã duyệt bước 1.';
                
            } else if ($targetStep == 2) {
                $nextStep = 3;
                $hrEmployee = Employee::where('level', 'HR')->first();
                $hrUser = $hrEmployee ? User::where('employee_id', $hrEmployee->id)->first() : $adminUser;
                $nextApproverId = $hrUser ? $hrUser->id : ($adminUser->id ?? 1);

                $nextReqApproval = RequestApproval::where('request_id', $attendanceRequest->id)->where('step', $nextStep)->first();
                if (!$nextReqApproval) {
                    RequestApproval::create([
                        'request_id' => $attendanceRequest->id,
                        'approver_id' => $nextApproverId,
                        'step' => $nextStep,
                        'status' => 'pending',
                    ]);
                }
                
                $attendanceRequest->update([
                    'current_approval_step' => $nextStep,
                    'status' => 'pending',
                ]);

                if ($originalStatus === 'approved' && $attendanceRequest->type === 'paid_leave') {
                    $days = $this->calculateLeaveDays($attendanceRequest);
                    $attendanceRequest->employee()->increment('annual_leave_balance', $days);
                }

                $message = 'Đã duyệt bước 2.';
                
            } else if ($targetStep == 3) {
                $attendanceRequest->update([
                    'status' => 'approved',
                    'approved_at' => now(),
                ]);

                if ($originalStatus !== 'approved' && $attendanceRequest->type === 'paid_leave') {
                    $days = $this->calculateLeaveDays($attendanceRequest);
                    $attendanceRequest->employee()->decrement('annual_leave_balance', $days);
                }

                $message = 'Đã duyệt hoàn tất.';
            }
        } else if ($status === 'rejected') {
            RequestApproval::where('request_id', $attendanceRequest->id)
                ->where('step', $targetStep)
                ->update(['status' => 'rejected', 'acted_at' => now(), 'approver_id' => $user->id]);
            
            if ($targetStep == 1) {
                RequestApproval::where('request_id', $attendanceRequest->id)->where('step', '>', 1)->delete();
                $attendanceRequest->update(['current_approval_step' => 1]);
            } else if ($targetStep == 2) {
                RequestApproval::where('request_id', $attendanceRequest->id)->where('step', '>', 2)->delete();
                $attendanceRequest->update(['current_approval_step' => 2]);
            }
            
            $attendanceRequest->update([
                'status' => 'rejected',
                'rejected_at' => now(),
            ]);

            if ($originalStatus === 'approved' && $attendanceRequest->type === 'paid_leave') {
                $days = $this->calculateLeaveDays($attendanceRequest);
                $attendanceRequest->employee()->increment('annual_leave_balance', $days);
            }

            $message = 'Đã từ chối phiếu.';
        } else if ($status === 'pending') {
            RequestApproval::where('request_id', $attendanceRequest->id)
                ->where('step', $targetStep)
                ->update(['status' => 'pending', 'acted_at' => null, 'approver_id' => $user->id]);
            
            if ($targetStep == 1) {
                RequestApproval::where('request_id', $attendanceRequest->id)->where('step', '>', 1)->delete();
                $attendanceRequest->update(['current_approval_step' => 1]);
            } else if ($targetStep == 2) {
                RequestApproval::where('request_id', $attendanceRequest->id)->where('step', '>', 2)->delete();
                $attendanceRequest->update(['current_approval_step' => 2]);
            }
            
            $attendanceRequest->update([
                'status' => 'pending',
                'approved_at' => null,
                'rejected_at' => null,
            ]);

            if ($originalStatus === 'approved' && $attendanceRequest->type === 'paid_leave') {
                $days = $this->calculateLeaveDays($attendanceRequest);
                $attendanceRequest->employee()->increment('annual_leave_balance', $days);
            }

            $message = 'Đã chuyển về chờ duyệt.';
        } else if ($status === 'cancelled') {
            $attendanceRequest->update(['status' => 'cancelled']);
            
            if ($originalStatus === 'approved' && $attendanceRequest->type === 'paid_leave') {
                $days = $this->calculateLeaveDays($attendanceRequest);
                $attendanceRequest->employee()->increment('annual_leave_balance', $days);
            }

            $message = 'Đã hủy phiếu.';
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message ?? 'Đã cập nhật trạng thái phiếu.',
                'status' => $attendanceRequest->status,
                'step' => $attendanceRequest->current_approval_step
            ]);
        }

        return redirect()->route('backend.attendance-requests.index')->with('success', $message ?? 'Đã cập nhật trạng thái phiếu.');
    }

    public function bulkApprove(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:attendance_requests,id',
            'status' => 'required|in:approved,rejected',
        ]);

        $user = auth()->user();
        $status = $request->status;
        $count = 0;

        foreach ($request->ids as $id) {
            $attendanceRequest = AttendanceRequest::find($id);
            if (!$attendanceRequest || $attendanceRequest->status !== 'pending') continue;

            $currentApproval = $attendanceRequest->requestApprovals->where('step', $attendanceRequest->current_approval_step)->first();
            
            $canApprove = false;
            if ($currentApproval) {
                if ($currentApproval->approver_id == $user->id || $user->isAdmin() || 
                    ($attendanceRequest->current_approval_step == 1 && optional($attendanceRequest->employee)->manager_id == $user->employee_id) ||
                    ($attendanceRequest->current_approval_step == 2 && optional($attendanceRequest->employee)->manager_l2_id == $user->employee_id) ||
                    ($attendanceRequest->current_approval_step == 3 && optional($user->employee)->level == 'HR')
                ) {
                    $canApprove = true;
                }
            }

            if (!$canApprove) continue;

            $originalStatus = $attendanceRequest->status;

            if ($status === 'approved') {
                $adminUser = User::whereIn('permission', [1,2])->first();
                RequestApproval::where('request_id', $attendanceRequest->id)
                    ->where('step', $attendanceRequest->current_approval_step)
                    ->update(['status' => 'approved', 'acted_at' => now(), 'approver_id' => $user->id]);

                if ($attendanceRequest->current_approval_step == 1) {
                    $employee = $attendanceRequest->employee;
                    if ($employee && $employee->manager_l2_id) {
                        $nextStep = 2;
                        $managerL2User = User::where('employee_id', $employee->manager_l2_id)->first();
                        $nextApproverId = $managerL2User ? $managerL2User->id : ($adminUser->id ?? 1);
                    } else {
                        $nextStep = 3;
                        $hrEmployee = Employee::where('level', 'HR')->first();
                        $hrUser = $hrEmployee ? User::where('employee_id', $hrEmployee->id)->first() : $adminUser;
                        $nextApproverId = $hrUser ? $hrUser->id : ($adminUser->id ?? 1);
                    }
                    
                    $attendanceRequest->update(['current_approval_step' => $nextStep]);
                    RequestApproval::create([
                        'request_id' => $attendanceRequest->id,
                        'approver_id' => $nextApproverId,
                        'step' => $nextStep,
                        'status' => 'pending',
                    ]);
                } else if ($attendanceRequest->current_approval_step == 2) {
                    $nextStep = 3;
                    $hrEmployee = Employee::where('level', 'HR')->first();
                    $hrUser = $hrEmployee ? User::where('employee_id', $hrEmployee->id)->first() : $adminUser;
                    $nextApproverId = $hrUser ? $hrUser->id : ($adminUser->id ?? 1);
                    
                    $attendanceRequest->update(['current_approval_step' => $nextStep]);
                    RequestApproval::create([
                        'request_id' => $attendanceRequest->id,
                        'approver_id' => $nextApproverId,
                        'step' => $nextStep,
                        'status' => 'pending',
                    ]);
                } else if ($attendanceRequest->current_approval_step == 3) {
                    $attendanceRequest->update([
                        'status' => 'approved',
                        'approved_at' => now(),
                    ]);

                    if ($originalStatus !== 'approved' && $attendanceRequest->type === 'paid_leave') {
                        $days = $this->calculateLeaveDays($attendanceRequest);
                        $attendanceRequest->employee()->decrement('annual_leave_balance', $days);
                    }
                }
            } else if ($status === 'rejected') {
                RequestApproval::where('request_id', $attendanceRequest->id)
                    ->where('step', $attendanceRequest->current_approval_step)
                    ->update(['status' => 'rejected', 'acted_at' => now(), 'approver_id' => $user->id]);
                
                $attendanceRequest->update([
                    'status' => 'rejected',
                    'rejected_at' => now(),
                ]);

                if ($originalStatus === 'approved' && $attendanceRequest->type === 'paid_leave') {
                    $days = $this->calculateLeaveDays($attendanceRequest);
                    $attendanceRequest->employee()->increment('annual_leave_balance', $days);
                }
            }
            $count++;
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã xử lý ' . $count . ' phiếu thành công.',
        ]);
    }

    public function destroy(AttendanceRequest $attendanceRequest)
    {
        $user = auth()->user();
        $hasAction = $attendanceRequest->requestApprovals()->where('status', '!=', 'pending')->exists();
        
        if ($hasAction) {
            return redirect()->route('backend.attendance-requests.index')->with('error', 'Không thể xóa phiếu đã có người duyệt hoặc từ chối.');
        }

        if (!$user->isAdmin() && $user->employee_id != $attendanceRequest->employee_id) {
            abort(403, 'Unauthorized action.');
        }

        if ($attendanceRequest->status === 'approved' && $attendanceRequest->type === 'paid_leave') {
            $days = $this->calculateLeaveDays($attendanceRequest);
            $attendanceRequest->employee()->increment('annual_leave_balance', $days);
        }

        $attendanceRequest->requestApprovals()->delete();
        $attendanceRequest->delete();
        return redirect()->route('backend.attendance-requests.index')->with('success', 'Đã xóa phiếu.');
    }

    public function checkLimit(Request $request)
    {
        $employeeId = $request->employee_id;
        $date = $request->date ? \Carbon\Carbon::parse($request->date) : now();
        $cycle = $this->getPayrollCycleBounds($date);
        
        if (!$employeeId) {
            return response()->json(['remaining' => 3, 'total' => 3, 'month' => $cycle['month'], 'cycle_label' => $cycle['label']]);
        }

        $count = AttendanceRequest::where('employee_id', $employeeId)
            ->where('type', 'attendance_adjustment')
            ->whereDate('start_date', '>=', $cycle['start']->toDateString())
            ->whereDate('start_date', '<=', $cycle['end']->toDateString())
            ->whereIn('status', ['pending', 'approved'])
            ->count();

        $remaining = max(0, 3 - $count);

        $employee = \App\Models\Employee::find($employeeId);
        $leaveBalance = $employee ? $employee->annual_leave_balance : 0;
        
        // Trừ đi các phiếu đang chờ duyệt (pending)
        $pendingLeaveDays = AttendanceRequest::where('employee_id', $employeeId)
            ->where('type', 'paid_leave')
            ->where('status', 'pending')
            ->get()
            ->sum(fn($r) => $this->calculateLeaveDays($r));
            
        $remainingBalance = max(0, $leaveBalance - $pendingLeaveDays);

        $punchDateStr = $request->filled('selected_date')
            ? \Carbon\Carbon::parse($request->selected_date)->toDateString()
            : $date->toDateString();
        $punchEntry = \Illuminate\Support\Facades\DB::table('attendance_entries')
            ->where('employee_id', $employeeId)
            ->where('work_date', $punchDateStr)
            ->first();
        $punchCheckin = ($punchEntry && $punchEntry->checkin !== null) ? substr((string) $punchEntry->checkin, 0, 5) : '';
        $punchCheckout = ($punchEntry && $punchEntry->checkout !== null) ? substr((string) $punchEntry->checkout, 0, 5) : '';

        return response()->json([
            'used' => $count,
            'remaining' => $remaining,
            'total' => 3,
            'month' => $cycle['month'],
            'cycle_label' => $cycle['label'],
            'leave_balance' => $remainingBalance,
            'checkin' => $punchCheckin,
            'checkout' => $punchCheckout,
        ]);
    }

    private function getPayrollCycleBounds(\Carbon\CarbonInterface $date): array
    {
        $cycleMonth = $date->day >= 16
            ? $date->copy()->startOfMonth()->addMonth()
            : $date->copy()->startOfMonth();

        $periodStart = $cycleMonth->copy()->subMonth()->day(16)->startOfDay();
        $periodEnd = $cycleMonth->copy()->day(15)->endOfDay();

        return [
            'month' => $cycleMonth->month,
            'label' => $periodStart->format('d/m') . ' - ' . $periodEnd->format('d/m/Y'),
            'start' => $periodStart,
            'end' => $periodEnd,
        ];
    }

    private function calculateLeaveDays(AttendanceRequest $req)
    {
        $start = \Carbon\Carbon::parse($req->start_date)->startOfDay();
        $end = \Carbon\Carbon::parse($req->end_date)->startOfDay();
        $days = 0;
        
        $current = $start->copy();
        while ($current->lte($end)) {
            $dayOfWeek = $current->dayOfWeek;
            if ($dayOfWeek >= 1 && $dayOfWeek <= 5) {
                $val = 1;
            } elseif ($dayOfWeek == 6) {
                $val = 0.5;
            } else {
                $val = 0;
            }
            
            if ($current->isSameDay($start) && $req->start_session == 'afternoon') {
                $val -= 0.5;
            }
            if ($current->isSameDay($end) && $req->end_session == 'morning') {
                $val -= 0.5;
            }
            if ($val < 0) $val = 0;
            
            $days += $val;
            $current->addDay();
        }
        return $days;
    }
}
