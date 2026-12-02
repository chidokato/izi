<div class="table-responsive">
    <table class="table table-striped table-nowrap align-middle">
        <thead class="table-light"><tr>
            <th style="width: 40px;">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="checkAll">
                </div>
            </th>
            <th>STT</th><th>Mã nhân viên</th><th>Họ tên</th><th>Phòng ban</th><th>Chức vụ</th><th>Loại đánh giá</th><th>Người duyệt lần 1</th><th>Người duyệt lần 2</th><th>Trạng thái</th><th>Phép năm</th><th>Thao tác</th>
        </tr></thead>
        <tbody>
            @forelse($employees as $employee)
            <tr>
                <td>
                    <div class="form-check">
                        <input class="form-check-input employee-checkbox" type="checkbox" value="{{ $employee->id }}">
                    </div>
                </td>
                <td>{{ $employees->firstItem() + $loop->index }}</td>
                <td>{{ $employee->employee_code }}</td>
                <td>{{ $employee->name }}</td>
                <td>
                    <select class="form-select form-select-sm department-select fw-bold text-dark" data-id="{{ $employee->id }}">
                        <option value="">----</option>
                        @if($employee->department_id && !$departments->contains('id', $employee->department_id))
                            <option value="{{ $employee->department_id }}" selected>{{ $employee->department_name }} (Ngừng hoạt động)</option>
                        @endif
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" @selected($employee->department_id == $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select class="form-select form-select-sm position-select fw-bold {{ $employee->position === 'director' ? 'text-danger' : ($employee->position === 'manager' ? 'text-primary' : ($employee->position === 'team_leader' ? 'text-info' : 'text-secondary')) }}" data-id="{{ $employee->id }}">
                        @foreach(['employee'=>'Nhân viên','team_leader'=>'Trưởng nhóm','manager'=>'Trưởng phòng','director'=>'Giám đốc'] as $value=>$label)
                            <option value="{{ $value }}" class="text-body" @selected($employee->position === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select class="form-select form-select-sm evaluation-type-select fw-bold text-primary" data-id="{{ $employee->id }}">
                        @foreach(\App\Models\EvaluationCriterion::getTargetTypes() as $value => $label)
                            <option value="{{ $value }}" @selected(($employee->evaluation_type ?? 'office') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select class="form-select form-select-sm manager-select" data-id="{{ $employee->id }}">
                        <option value="">----</option>
                        @foreach($managers as $manager)
                            @if($manager->id != $employee->id && ($manager->department_id == $employee->department_id || $employee->manager_id == $manager->id))
                                <option value="{{ $manager->id }}" @selected($employee->manager_id == $manager->id)>{{ $manager->name }} ({{ $manager->employee_code }})</option>
                            @endif
                        @endforeach
                    </select>
                </td>
                <td>
                    <select class="form-select form-select-sm hr-select" data-id="{{ $employee->id }}">
                        <option value="">----</option>
                        @foreach($hrs as $hr)
                            @if($hr->id != $employee->id && ($hr->department_id == $employee->department_id || $employee->manager_l2_id == $hr->id))
                                <option value="{{ $hr->id }}" @selected($employee->manager_l2_id == $hr->id)>{{ $hr->name }} ({{ $hr->employee_code }})</option>
                            @endif
                        @endforeach
                    </select>
                </td>
                <td>
                    <select class="form-select form-select-sm status-select fw-bold {{ $employee->status === 'active' ? 'text-success' : ($employee->status === 'inactive' ? 'text-warning' : ($employee->status === 'probation' ? 'text-info' : 'text-danger')) }}" data-id="{{ $employee->id }}" data-old-value="{{ $employee->status }}">
                        @foreach(['active'=>'Chính thức','probation'=>'Thử việc','inactive'=>'Công tác viên','resigned'=>'Nghỉ việc'] as $value=>$label)
                            <option value="{{ $value }}" class="text-body" @selected($employee->status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <input type="number" step="0.5" class="form-control form-control-sm annual-leave-input text-center" data-id="{{ $employee->id }}" value="{{ (float)$employee->annual_leave_balance }}" style="width: 70px;">
                </td>
                <td>
                    <div class="d-flex gap-2">
                        @if($employee->deleted_at)
                            <form action="{{ route('backend.employees.restore', $employee->id) }}" method="POST" class="d-inline-block">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-soft-success"><i class="ri-refresh-line"></i> Khôi phục</button>
                            </form>
                        @else
                            <a href="{{ route('backend.employees.edit', $employee->id) }}" class="btn btn-sm btn-soft-primary"><i class="ri-pencil-fill"></i> Sửa</a>
                            <form action="{{ route('backend.employees.destroy', $employee->id) }}" method="POST" class="d-inline-block delete-employee-form">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-soft-danger"><i class="ri-delete-bin-fill"></i> Xóa</button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="12" class="text-center text-muted py-4">Không có nhân viên phù hợp. Bạn có thể tạo nhân viên khi nhập file chấm công.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $employees->links() }}
