<div class="table-responsive">
    <table class="table align-middle table-nowrap mb-0">
        <thead class="table-light">
            <tr>
                @if(isset($canBulkApprove) && $canBulkApprove)
                <th style="width: 40px;">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="checkAll">
                    </div>
                </th>
                @endif
                <th>Nhân viên</th>
                <th>Phòng ban</th>
                <th>Loại</th>
                <th>Thời gian</th>
                <th>Lý do</th>
                <th>Ngày tạo</th>
                <th>Quản lý duyệt</th>
                <th>Quản lý L2</th>
                <th>NS duyệt</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($requests as $req)
                <tr>
                    @if(isset($canBulkApprove) && $canBulkApprove)
                    <td>
                        <div class="form-check">
                            <input class="form-check-input request-checkbox" type="checkbox" value="{{ $req->id }}">
                        </div>
                    </td>
                    @endif
                    <td>
                        <div class="fw-medium">{{ optional($req->employee)->name_with_position }}</div>
                        <small class="text-muted">{{ optional($req->employee)->employee_code }}</small>
                    </td>
                    <td>{{ optional(optional($req->employee)->department)->name ?? '-' }}</td>
                    <td>
                        @if($req->type == 'paid_leave') Nghỉ phép
                        @elseif($req->type == 'unpaid_leave') Không lương
                        @elseif($req->type == 'business_trip') Công tác
                        @elseif($req->type == 'attendance_adjustment') Bổ sung công
                        @elseif($req->type == 'overtime') Làm tăng ca
                        @else {{ $req->type }} @endif
                    </td>
                    <td>
                        @if($req->type == 'business_trip' || $req->type == 'overtime')
                            {{ $req->start_date->format('H:i d/m/Y') }} 
                            @if($req->start_date != $req->end_date)
                            <br> - {{ $req->end_date->format('H:i d/m/Y') }}
                            @endif
                        @elseif($req->type == 'attendance_adjustment')
                            {{ $req->start_date->format('d/m/Y') }}<br>
                            <small class="text-muted">Xác nhận công ra/vào: {{ $req->start_session == 'morning' ? 'Vào' : 'Ra' }}</small>
                        @else
                            {{ $req->start_date->format('d/m/Y') }} <small class="text-muted">({{ $req->start_session == 'full' ? 'Cả ngày' : ($req->start_session == 'morning' ? 'Sáng' : 'Chiều') }})</small>
                            @if($req->start_date->format('Y-m-d') != $req->end_date->format('Y-m-d') || $req->start_session != $req->end_session)
                            <br> - {{ $req->end_date->format('d/m/Y') }} <small class="text-muted">({{ $req->end_session == 'full' ? 'Cả ngày' : ($req->end_session == 'morning' ? 'Sáng' : 'Chiều') }})</small>
                            @endif
                        @endif
                    </td>
                    <td>
                        <div style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; white-space: pre-wrap; word-break: break-word; min-width: 150px; max-width: 250px;" title="{{ $req->reason }}">{{ $req->reason }}</div>
                    </td>
                    <td>{{ $req->created_at->format('H:i d/m/Y') }}</td>
                    @php
                        $step1 = $req->requestApprovals->where('step', 1)->first();
                        $step2 = $req->requestApprovals->where('step', 2)->first();
                        $step3 = $req->requestApprovals->where('step', 3)->first();
                        
                        $canApproveStep1 = false;
                        if ($step1) {
                            if ($step1->approver_id == auth()->id() || auth()->user()->isAdmin() || optional($req->employee)->manager_id == auth()->user()->employee_id) {
                                $canApproveStep1 = true;
                            }
                        }
                        
                        $canApproveStep2 = false;
                        if ($step2) {
                            if ($step2->approver_id == auth()->id() || auth()->user()->isAdmin() || optional($req->employee)->manager_l2_id == auth()->user()->employee_id) {
                                $canApproveStep2 = true;
                            }
                        }

                        $canApproveStep3 = false;
                        if ($step3) {
                            if ($step3->approver_id == auth()->id() || auth()->user()->isAdmin() || optional(auth()->user()->employee)->level == 'HR') {
                                $canApproveStep3 = true;
                            }
                        }
                    @endphp
                    <td id="step1-container-{{ $req->id }}">
                        @if($step1)
                            @if($canApproveStep1)
                                <select class="form-select form-select-sm btn-quick-approve-select {{ $step1->status == 'approved' ? 'border-success text-success' : ($step1->status == 'rejected' ? 'border-danger text-danger' : 'border-warning text-warning') }}" data-id="{{ $req->id }}" data-step="1" style="font-weight: 600;">
                                    <option value="pending" class="text-warning" {{ $step1->status == 'pending' ? 'selected' : '' }}>Chờ duyệt</option>
                                    <option value="approved" class="text-success" {{ $step1->status == 'approved' ? 'selected' : '' }}>Đã duyệt</option>
                                    <option value="rejected" class="text-danger" {{ $step1->status == 'rejected' ? 'selected' : '' }}>Từ chối</option>
                                </select>
                            @else
                                @if($step1->status == 'approved') <span class="badge bg-success">Đã duyệt</span>
                                @elseif($step1->status == 'rejected') <span class="badge bg-danger">Từ chối</span>
                                @else <span class="badge bg-warning">Chờ duyệt</span> @endif
                            @endif
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td id="step2-container-{{ $req->id }}">
                        @if($step2)
                            @if($canApproveStep2)
                                <select class="form-select form-select-sm btn-quick-approve-select {{ $step2->status == 'approved' ? 'border-success text-success' : ($step2->status == 'rejected' ? 'border-danger text-danger' : 'border-warning text-warning') }}" data-id="{{ $req->id }}" data-step="2" style="font-weight: 600;">
                                    <option value="pending" class="text-warning" {{ $step2->status == 'pending' ? 'selected' : '' }}>Chờ duyệt</option>
                                    <option value="approved" class="text-success" {{ $step2->status == 'approved' ? 'selected' : '' }}>Đã duyệt</option>
                                    <option value="rejected" class="text-danger" {{ $step2->status == 'rejected' ? 'selected' : '' }}>Từ chối</option>
                                </select>
                            @else
                                @if($step2->status == 'approved') <span class="badge bg-success">Đã duyệt</span>
                                @elseif($step2->status == 'rejected') <span class="badge bg-danger">Từ chối</span>
                                @else <span class="badge bg-warning">Chờ duyệt</span> @endif
                            @endif
                        @elseif(!optional($req->employee)->manager_l2_id)
                            <span class="text-muted">-</span>
                        @else
                            @if($req->status == 'rejected' && $req->current_approval_step < 2)
                                <span class="badge bg-danger">Từ chối</span>
                            @elseif($req->status == 'cancelled')
                                <span class="badge bg-secondary">Đã hủy</span>
                            @elseif($req->current_approval_step == 2)
                                <span class="badge bg-warning">Chờ duyệt</span>
                            @else
                                <span class="badge bg-light text-dark">Chờ bước trước</span>
                            @endif
                        @endif
                    </td>
                    <td id="step3-container-{{ $req->id }}">
                        @if($step3)
                            @if($canApproveStep3)
                                <select class="form-select form-select-sm btn-quick-approve-select {{ $step3->status == 'approved' ? 'border-success text-success' : ($step3->status == 'rejected' ? 'border-danger text-danger' : 'border-warning text-warning') }}" data-id="{{ $req->id }}" data-step="3" style="font-weight: 600;">
                                    <option value="pending" class="text-warning" {{ $step3->status == 'pending' ? 'selected' : '' }}>Chờ duyệt</option>
                                    <option value="approved" class="text-success" {{ $step3->status == 'approved' ? 'selected' : '' }}>Đã duyệt</option>
                                    <option value="rejected" class="text-danger" {{ $step3->status == 'rejected' ? 'selected' : '' }}>Từ chối</option>
                                </select>
                            @else
                                @if($step3->status == 'approved') <span class="badge bg-success">Đã duyệt</span>
                                @elseif($step3->status == 'rejected') <span class="badge bg-danger">Từ chối</span>
                                @else <span class="badge bg-warning">Chờ duyệt</span> @endif
                            @endif
                        @else
                            @if($req->status == 'rejected' && $req->current_approval_step < 3)
                                <span class="badge bg-danger">Từ chối</span>
                            @elseif($req->status == 'cancelled')
                                <span class="badge bg-secondary">Đã hủy</span>
                            @elseif($req->current_approval_step == 3)
                                <span class="badge bg-warning">Chờ duyệt</span>
                            @else
                                <span class="badge bg-light text-dark">Chờ bước trước</span>
                            @endif
                        @endif
                    </td>
                    <td>
                        <div class="d-flex gap-1 align-items-center" id="action-buttons-{{ $req->id }}">
                            <a href="{{ route('backend.attendance-requests.edit', $req->id) }}" class="btn btn-sm btn-info">Chi tiết</a>
                            @php
                                $hasAction = $req->requestApprovals->where('status', '!=', 'pending')->count() > 0;
                                $isOwnerOrAdmin = (auth()->user()->isAdmin() || auth()->user()->employee_id == $req->employee_id);
                            @endphp
                            @if($isOwnerOrAdmin)
                                <form action="{{ route('backend.attendance-requests.destroy', $req->id) }}" method="POST" class="d-inline-block form-delete-request">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" @if($hasAction) disabled title="Không thể xóa phiếu đã có người thao tác duyệt" @endif><i class="ri-delete-bin-line"></i></button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ (isset($canBulkApprove) && $canBulkApprove) ? 11 : 10 }}" class="text-center">Chưa có dữ liệu</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">
    {{ $requests->links() }}
</div>
