@extends('backend.layouts.app')

@section('title', 'Duyệt đánh giá nhân viên')
@section('page_title', 'Danh sách phiếu đánh giá cần xét duyệt')
@section('breadcrumb', 'Duyệt đánh giá')

@push('styles')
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
                        <select class="form-select form-select-sm" name="department_id">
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

            <div id="evaluation-table-container">
                @include('backend.evaluation_approvals._table')
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('evaluation-filter-form');
    const tabsContainer = document.getElementById('evaluation-tabs-container');
    const tableContainer = document.getElementById('evaluation-table-container');

    if (!form || !tabsContainer || !tableContainer) return;

    const searchInput = form.querySelector('input[name="search"]');
    const statusInput = form.querySelector('input[name="status"]');
    const selectInputs = form.querySelectorAll('select');

    let debounceTimer = null;
    let activeController = null;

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

    tabsContainer.addEventListener('click', function (e) {
        const link = e.target.closest('a.nav-link');
        if (!link) return;
        e.preventDefault();
        if (statusInput && link.dataset.status) {
            statusInput.value = link.dataset.status;
        }
        fetchResults(link.href);
    });

    tableContainer.addEventListener('click', function (e) {
        const pageLink = e.target.closest('.pagination a');
        if (!pageLink) return;
        e.preventDefault();
        fetchResults(pageLink.href);
    });
});
</script>
@endpush
