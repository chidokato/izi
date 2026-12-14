@extends('backend.layouts.app')
@php
    $activeTab = ($tab ?? request('tab')) === 'penalty' ? 'penalty' : 'cong';
@endphp
@section('title', $activeTab === 'penalty' ? 'Bảng lỗi phạt' : 'Xuất công')
@section('page_title', $activeTab === 'penalty' ? 'Bảng lỗi phạt' : 'Bảng xuất công')
@section('page_title_tabs')
    <div class="d-flex align-items-center gap-3 flex-wrap" id="timesheet-tab-switcher">
        <a href="{{ route('backend.timesheet-export.index', array_merge(request()->except('tab'), ['tab' => 'cong'])) }}"
           data-tab="cong"
           class="timesheet-tab-link text-uppercase fw-bold fs-15 text-decoration-none pb-1 {{ $activeTab === 'cong' ? 'text-primary border-bottom border-2 border-primary' : 'text-muted' }}">
            Bảng xuất công
        </a>
        <a href="{{ route('backend.timesheet-export.index', array_merge(request()->except('tab'), ['tab' => 'penalty'])) }}"
           data-tab="penalty"
           class="timesheet-tab-link text-uppercase fw-bold fs-15 text-decoration-none pb-1 {{ $activeTab === 'penalty' ? 'text-primary border-bottom border-2 border-primary' : 'text-muted' }}">
            Bảng lỗi phạt
        </a>
    </div>
@endsection
@section('content')

<div class="card">
    <div class="card-header">
        <form id="timesheet-filter-form" method="get" action="{{ route('backend.timesheet-export.index') }}" class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="position-relative" style="min-width: 200px;">
                    <input id="attendance-q" name="q" class="form-control pe-4" placeholder="Tìm mã hoặc tên NV..." value="{{ request('q') }}" autocomplete="off">
                    <button type="button" id="timesheet-search-clear" class="btn btn-link position-absolute end-0 top-50 translate-middle-y text-muted p-0 me-2 text-decoration-none {{ trim((string) request('q', '')) === '' ? 'd-none' : '' }}" aria-label="Xóa tìm kiếm">
                        <i class="ri-close-line"></i>
                    </button>
                </div>

                <div style="min-width: 195px;">
                    <select id="attendance-department" class="form-select select2" name="department">
                        <option value="">Tất cả phòng ban</option>
                        @foreach($departments as $id => $department)
                            <option value="{{ $id }}" @selected(request('department') == $id)>{{ $department }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="min-width: 215px;">
                    <input id="attendance-date-range" class="form-control" type="text" value="" placeholder="Chọn khoảng thời gian" autocomplete="off">
                </div>
                <input type="hidden" name="from" id="attendance-from" value="{{ $from }}">
                <input type="hidden" name="to" id="attendance-to" value="{{ $to }}">
                <input type="hidden" name="tab" id="attendance-tab" value="{{ $activeTab }}">

                <button type="button" id="timesheet-filter-reset" class="btn btn-soft-secondary text-nowrap" title="Làm mới">
                    <i class="ri-refresh-line"></i>
                </button>
            </div>

            <button type="submit" id="btn-export-excel" formaction="{{ route('backend.timesheet-export.export') }}" class="btn btn-success text-nowrap ms-auto">
                <i class="ri-file-excel-2-line align-bottom me-1"></i>Xuất Excel
            </button>
        </form>
    </div>
    <div class="card-body" id="timesheet-table-container">
        @if($activeTab === 'penalty')
            @include('backend.timesheet_export._penalty_table')
        @else
            @include('backend.timesheet_export._table')
        @endif
    </div>
</div>

@endsection

@push('styles')
<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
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
    /* Make table headers look more like the Excel screenshot */
    .table-bordered th, .table-bordered td {
        border: 1px solid #dee2e6;
        vertical-align: middle;
    }
    .table thead th {
        border-bottom-width: 1px;
    }
</style>
@endpush

@push('scripts')
<script type="text/javascript" src="https://cdn.jsdelivr.net/jquery/latest/jquery.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(function() {
    var filterForm = document.getElementById('timesheet-filter-form');
    var tableContainer = document.getElementById('timesheet-table-container');
    var searchInput = document.getElementById('attendance-q');
    var clearBtn = document.getElementById('timesheet-search-clear');
    var resetBtn = document.getElementById('timesheet-filter-reset');
    var departmentSelect = document.getElementById('attendance-department');
    var tabInput = document.getElementById('attendance-tab');
    var tabLinks = document.querySelectorAll('.timesheet-tab-link');
    var defaultFrom = @json(now()->subMonthNoOverflow()->day(16)->format('Y-m-d'));
    var defaultTo = @json(now()->day(15)->format('Y-m-d'));
    var debounceTimer = null;
    var activeController = null;

    function toggleClearButton() {
        if (!clearBtn || !searchInput) return;
        clearBtn.classList.toggle('d-none', searchInput.value.trim() === '');
    }

    function buildUrlFromForm() {
        var params = new URLSearchParams();
        var formData = new FormData(filterForm);
        for (var pair of formData.entries()) {
            if (String(pair[1]).trim() !== '') {
                params.append(pair[0], pair[1]);
            }
        }
        var query = params.toString();
        return query ? (filterForm.action + '?' + query) : filterForm.action;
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
            if (typeof data.table_html === 'string') {
                tableContainer.innerHTML = data.table_html;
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

    var startVal = $('#attendance-from').val();
    var endVal = $('#attendance-to').val();

    var start = startVal ? moment(startVal) : null;
    var end = endVal ? moment(endVal) : null;

    $('#attendance-date-range').daterangepicker({
        startDate: start || moment().subtract(1, 'month').date(16),
        endDate: end || moment().date(15),
        locale: {
            format: 'DD/MM/YYYY',
            applyLabel: "Áp dụng",
            cancelLabel: "Xóa",
            fromLabel: "Từ",
            toLabel: "Đến",
            customRangeLabel: "Tùy chỉnh",
            daysOfWeek: ["CN", "T2", "T3", "T4", "T5", "T6", "T7"],
            monthNames: ["Tháng 1", "Tháng 2", "Tháng 3", "Tháng 4", "Tháng 5", "Tháng 6", "Tháng 7", "Tháng 8", "Tháng 9", "Tháng 10", "Tháng 11", "Tháng 12"],
            firstDay: 1
        }
    });

    if (start && end) {
        $('#attendance-date-range').val(start.format('DD/MM/YYYY') + ' - ' + end.format('DD/MM/YYYY'));
    }

    $('#attendance-date-range').on('apply.daterangepicker', function(ev, picker) {
        $(this).val(picker.startDate.format('DD/MM/YYYY') + ' - ' + picker.endDate.format('DD/MM/YYYY'));
        $('#attendance-from').val(picker.startDate.format('YYYY-MM-DD'));
        $('#attendance-to').val(picker.endDate.format('YYYY-MM-DD'));
        if (filterForm) fetchResults(buildUrlFromForm());
    });

    $('#attendance-date-range').on('cancel.daterangepicker', function(ev, picker) {
        $(this).val('');
        $('#attendance-from').val('');
        $('#attendance-to').val('');
        if (filterForm) fetchResults(buildUrlFromForm());
    });

    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            if (e.submitter && e.submitter.id === 'btn-export-excel') {
                return;
            }
            e.preventDefault();
            clearTimeout(debounceTimer);
            fetchResults(buildUrlFromForm());
        });

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                toggleClearButton();
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function() {
                    fetchResults(buildUrlFromForm());
                }, 350);
            });
        }

        if (clearBtn && searchInput) {
            clearBtn.addEventListener('click', function() {
                searchInput.value = '';
                toggleClearButton();
                clearTimeout(debounceTimer);
                fetchResults(buildUrlFromForm());
                searchInput.focus();
            });
        }

        if ($.fn.select2 && departmentSelect) {
            $(departmentSelect).select2({
                width: '100%'
            }).on('change', function() {
                clearTimeout(debounceTimer);
                fetchResults(buildUrlFromForm());
            });
        } else if (departmentSelect) {
            departmentSelect.addEventListener('change', function() {
                clearTimeout(debounceTimer);
                fetchResults(buildUrlFromForm());
            });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function() {
                clearTimeout(debounceTimer);
                if (searchInput) searchInput.value = '';
                if (departmentSelect) departmentSelect.value = '';
                if ($.fn.select2 && departmentSelect) {
                    $(departmentSelect).val('').trigger('change.select2');
                }
                $('#attendance-from').val(defaultFrom);
                $('#attendance-to').val(defaultTo);
                var dStart = moment(defaultFrom);
                var dEnd = moment(defaultTo);
                var drp = $('#attendance-date-range').data('daterangepicker');
                if (drp) {
                    drp.setStartDate(dStart);
                    drp.setEndDate(dEnd);
                }
                $('#attendance-date-range').val(dStart.format('DD/MM/YYYY') + ' - ' + dEnd.format('DD/MM/YYYY'));
                toggleClearButton();
                fetchResults(buildUrlFromForm());
            });
        }
    }

    function setActiveTab(tab) {
        if (tabInput) {
            tabInput.value = tab;
        }
        tabLinks.forEach(function(link) {
            var isActive = link.dataset.tab === tab;
            link.classList.toggle('text-primary', isActive);
            link.classList.toggle('border-bottom', isActive);
            link.classList.toggle('border-2', isActive);
            link.classList.toggle('border-primary', isActive);
            link.classList.toggle('text-muted', !isActive);
        });
        document.title = (tab === 'penalty' ? 'Bảng lỗi phạt' : 'Xuất công') + ' - ' + (document.title.split(' - ').slice(1).join(' - ') || 'HCC');
    }

    tabLinks.forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            var targetTab = link.dataset.tab === 'penalty' ? 'penalty' : 'cong';
            if (tabInput && tabInput.value === targetTab) {
                return;
            }
            setActiveTab(targetTab);
            fetchResults(buildUrlFromForm());
        });
    });
});
</script>
@endpush
