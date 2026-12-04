@extends('backend.layouts.app')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0">Quản lý phiếu yêu cầu</h4>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header border-0 pb-0">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center flex-wrap gap-3">
                        <h5 class="card-title mb-0 fs-15">Danh sách phiếu</h5>
                        <div id="attendance-requests-tabs-container">
                            @include('backend.attendance_requests._tabs')
                        </div>
                    </div>
                    <div class="flex-shrink-0 d-flex gap-2 mb-2">
                        @if(isset($canBulkApprove) && $canBulkApprove)
                        <button type="button" class="btn btn-success d-none" id="btn-bulk-approve"><i class="ri-check-double-line align-bottom me-1"></i> Duyệt hàng loạt</button>
                        @endif
                        <a href="{{ route('backend.attendance-requests.create') }}" class="btn btn-primary"><i class="ri-add-line align-bottom me-1"></i> Tạo phiếu mới</a>
                    </div>
                </div>
            </div>
            <div class="card-body border border-dashed border-end-0 border-start-0">
                <form id="attendance-requests-filter-form" method="GET" action="{{ route('backend.attendance-requests.index') }}">
                    <input type="hidden" id="attendance-requests-status-input" name="status" value="{{ $currentStatus }}">
                    <div class="row g-2 align-items-center">
                        @if($canSearchEmployee)
                        <div class="col-xxl-3 col-md-3 col-sm-6">
                            <input type="text" id="attendance-requests-search-input" class="form-control" name="search_employee" placeholder="Nhập mã hoặc tên NV" value="{{ request('search_employee') }}" autocomplete="off">
                        </div>
                        @endif
                        @if($canFilterDepartment)
                        <div class="col-xxl-2 col-md-3 col-sm-6">
                            <select class="form-select" name="department_id">
                                <option value="">Tất cả phòng ban</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div class="col-xxl-2 col-md-2 col-sm-6">
                            <select class="form-select" name="type">
                                <option value="">Tất cả loại phiếu</option>
                                <option value="paid_leave" {{ request('type') == 'paid_leave' ? 'selected' : '' }}>Nghỉ phép có lương</option>
                                <option value="unpaid_leave" {{ request('type') == 'unpaid_leave' ? 'selected' : '' }}>Nghỉ không lương</option>
                                <option value="business_trip" {{ request('type') == 'business_trip' ? 'selected' : '' }}>Công tác</option>
                                <option value="attendance_adjustment" {{ request('type') == 'attendance_adjustment' ? 'selected' : '' }}>Bổ sung công</option>
                            </select>
                        </div>
                        <div class="col-xxl-3 col-md-3 col-sm-6">
                            <div class="input-group">
                                <input type="text" id="attendance-requests-date-input" class="form-control date-range-picker" name="date" placeholder="Chọn ngày..." value="{{ request('date') }}">
                                <span class="input-group-text"><i class="ri-calendar-event-line"></i></span>
                            </div>
                        </div>
                        <div class="col-auto">
                            <button type="button" id="attendance-requests-filter-reset" class="btn btn-soft-secondary" title="Làm mới">
                                <i class="ri-refresh-line"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="card-body" id="attendance-requests-table-container">
                @include('backend.attendance_requests._table')
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
    .flatpickr-calendar {
        box-shadow: 0 5px 20px rgba(0,0,0,0.1) !important;
        border: 0 !important;
        border-radius: 8px !important;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/vn.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('attendance-requests-filter-form');
    const tabsContainer = document.getElementById('attendance-requests-tabs-container');
    const tableContainer = document.getElementById('attendance-requests-table-container');
    const statusInput = document.getElementById('attendance-requests-status-input');
    const searchInput = document.getElementById('attendance-requests-search-input');
    const resetBtn = document.getElementById('attendance-requests-filter-reset');
    const btnBulkApprove = document.getElementById('btn-bulk-approve');

    let debounceTimer = null;
    let activeController = null;

    const datePicker = flatpickr(".date-range-picker", {
        mode: "range",
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "d/m/Y",
        locale: "vn",
        allowInput: true,
        onChange: function(selectedDates, dateStr) {
            if (selectedDates.length === 2 || dateStr === '') {
                clearTimeout(debounceTimer);
                fetchResults(buildUrlFromForm());
            }
        }
    });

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

    function toggleBulkButton() {
        if (!btnBulkApprove) return;
        const checkedCount = document.querySelectorAll('.request-checkbox:checked').length;
        if (checkedCount > 0) {
            btnBulkApprove.classList.remove('d-none');
        } else {
            btnBulkApprove.classList.add('d-none');
        }
    }

    function bindTableEvents() {
        document.querySelectorAll('.btn-quick-approve-select').forEach(function(select) {
            select.dataset.original = select.value;

            select.addEventListener('change', function() {
                let id = this.getAttribute('data-id');
                let status = this.value;

                this.disabled = true;

                fetch('{{ url("admin/attendance-requests") }}/' + id, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        status: status,
                        step: this.getAttribute('data-step')
                    })
                })
                .then(response => response.json())
                .then(data => {
                    this.disabled = false;
                    if (data.success) {
                        this.classList.remove('border-success', 'text-success', 'border-danger', 'text-danger', 'border-warning', 'text-warning');
                        if (status == 'approved') {
                            this.classList.add('border-success', 'text-success');
                        } else if (status == 'rejected') {
                            this.classList.add('border-danger', 'text-danger');
                        } else if (status == 'pending') {
                            this.classList.add('border-warning', 'text-warning');
                        }

                        Swal.fire({
                            toast: true,
                            position: 'bottom-start',
                            icon: 'success',
                            title: data.message,
                            showConfirmButton: false,
                            timer: 1500
                        });
                        this.dataset.original = this.value;
                    } else {
                        Swal.fire('Lỗi', 'Có lỗi xảy ra, vui lòng thử lại.', 'error');
                        this.value = this.dataset.original;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Lỗi', 'Lỗi kết nối.', 'error');
                    this.disabled = false;
                    this.value = this.dataset.original;
                });
            });
        });

        document.querySelectorAll('.form-delete-request').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Xóa phiếu?',
                    text: 'Bạn có chắc chắn muốn xóa phiếu này? Nếu phiếu đã duyệt, số phép năm (nếu có) sẽ được hoàn lại.',
                    icon: 'error',
                    showCancelButton: true,
                    confirmButtonColor: '#f06548',
                    cancelButtonColor: '#878a99',
                    confirmButtonText: 'Xóa',
                    cancelButtonText: 'Hủy'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });

        const checkAll = document.getElementById('checkAll');
        const requestCheckboxes = document.querySelectorAll('.request-checkbox');

        if (checkAll) {
            checkAll.addEventListener('change', function() {
                requestCheckboxes.forEach(cb => cb.checked = this.checked);
                toggleBulkButton();
            });
        }

        requestCheckboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                if (!this.checked && checkAll) checkAll.checked = false;
                toggleBulkButton();
            });
        });

        toggleBulkButton();
    }

    function fetchResults(url) {
        if (!tableContainer) return;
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
        .then(function(response) {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            return response.json();
        })
        .then(function(data) {
            if (tabsContainer && typeof data.tabs_html === 'string') {
                tabsContainer.innerHTML = data.tabs_html;
            }
            if (typeof data.table_html === 'string') {
                tableContainer.innerHTML = data.table_html;
                bindTableEvents();
            }
            if (data.current_status && statusInput) {
                statusInput.value = data.current_status;
            }
            window.history.replaceState({}, '', url);
        })
        .catch(function(err) {
            if (err.name !== 'AbortError') {
                window.location.href = url;
            }
        })
        .finally(function() {
            tableContainer.style.opacity = '';
            tableContainer.style.pointerEvents = '';
        });
    }

    bindTableEvents();

    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            clearTimeout(debounceTimer);
            fetchResults(buildUrlFromForm());
        });

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function() {
                    fetchResults(buildUrlFromForm());
                }, 350);
            });
        }

        filterForm.querySelectorAll('select').forEach(function(select) {
            select.addEventListener('change', function() {
                clearTimeout(debounceTimer);
                fetchResults(buildUrlFromForm());
            });
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', function() {
                clearTimeout(debounceTimer);
                if (searchInput) searchInput.value = '';
                filterForm.querySelectorAll('select').forEach(function(select) {
                    select.value = '';
                });
                if (Array.isArray(datePicker) && datePicker[0]) {
                    datePicker[0].clear(false);
                } else if (datePicker && typeof datePicker.clear === 'function') {
                    datePicker.clear(false);
                }
                fetchResults(buildUrlFromForm());
            });
        }
    }

    if (tabsContainer) {
        tabsContainer.addEventListener('click', function(e) {
            const tabLink = e.target.closest('a.nav-link');
            if (!tabLink || !tabLink.href) return;
            e.preventDefault();
            if (statusInput && tabLink.dataset.status) {
                statusInput.value = tabLink.dataset.status;
            }
            fetchResults(tabLink.href);
        });
    }

    if (tableContainer) {
        tableContainer.addEventListener('click', function(e) {
            const pageLink = e.target.closest('.pagination a');
            if (!pageLink || !pageLink.href) return;
            e.preventDefault();
            fetchResults(pageLink.href);
        });
    }

    if (btnBulkApprove) {
        btnBulkApprove.addEventListener('click', function() {
            const selectedIds = Array.from(document.querySelectorAll('.request-checkbox:checked')).map(cb => cb.value);
            
            Swal.fire({
                title: 'Duyệt phiếu hàng loạt',
                text: `Bạn muốn duyệt ${selectedIds.length} phiếu đã chọn?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0ab39c',
                cancelButtonColor: '#878a99',
                confirmButtonText: 'Đồng ý duyệt',
                cancelButtonText: 'Hủy bỏ'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Đang xử lý...',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });

                    fetch('{{ route("backend.attendance-requests.bulk-approve") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({
                            ids: selectedIds,
                            status: 'approved'
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Thành công',
                                text: data.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire('Lỗi', data.message || 'Có lỗi xảy ra', 'error');
                        }
                    })
                    .catch(error => {
                        console.error(error);
                        Swal.fire('Lỗi', 'Không thể kết nối đến máy chủ', 'error');
                    });
                }
            });
        });
    }
});
</script>
@endpush
