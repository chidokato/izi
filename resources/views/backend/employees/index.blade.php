@extends('backend.layouts.app')
@section('title', 'Nhân viên')
@section('page_title', 'Danh sách nhân viên')
@section('breadcrumb', 'Nhân viên')
@section('content')
@if($errors->any())
    <div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
@endif
@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container .select2-selection--single {
            height: 38px;
            border: 1px solid #ced4da;
            display: flex;
            align-items: center;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
    </style>
@endpush

@if(session('import_leave_result'))
    @php
        $res = session('import_leave_result');
    @endphp
    @if(isset($res['success']) && !$res['success'])
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <i class="ri-error-warning-line me-2 fs-16 align-middle"></i> <strong>Lỗi đọc file:</strong> {{ $res['message'] }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @else
        <div class="card border border-{{ $res['error_count'] > 0 ? 'warning' : 'success' }} mb-3 shadow-sm">
            <div class="card-header bg-{{ $res['error_count'] > 0 ? 'warning' : 'success' }}-subtle d-flex flex-wrap justify-content-between align-items-center py-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="ri-{{ $res['error_count'] > 0 ? 'alert-fill text-warning' : 'checkbox-circle-fill text-success' }} fs-20"></i>
                    <h6 class="card-title mb-0 fw-bold">Kết quả đồng bộ phép năm từ file</h6>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <span class="badge bg-success fs-13 px-2 py-1"><i class="ri-check-line me-1"></i> Thành công: {{ $res['success_count'] }} nhân viên</span>
                    @if($res['error_count'] > 0)
                        <span class="badge bg-danger fs-13 px-2 py-1"><i class="ri-close-line me-1"></i> Lỗi: {{ $res['error_count'] }} dòng</span>
                    @endif
                    <span class="badge bg-secondary fs-13 px-2 py-1">Tổng: {{ $res['total'] }} dòng</span>
                </div>
            </div>
            @if($res['error_count'] > 0)
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong class="text-danger"><i class="ri-error-warning-line me-1"></i> Danh sách chi tiết các dòng gặp lỗi ({{ $res['error_count'] }} dòng):</strong>
                        <span class="text-muted fs-12">Vui lòng kiểm tra lại file Excel theo số dòng tương ứng bên dưới</span>
                    </div>
                    <div class="table-responsive" style="max-height: 280px; overflow-y: auto;">
                        <table class="table table-sm table-bordered table-striped mb-0 align-middle">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th style="width: 100px;" class="text-center">Dòng Excel</th>
                                    <th style="width: 160px;">Mã nhân viên</th>
                                    <th>Họ và tên</th>
                                    <th style="width: 130px;" class="text-center">Số phép nhập</th>
                                    <th>Lý do lỗi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($res['errors'] as $err)
                                    <tr>
                                        <td class="text-center fw-bold">Dòng {{ $err['row'] }}</td>
                                        <td><code>{{ $err['code'] }}</code></td>
                                        <td>{{ $err['name'] }}</td>
                                        <td class="text-center fw-bold text-danger">{{ $err['balance'] }}</td>
                                        <td class="text-danger fw-semibold"><i class="ri-close-circle-fill me-1"></i> {{ $err['reason'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    @endif
@endif

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <form id="employees-filter-form" method="get" action="{{ route('backend.employees.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            @if(request('view_deleted'))
                <input type="hidden" name="view_deleted" value="1">
            @endif

            <div class="position-relative" style="min-width: 200px;">
                <input id="employee-q" class="form-control pe-4" name="q" value="{{ request('q') }}" placeholder="Tìm mã hoặc tên NV..." autocomplete="off">
                <button type="button" id="employees-search-clear" class="btn btn-link position-absolute end-0 top-50 translate-middle-y text-muted p-0 me-2 text-decoration-none {{ trim((string) request('q', '')) === '' ? 'd-none' : '' }}" aria-label="Xóa tìm kiếm">
                    <i class="ri-close-line"></i>
                </button>
            </div>

            <div style="min-width: 190px;">
                <select id="employee-department" name="department_id" class="form-select select2">
                    <option value="">Tất cả phòng ban</option>
                    <option value="none" @selected(request('department_id') === 'none')>Chưa có phòng ban</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->id }}" @selected((string)request('department_id') === (string)$department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
            </div>

            <select id="employee-position" name="position" class="form-select" style="width: auto; min-width: 135px;">
                <option value="">Tất cả chức vụ</option>
                @foreach(['employee'=>'Nhân viên','team_leader'=>'Trưởng nhóm','manager'=>'Trưởng phòng','director'=>'Giám đốc'] as $value=>$label)
                    <option value="{{ $value }}" @selected(request('position') === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <select id="employee-status" name="status" class="form-select" style="width: auto; min-width: 145px;">
                <option value="">Tất cả trạng thái</option>
                @foreach(['active'=>'Chính thức','probation'=>'Thử việc','inactive'=>'Công tác viên','resigned'=>'Nghỉ việc'] as $value=>$label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <button type="button" id="employees-filter-reset" class="btn btn-soft-secondary text-nowrap" title="Làm mới">
                <i class="ri-refresh-line"></i>
            </button>
        </form>

        <div class="d-flex flex-wrap gap-2 ms-auto">
            @if(request('view_deleted'))
                <a href="{{ route('backend.employees.index') }}" class="btn btn-info text-nowrap" title="Danh sách hiện tại"><i class="ri-eye-line align-bottom me-1"></i>Hiện tại</a>
            @else
                <a href="{{ route('backend.employees.index', ['view_deleted' => 1]) }}" class="btn btn-warning text-nowrap" title="Đã xóa / Ẩn"><i class="ri-eye-off-line align-bottom me-1"></i>Đã xóa</a>
            @endif
            <button type="button" class="btn btn-secondary text-nowrap" title="Up file phép năm" onclick="document.getElementById('import-leave-input').click()"><i class="ri-file-excel-line align-bottom me-1"></i>Nhập phép</button>
            <a href="{{ route('backend.employees.create') }}" class="btn btn-success text-nowrap" title="Thêm nhân viên"><i class="ri-add-line align-bottom me-1"></i>Thêm NV</a>
            <form id="import-leave-form" action="{{ route('backend.employees.import-leave') }}" method="POST" enctype="multipart/form-data" class="d-none">
                @csrf
                <input type="file" name="file" id="import-leave-input" accept=".xlsx,.xls,.csv" onchange="document.getElementById('import-leave-form').submit()">
            </form>
        </div>
    </div>
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
                <button type="button" class="btn btn-sm btn-primary d-none" id="btn-bulk-edit-manager">Cập nhật hàng loạt</button>
            </div>
        </div>
        <div id="employees-table-container">
            @include('backend.employees._table')
        </div>
    </div>
</div>

<template id="bulk-manager-template">
    <div class="mb-3 text-start">
        <label class="form-label">Phòng ban</label>
        <select id="swal-bulk-department" class="form-select">
            <option value="no_change">-- Giữ nguyên --</option>
            <option value="">-- Bỏ trống --</option>
            @foreach($departments as $department)
                <option value="{{ $department->id }}">{{ $department->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="mb-3 text-start">
        <label class="form-label">Loại đánh giá</label>
        <select id="swal-bulk-evaluation-type" class="form-select">
            <option value="no_change">-- Giữ nguyên --</option>
            @foreach(\App\Models\EvaluationCriterion::getTargetTypes() as $val => $label)
                <option value="{{ $val }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="mb-3 text-start">
        <label class="form-label">Người duyệt lần 1</label>
        <select id="swal-bulk-manager" class="form-select">
            <option value="no_change">-- Giữ nguyên --</option>
            <option value="">-- Bỏ trống --</option>
            @foreach($managers as $manager)
                <option value="{{ $manager->id }}">{{ $manager->name }} ({{ $manager->employee_code }})</option>
            @endforeach
        </select>
    </div>
    <div class="text-start">
        <label class="form-label">Người duyệt lần 2</label>
        <select id="swal-bulk-hr" class="form-select">
            <option value="no_change">-- Giữ nguyên --</option>
            <option value="">-- Bỏ trống --</option>
            @foreach($hrs as $hr)
                <option value="{{ $hr->id }}">{{ $hr->name }} ({{ $hr->employee_code }})</option>
            @endforeach
        </select>
    </div>
</template>
@endsection

@push('styles')
<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
<style>
    /* Fix daterangepicker z-index over sweetalert */
    .daterangepicker {
        z-index: 10000 !important;
    }
</style>
@endpush

@push('scripts')
<script type="text/javascript" src="https://cdn.jsdelivr.net/jquery/latest/jquery.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toastMixin = Swal.mixin({
            toast: true,
            position: 'bottom-start',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });

        const btnBulk = document.getElementById('btn-bulk-edit-manager');

        function toggleBulkBtn() {
            if (!btnBulk) return;
            const checkedCount = document.querySelectorAll('.employee-checkbox:checked').length;
            if (checkedCount > 0) {
                btnBulk.classList.remove('d-none');
            } else {
                btnBulk.classList.add('d-none');
            }
        }

        function bindTableEvents() {
        document.querySelectorAll('.status-select').forEach(select => {
            select.addEventListener('change', function () {
                const employeeId = this.dataset.id;
                const status = this.value;
                const oldValue = this.dataset.oldValue;
                const url = `{{ route('backend.employees.change-status', ':id') }}`.replace(':id', employeeId);
                const selectElement = this;

                const sendStatusRequest = (payload) => {
                    // Update text color
                    selectElement.classList.remove('text-success', 'text-warning', 'text-danger', 'text-info');
                    if (status === 'active') selectElement.classList.add('text-success');
                    else if (status === 'inactive') selectElement.classList.add('text-warning');
                    else if (status === 'resigned') selectElement.classList.add('text-danger');
                    else if (status === 'probation') selectElement.classList.add('text-info');

                    fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            selectElement.dataset.oldValue = status;
                            if (payload.annual_leave_balance !== undefined) {
                                // Update the annual leave input next to it
                                const row = selectElement.closest('tr');
                                const leaveInput = row.querySelector('.annual-leave-input');
                                if (leaveInput) leaveInput.value = data.annual_leave_balance;
                            }
                            toastMixin.fire({
                                icon: 'success',
                                title: data.message
                            });
                        } else {
                            selectElement.value = oldValue;
                            toastMixin.fire({
                                icon: 'error',
                                title: data.message || 'Có lỗi xảy ra!'
                            });
                        }
                    })
                    .catch(error => {
                        selectElement.value = oldValue;
                        toastMixin.fire({
                            icon: 'error',
                            title: 'Lỗi máy chủ!'
                        });
                    });
                };

                if (status === 'active' && oldValue !== 'active') {
                    const today = moment().format('DD/MM/YYYY');
                    Swal.fire({
                        title: 'Chuyển sang Chính thức',
                        html: `
                            <div class="text-start mb-3">
                                <label class="form-label">Ngày làm việc chính thức</label>
                                <input type="text" id="swal-join-date" class="form-control" value="${today}">
                            </div>
                            <div class="text-start">
                                <label class="form-label">Phép năm khởi tạo</label>
                                <input type="number" id="swal-annual-leave" class="form-control" value="0" step="0.5" min="0">
                            </div>
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Lưu',
                        cancelButtonText: 'Hủy',
                        didOpen: () => {
                            $('#swal-join-date').daterangepicker({
                                singleDatePicker: true,
                                showDropdowns: true,
                                autoUpdateInput: true,
                                locale: {
                                    format: 'DD/MM/YYYY',
                                    daysOfWeek: ["CN", "T2", "T3", "T4", "T5", "T6", "T7"],
                                    monthNames: ["Tháng 1", "Tháng 2", "Tháng 3", "Tháng 4", "Tháng 5", "Tháng 6", "Tháng 7", "Tháng 8", "Tháng 9", "Tháng 10", "Tháng 11", "Tháng 12"],
                                    firstDay: 1
                                }
                            });
                        },
                        preConfirm: () => {
                            let joinDateStr = document.getElementById('swal-join-date').value;
                            // Convert DD/MM/YYYY to YYYY-MM-DD for backend
                            let joinDateParts = joinDateStr.split('/');
                            let backendDate = joinDateParts.length === 3 ? `${joinDateParts[2]}-${joinDateParts[1]}-${joinDateParts[0]}` : null;
                            return {
                                status: status,
                                join_date: backendDate,
                                annual_leave_balance: document.getElementById('swal-annual-leave').value
                            }
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            sendStatusRequest(result.value);
                        } else {
                            selectElement.value = oldValue;
                        }
                    });
                } else {
                    sendStatusRequest({ status: status });
                }
            });
        });

        document.querySelectorAll('.department-select').forEach(select => {
            select.addEventListener('change', function () {
                const employeeId = this.dataset.id;
                const departmentId = this.value;
                const url = `{{ route('backend.employees.change-department', ':id') }}`.replace(':id', employeeId);

                fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ department_id: departmentId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastMixin.fire({
                            icon: 'success',
                            title: data.message
                        });
                        // Automatically reload the page after a brief delay because changing department 
                        // might invalidate the current options in the Manager 1/2 dropdowns.
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        toastMixin.fire({
                            icon: 'error',
                            title: data.message || 'Có lỗi xảy ra!'
                        });
                    }
                })
                .catch(error => {
                    toastMixin.fire({
                        icon: 'error',
                        title: 'Lỗi máy chủ!'
                    });
                });
            });
        });

        document.querySelectorAll('.evaluation-type-select').forEach(select => {
            select.addEventListener('change', function () {
                const employeeId = this.dataset.id;
                const evaluationType = this.value;
                const url = `{{ route('backend.employees.change-evaluation-type', ':id') }}`.replace(':id', employeeId);

                fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ evaluation_type: evaluationType })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastMixin.fire({
                            icon: 'success',
                            title: data.message
                        });
                    } else {
                        toastMixin.fire({
                            icon: 'error',
                            title: data.message || 'Cập nhật thất bại!'
                        });
                    }
                })
                .catch(error => {
                    toastMixin.fire({
                        icon: 'error',
                        title: 'Lỗi máy chủ!'
                    });
                });
            });
        });

        document.querySelectorAll('.position-select').forEach(select => {
            select.addEventListener('change', function () {
                const employeeId = this.dataset.id;
                const position = this.value;
                const url = `{{ route('backend.employees.change-position', ':id') }}`.replace(':id', employeeId);
                const selectElement = this;

                // Update text color
                selectElement.classList.remove('text-secondary', 'text-info', 'text-primary', 'text-danger');
                if (position === 'employee') selectElement.classList.add('text-secondary');
                else if (position === 'team_leader') selectElement.classList.add('text-info');
                else if (position === 'manager') selectElement.classList.add('text-primary');
                else if (position === 'director') selectElement.classList.add('text-danger');

                fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ position: position })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastMixin.fire({
                            icon: 'success',
                            title: data.message
                        });
                    } else {
                        toastMixin.fire({
                            icon: 'error',
                            title: data.message || 'Có lỗi xảy ra!'
                        });
                    }
                })
                .catch(error => {
                    toastMixin.fire({
                        icon: 'error',
                        title: 'Lỗi máy chủ!'
                    });
                });
            });
        });

        document.querySelectorAll('.manager-select').forEach(select => {
            select.addEventListener('change', function () {
                const employeeId = this.dataset.id;
                const managerId = this.value;
                const url = `{{ route('backend.employees.change-manager', ':id') }}`.replace(':id', employeeId);
                const selectElement = this;

                fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ manager_id: managerId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastMixin.fire({
                            icon: 'success',
                            title: data.message
                        });
                    } else {
                        // Revert if self-selected
                        if (!managerId) selectElement.value = "";
                        toastMixin.fire({
                            icon: 'error',
                            title: data.message || 'Có lỗi xảy ra!'
                        });
                    }
                })
                .catch(error => {
                    toastMixin.fire({
                        icon: 'error',
                        title: 'Lỗi máy chủ!'
                    });
                });
            });
        });

        document.querySelectorAll('.hr-select').forEach(select => {
            select.addEventListener('change', function () {
                const employeeId = this.dataset.id;
                const hrId = this.value;
                const url = `{{ route('backend.employees.change-hr', ':id') }}`.replace(':id', employeeId);
                const selectElement = this;

                fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ manager_l2_id: hrId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastMixin.fire({
                            icon: 'success',
                            title: data.message
                        });
                    } else {
                        // Revert if self-selected
                        if (!hrId) selectElement.value = "";
                        toastMixin.fire({
                            icon: 'error',
                            title: data.message || 'Có lỗi xảy ra!'
                        });
                    }
                })
                .catch(error => {
                    toastMixin.fire({
                        icon: 'error',
                        title: 'Lỗi máy chủ!'
                    });
                });
            });
        });

        document.querySelectorAll('.annual-leave-input').forEach(input => {
            input.addEventListener('change', function () {
                const employeeId = this.dataset.id;
                const value = this.value;
                const url = `{{ route('backend.employees.change-annual-leave', ':id') }}`.replace(':id', employeeId);

                fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ annual_leave_balance: value })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastMixin.fire({
                            icon: 'success',
                            title: data.message
                        });
                    } else {
                        toastMixin.fire({
                            icon: 'error',
                            title: data.message || 'Có lỗi xảy ra!'
                        });
                    }
                })
                .catch(error => {
                    toastMixin.fire({
                        icon: 'error',
                        title: 'Lỗi máy chủ!'
                    });
                });
            });
        });

        // Bulk edit logic
        const checkAll = document.getElementById('checkAll');
        const checkboxes = document.querySelectorAll('.employee-checkbox');

        if (checkAll) {
            checkAll.addEventListener('change', function() {
                checkboxes.forEach(cb => cb.checked = this.checked);
                toggleBulkBtn();
            });
        }

        checkboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                if (!this.checked && checkAll) checkAll.checked = false;
                toggleBulkBtn();
            });
        });

        document.querySelectorAll('.delete-employee-form').forEach(form => {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Bạn có chắc chắn?',
                    text: 'Bạn có chắc chắn muốn xóa nhân viên này? Dữ liệu không thể khôi phục!',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Đồng ý xóa',
                    cancelButtonText: 'Hủy'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });

        toggleBulkBtn();
        } // end bindTableEvents

        bindTableEvents();

        if (btnBulk) {
            btnBulk.addEventListener('click', function() {
                const checkedIds = Array.from(document.querySelectorAll('.employee-checkbox:checked')).map(cb => cb.value);
                if (checkedIds.length === 0) return;

                Swal.fire({
                    title: 'Cập nhật hàng loạt',
                    html: document.getElementById('bulk-manager-template').innerHTML,
                    showCancelButton: true,
                    confirmButtonText: 'Cập nhật',
                    cancelButtonText: 'Hủy',
                    preConfirm: () => {
                        return {
                            department_id: document.getElementById('swal-bulk-department').value,
                            evaluation_type: document.getElementById('swal-bulk-evaluation-type').value,
                            manager_id: document.getElementById('swal-bulk-manager').value,
                            manager_l2_id: document.getElementById('swal-bulk-hr').value
                        };
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        let payload = { employee_ids: checkedIds };
                        if (result.value.department_id !== 'no_change') payload.department_id = result.value.department_id;
                        if (result.value.evaluation_type !== 'no_change') payload.evaluation_type = result.value.evaluation_type;
                        if (result.value.manager_id !== 'no_change') payload.manager_id = result.value.manager_id;
                        if (result.value.manager_l2_id !== 'no_change') payload.manager_l2_id = result.value.manager_l2_id;
                        
                        if (Object.keys(payload).length === 1) {
                            return; // nothing changed
                        }

                        fetch('{{ route("backend.employees.bulk-manager") }}', {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify(payload)
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire('Thành công', data.message, 'success').then(() => {
                                    window.location.reload();
                                });
                            } else {
                                Swal.fire('Lỗi', data.message || 'Có lỗi xảy ra', 'error');
                            }
                        })
                        .catch(error => {
                            Swal.fire('Lỗi', 'Lỗi kết nối máy chủ', 'error');
                        });
                    }
                });
            });
        }

        // AJAX filter logic
        const filterForm = document.getElementById('employees-filter-form');
        const tableContainer = document.getElementById('employees-table-container');

        if (filterForm && tableContainer) {
            const searchInput = document.getElementById('employee-q');
            const clearBtn = document.getElementById('employees-search-clear');
            const resetBtn = document.getElementById('employees-filter-reset');
            const departmentSelect = document.getElementById('employee-department');
            const selectInputs = filterForm.querySelectorAll('select');

            let debounceTimer = null;
            let activeController = null;

            function toggleClearButton() {
                if (!clearBtn || !searchInput) return;
                clearBtn.classList.toggle('d-none', searchInput.value.trim() === '');
            }

            function buildUrlFromForm() {
                const params = new URLSearchParams();
                const formData = new FormData(filterForm);
                for (const [key, value] of formData.entries()) {
                    if (String(value).trim() !== '') {
                        params.append(key, value);
                    }
                }
                const query = params.toString();
                return query ? (filterForm.action + '?' + query) : filterForm.action;
            }

            function fetchResults(url) {
                if (activeController) {
                    activeController.abort();
                }
                activeController = new AbortController();

                tableContainer.style.opacity = '0.55';
                tableContainer.style.pointerEvents = 'none';

                fetch(url, {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    signal: activeController.signal
                })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    return response.json();
                })
                .then(function (data) {
                    if (typeof data.table_html === 'string') {
                        tableContainer.innerHTML = data.table_html;
                        bindTableEvents();
                    }
                    window.history.replaceState({}, '', url);
                })
                .catch(function (err) {
                    if (err.name !== 'AbortError') {
                        window.location.href = url;
                    }
                })
                .finally(function () {
                    tableContainer.style.opacity = '';
                    tableContainer.style.pointerEvents = '';
                });
            }

            filterForm.addEventListener('submit', function (e) {
                e.preventDefault();
                clearTimeout(debounceTimer);
                fetchResults(buildUrlFromForm());
            });

            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    toggleClearButton();
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(function () {
                        fetchResults(buildUrlFromForm());
                    }, 350);
                });
            }

            if (clearBtn && searchInput) {
                clearBtn.addEventListener('click', function () {
                    searchInput.value = '';
                    toggleClearButton();
                    clearTimeout(debounceTimer);
                    fetchResults(buildUrlFromForm());
                    searchInput.focus();
                });
            }

            if (window.jQuery && $.fn.select2 && departmentSelect) {
                $(departmentSelect).select2({
                    width: '100%'
                }).on('change', function () {
                    clearTimeout(debounceTimer);
                    fetchResults(buildUrlFromForm());
                });
            }

            selectInputs.forEach(function (select) {
                if (select === departmentSelect && window.jQuery && $.fn.select2) {
                    return;
                }
                select.addEventListener('change', function () {
                    clearTimeout(debounceTimer);
                    fetchResults(buildUrlFromForm());
                });
            });

            if (resetBtn) {
                resetBtn.addEventListener('click', function () {
                    clearTimeout(debounceTimer);
                    if (searchInput) searchInput.value = '';
                    selectInputs.forEach(function (select) {
                        select.value = '';
                    });
                    if (window.jQuery && $.fn.select2 && departmentSelect) {
                        $(departmentSelect).val('').trigger('change.select2');
                    }
                    toggleClearButton();
                    fetchResults(buildUrlFromForm());
                });
            }

            tableContainer.addEventListener('click', function (e) {
                const pageLink = e.target.closest('.pagination a');
                if (!pageLink || !pageLink.href) return;
                e.preventDefault();
                fetchResults(pageLink.href);
            });
        }
    });
</script>
@if(session('import_leave_result'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        @php $res = session('import_leave_result'); @endphp
        @if(isset($res['success']) && !$res['success'])
            Swal.fire({
                icon: 'error',
                title: 'Lỗi tải file',
                text: '{{ $res['message'] }}',
                confirmButtonText: 'Đóng'
            });
        @else
            Swal.fire({
                icon: {{ $res['error_count'] > 0 ? ($res['success_count'] > 0 ? "'warning'" : "'error'") : "'success'" }},
                title: 'Kết quả đồng bộ phép năm',
                html: `
                    <div class="text-start fs-14">
                        <div class="mb-2 text-success"><i class="ri-checkbox-circle-fill me-1"></i> <strong>Đồng bộ thành công:</strong> {{ $res['success_count'] }} nhân viên</div>
                        @if($res['error_count'] > 0)
                            <div class="mb-2 text-danger"><i class="ri-close-circle-fill me-1"></i> <strong>Bị lỗi:</strong> {{ $res['error_count'] }} dòng (đã hiển thị chi tiết trên bảng)</div>
                        @endif
                        <div class="text-muted"><i class="ri-file-list-3-fill me-1"></i> <strong>Tổng số dòng đọc được:</strong> {{ $res['total'] }} dòng</div>
                    </div>
                `,
                confirmButtonText: 'Đã hiểu'
            });
        @endif
    });
</script>
@endif
@endpush