@extends('backend.layouts.app')

@section('title', 'Duyệt đánh giá nhân viên')
@section('page_title', 'Danh sách phiếu đánh giá cần xét duyệt')
@section('breadcrumb', 'Duyệt đánh giá')

@push('styles')
<link href="{{ asset('admin-assets/libs/select2/select2.min.css') }}" rel="stylesheet" type="text/css" />
<style>
    .nav-tabs-custom .nav-link {
        font-size: 13px;
        padding: 10px 18px;
        color: #495057;
    }
    .nav-tabs-custom .nav-link:hover {
        color: #2563eb;
    }
    .nav-tabs-custom .nav-link.active {
        color: #2563eb !important;
        font-weight: 600;
        border-bottom: 2px solid #2563eb !important;
    }
    .select2-container {
        width: 100% !important;
    }
    .select2-container--default .select2-selection--single {
        height: 31px;
        border: 1px solid #ced4da;
        border-radius: 0.25rem;
        font-size: 0.8125rem;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 29px;
        padding-left: 0.5rem;
        color: #212529;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 29px;
    }
</style>
@endpush

@section('content')
    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
        <div class="card-header bg-white pt-3 pb-0 border-bottom-0">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                <div>
                    <h5 class="card-title mb-0 fs-15 fw-bold text-dark">
                        <i class="ri-user-follow-line text-primary me-2"></i>Phiếu đánh giá nhân viên cấp dưới & phòng ban
                    </h5>
                    <span class="text-muted fs-12">Xem xét, chấm điểm và phê duyệt kết quả đánh giá năng lực định kỳ</span>
                </div>
            </div>

            <!-- TABS PHÂN LOẠI: Chờ duyệt, Chưa duyệt, Đã duyệt, Tất cả -->
            <div id="evaluation-tabs-container">
                @include('backend.evaluation_approvals._tabs')
            </div>
        </div>

        <!-- BỘ LỌC TÌM KIẾM -->
        <div class="card-body border-top border-bottom bg-light py-2 px-3">
            <form id="evaluation-filter-form" method="GET" action="{{ route('backend.evaluation-approvals.index') }}">
                <input type="hidden" name="status" value="{{ $currentStatus }}">
                <div class="row g-2 align-items-center">
                    <div class="col-xxl-5 col-md-4 col-sm-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white border-end-0"><i class="ri-search-line text-muted"></i></span>
                            <input type="text" class="form-control border-start-0" name="search" placeholder="Nhập tên nhân viên cần tìm..." value="{{ request('search') }}" autocomplete="off">
                        </div>
                    </div>
                    <div class="col-xxl-3 col-md-4 col-sm-6">
                        <select class="form-select form-select-sm" name="department_id" id="filter-department-id">
                            @if($departments->count() > 1 || $departments->isEmpty())
                                <option value="">Tất cả phòng ban</option>
                            @endif
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ (request('department_id') == $dept->id || $departments->count() == 1) ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-xxl-2 col-md-2 col-sm-6">
                        <select class="form-select form-select-sm" name="month">
                            <option value="all" {{ ($selectedMonth === 'all' || $selectedMonth === '') ? 'selected' : '' }}>Tất cả tháng</option>
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ (string)$selectedMonth === (string)$m ? 'selected' : '' }}>Tháng {{ $m }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-xxl-2 col-md-2 col-sm-6">
                        <select class="form-select form-select-sm" name="year">
                            <option value="all" {{ ($selectedYear === 'all' || $selectedYear === '') ? 'selected' : '' }}>Tất cả năm</option>
                            @php $currYear = (int)date('Y'); @endphp
                            @for($y = $currYear + 1; $y >= $currYear - 3; $y--)
                                <option value="{{ $y }}" {{ (string)$selectedYear === (string)$y ? 'selected' : '' }}>Năm {{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                </div>
            </form>
        </div>

        <div class="card-body p-0">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show m-3 border-0 shadow-sm" role="alert">
                    <i class="ri-checkbox-circle-line me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show m-3 border-0 shadow-sm" role="alert">
                    <i class="ri-error-warning-line me-1"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div id="bulk-action-bar" class="d-none bg-primary-subtle border-bottom px-3 py-2 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span class="fs-13 text-dark">
                    Đã chọn <strong id="selected-count">0</strong> phiếu đánh giá
                </span>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" id="btn-bulk-approve" class="btn btn-success btn-sm">
                        <i class="ri-check-double-line me-1"></i> Duyệt hàng loạt
                    </button>
                    <button type="button" id="btn-clear-selection" class="btn btn-light btn-sm border">
                        Bỏ chọn
                    </button>
                </div>
            </div>

            <div id="evaluation-table-container">
                @include('backend.evaluation_approvals._table')
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="{{ asset('admin-assets/libs/jquery/jquery.js') }}"></script>
<script src="{{ asset('admin-assets/libs/select2/select2.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('evaluation-filter-form');
    const tabsContainer = document.getElementById('evaluation-tabs-container');
    const tableContainer = document.getElementById('evaluation-table-container');
    const bulkActionBar = document.getElementById('bulk-action-bar');
    const selectedCountEl = document.getElementById('selected-count');
    const btnBulkApprove = document.getElementById('btn-bulk-approve');
    const btnClearSelection = document.getElementById('btn-clear-selection');

    if (!form || !tabsContainer || !tableContainer) return;

    const searchInput = form.querySelector('input[name="search"]');
    const statusInput = form.querySelector('input[name="status"]');
    const departmentSelect = document.getElementById('filter-department-id');
    const selectInputs = form.querySelectorAll('select:not(#filter-department-id)');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const quickApproveUrlTemplate = "{{ route('backend.evaluation-approvals.quick-approve', ['id' => '__ID__']) }}";
    const bulkApproveUrl = "{{ route('backend.evaluation-approvals.bulk-approve') }}";

    let debounceTimer = null;
    let activeController = null;

    function getCheckedIds() {
        return Array.from(tableContainer.querySelectorAll('.eval-checkbox:checked')).map(function (cb) {
            return cb.value;
        });
    }

    function updateBulkBar() {
        const checkboxes = tableContainer.querySelectorAll('.eval-checkbox');
        const checkedIds = getCheckedIds();
        const selectAll = tableContainer.querySelector('#select-all-evaluations');

        if (selectedCountEl) {
            selectedCountEl.textContent = checkedIds.length;
        }
        if (bulkActionBar) {
            bulkActionBar.classList.toggle('d-none', checkedIds.length === 0);
        }
        if (selectAll) {
            selectAll.checked = checkboxes.length > 0 && checkedIds.length === checkboxes.length;
            selectAll.indeterminate = checkedIds.length > 0 && checkedIds.length < checkboxes.length;
        }
    }

    function buildUrlFromForm() {
        const params = new URLSearchParams(new FormData(form));
        return form.action + '?' + params.toString();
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
            if (typeof data.tabs_html === 'string') {
                tabsContainer.innerHTML = data.tabs_html;
            }
            if (typeof data.table_html === 'string') {
                tableContainer.innerHTML = data.table_html;
            }
            if (data.current_status && statusInput) {
                statusInput.value = data.current_status;
            }
            updateBulkBar();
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

    function postApproval(url, payload) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload || {})
        }).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Có lỗi xảy ra khi duyệt phiếu.');
                }
                return data;
            });
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        clearTimeout(debounceTimer);
        fetchResults(buildUrlFromForm());
    });

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                fetchResults(buildUrlFromForm());
            }, 350);
        });
    }

    selectInputs.forEach(function (select) {
        select.addEventListener('change', function () {
            fetchResults(buildUrlFromForm());
        });
    });

    if (departmentSelect && window.jQuery && jQuery.fn.select2) {
        jQuery(departmentSelect).select2({
            width: '100%',
            placeholder: 'Tất cả phòng ban'
        }).on('change', function () {
            fetchResults(buildUrlFromForm());
        });
    } else if (departmentSelect) {
        departmentSelect.addEventListener('change', function () {
            fetchResults(buildUrlFromForm());
        });
    }

    tabsContainer.addEventListener('click', function (e) {
        const link = e.target.closest('a.nav-link');
        if (!link) return;
        e.preventDefault();
        if (statusInput && link.dataset.status) {
            statusInput.value = link.dataset.status;
        }
        fetchResults(link.href);
    });

    tableContainer.addEventListener('change', function (e) {
        if (e.target.id === 'select-all-evaluations') {
            const checked = e.target.checked;
            tableContainer.querySelectorAll('.eval-checkbox').forEach(function (cb) {
                cb.checked = checked;
            });
            updateBulkBar();
        } else if (e.target.classList.contains('eval-checkbox')) {
            updateBulkBar();
        }
    });

    tableContainer.addEventListener('click', function (e) {
        const pageLink = e.target.closest('.pagination a');
        if (pageLink) {
            e.preventDefault();
            fetchResults(pageLink.href);
            return;
        }

        const quickBtn = e.target.closest('.btn-quick-approve');
        if (quickBtn) {
            const id = quickBtn.dataset.id;
            const name = quickBtn.dataset.name || 'nhân viên';

            Swal.fire({
                title: 'Xác nhận duyệt nhanh?',
                text: 'Duyệt phiếu đánh giá của ' + name + ' theo điểm hiện tại.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                confirmButtonText: 'Duyệt ngay',
                cancelButtonText: 'Hủy'
            }).then(function (result) {
                if (!result.isConfirmed) return;

                quickBtn.disabled = true;
                const url = quickApproveUrlTemplate.replace('__ID__', id);
                postApproval(url, {})
                    .then(function (data) {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: data.message || 'Đã duyệt nhanh thành công.',
                            showConfirmButton: false,
                            timer: 2200
                        });
                        fetchResults(window.location.href);
                    })
                    .catch(function (err) {
                        quickBtn.disabled = false;
                        Swal.fire('Lỗi', err.message, 'error');
                    });
            });
        }
    });

    if (btnClearSelection) {
        btnClearSelection.addEventListener('click', function () {
            tableContainer.querySelectorAll('.eval-checkbox').forEach(function (cb) {
                cb.checked = false;
            });
            updateBulkBar();
        });
    }

    if (btnBulkApprove) {
        btnBulkApprove.addEventListener('click', function () {
            const ids = getCheckedIds();
            if (ids.length === 0) return;

            Swal.fire({
                title: 'Duyệt hàng loạt?',
                text: 'Xác nhận duyệt nhanh ' + ids.length + ' phiếu đánh giá đã chọn theo điểm hiện tại.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                confirmButtonText: 'Duyệt ' + ids.length + ' phiếu',
                cancelButtonText: 'Hủy'
            }).then(function (result) {
                if (!result.isConfirmed) return;

                btnBulkApprove.disabled = true;
                postApproval(bulkApproveUrl, { ids: ids })
                    .then(function (data) {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: data.message || 'Đã duyệt hàng loạt thành công.',
                            showConfirmButton: false,
                            timer: 2500
                        });
                        fetchResults(window.location.href);
                    })
                    .catch(function (err) {
                        Swal.fire('Lỗi', err.message, 'error');
                    })
                    .finally(function () {
                        btnBulkApprove.disabled = false;
                    });
            });
        });
    }
});
</script>
@endpush
