@extends('backend.layouts.app')
@section('title', 'Xuất đánh giá')
@section('page_title', 'Bảng xuất đánh giá năng lực')
@section('content')

@push('styles')
<style>
    .note-popover {
        max-width: 340px;
    }
    .note-popover .popover-body {
        white-space: pre-wrap;
        max-height: 220px;
        overflow-y: auto;
        font-size: 12.5px;
    }
</style>
@endpush

<div class="card">
    <div class="card-body">
        <form id="evaluation-export-filter-form" method="get" action="{{ route('backend.evaluation-export.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="eval-q" class="form-label">Nhân viên</label>
                <input id="eval-q" name="q" class="form-control" placeholder="Mã hoặc tên nhân viên" value="{{ $q }}" autocomplete="off">
            </div>
            <div class="col-md-3">
                <label for="eval-department" class="form-label">Phòng ban</label>
                <select id="eval-department" class="form-select" name="department_id">
                    <option value="">Tất cả phòng ban</option>
                    @foreach($departments as $id => $department)
                        <option value="{{ $id }}" @selected((string)$departmentId === (string)$id)>{{ $department }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <label for="eval-month" class="form-label">Tháng</label>
                <select id="eval-month" class="form-select" name="month">
                    <option value="all" @selected((string)$selectedMonth === 'all')>Tất cả</option>
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected((string)$selectedMonth === (string)$m)>T{{ $m }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-1">
                <label for="eval-year" class="form-label">Năm</label>
                <select id="eval-year" class="form-select" name="year">
                    <option value="all" @selected((string)$selectedYear === 'all')>Tất cả</option>
                    @for($y = (int)date('Y') - 2; $y <= (int)date('Y') + 1; $y++)
                        <option value="{{ $y }}" @selected((string)$selectedYear === (string)$y)>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2">
                <label for="eval-status" class="form-label">Trạng thái</label>
                <select id="eval-status" class="form-select" name="status">
                    <option value="all" @selected($selectedStatus === 'all')>Tất cả (đã gửi)</option>
                    <option value="hr_approved" @selected($selectedStatus === 'hr_approved')>HR đã duyệt</option>
                    <option value="manager_reviewed" @selected($selectedStatus === 'manager_reviewed')>Quản lý đã duyệt</option>
                    <option value="submitted" @selected($selectedStatus === 'submitted')>Đã gửi duyệt</option>
                    <option value="draft" @selected($selectedStatus === 'draft')>Bản nháp</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" id="btn-export-excel" formaction="{{ route('backend.evaluation-export.export') }}" class="btn btn-success w-100 text-nowrap">
                    <i class="ri-file-excel-2-line align-bottom me-1"></i> Xuất Excel
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-2" id="evaluation-export-table-container">
        @include('backend.evaluation_export._table')
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('evaluation-export-filter-form');
    const tableContainer = document.getElementById('evaluation-export-table-container');

    if (!form || !tableContainer) return;

    const searchInput = document.getElementById('eval-q');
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
            closeActivePopover();
            if (typeof data.table_html === 'string') {
                tableContainer.innerHTML = data.table_html;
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
        if (e.submitter && e.submitter.id === 'btn-export-excel') {
            return;
        }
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

    let activePopover = null;

    function closeActivePopover() {
        if (activePopover) {
            activePopover.dispose();
            activePopover = null;
        }
    }

    tableContainer.addEventListener('click', function (e) {
        const noteCell = e.target.closest('.btn-view-note');
        if (!noteCell) return;

        e.stopPropagation();

        const existing = bootstrap.Popover.getInstance(noteCell);
        if (existing) {
            closeActivePopover();
            return;
        }

        closeActivePopover();

        activePopover = new bootstrap.Popover(noteCell, {
            title: noteCell.dataset.noteTitle || 'Nội dung nhận xét',
            content: noteCell.dataset.noteContent || '',
            placement: 'top',
            trigger: 'manual',
            container: 'body',
            customClass: 'note-popover'
        });
        activePopover.show();
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.note-popover') && !e.target.closest('.btn-view-note')) {
            closeActivePopover();
        }
    });
});
</script>
@endpush
