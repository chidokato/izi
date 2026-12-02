@extends('backend.layouts.app')
@section('title', 'Chấm công')
@section('page_title', 'Chấm công — giờ vào / ra')
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<!-- Import Modal -->
<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="importModalLabel">Nhập file chấm công Excel</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="{{ route('backend.attendance.preview') }}" method="post" enctype="multipart/form-data">
          @csrf
          <div class="modal-body">
              <p class="text-muted small">Chỉ nhập mã nhân viên, tên, phòng ban, ngày, thứ, giờ vào và giờ ra. Các cột khác được bỏ qua. Hỗ trợ tối đa 25 MB và 35.000 dòng dữ liệu.</p>
              <div class="mb-3">
                  <label class="form-label" for="file">File Excel (.xlsx, .xls) <span class="text-danger">*</span></label>
                  <input id="file" class="form-control" type="file" name="file" accept=".xlsx,.xls" required>
              </div>
              <div class="mb-3">
                  <label class="form-label" for="date-format">Định dạng ngày trong file</label>
                  <select class="form-select" id="date-format" name="date_format">
                      <option value="m/d/Y" @selected(old('date_format') !== 'd/m/Y')>Tháng/ngày/năm — 9/3/2026 là 03/09/2026</option>
                      <option value="d/m/Y" @selected(old('date_format') === 'd/m/Y')>Ngày/tháng/năm — 3/9/2026 là 03/09/2026</option>
                  </select>
              </div>
          </div>
          <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
              <button type="submit" class="btn btn-primary">Đọc file và xem trước</button>
          </div>
      </form>
    </div>
  </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <form id="attendance-filter-form" method="get" action="{{ route('backend.attendance.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <div class="position-relative" style="min-width: 200px;">
                <input id="attendance-q" name="q" class="form-control pe-4" placeholder="Tìm mã hoặc tên NV..." value="{{ request('q') }}" autocomplete="off">
                <button type="button" id="attendance-search-clear" class="btn btn-link position-absolute end-0 top-50 translate-middle-y text-muted p-0 me-2 text-decoration-none {{ trim((string) request('q', '')) === '' ? 'd-none' : '' }}" aria-label="Xóa tìm kiếm">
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
            <input type="hidden" name="from" id="attendance-from" value="{{ request('from') }}">
            <input type="hidden" name="to" id="attendance-to" value="{{ request('to') }}">

            <button type="button" id="attendance-filter-reset" class="btn btn-soft-secondary text-nowrap" title="Làm mới">
                <i class="ri-refresh-line"></i>
            </button>
        </form>

        <div class="d-flex flex-wrap gap-2 ms-auto">
            <form action="{{ route('backend.attendance.fix-db') }}" method="post" class="m-0" onsubmit="return confirm('Hệ thống sẽ tự động xóa cột department_name cũ trong database để tránh lỗi. Bạn có chắc chắn?')">
                @csrf
                <button type="submit" class="btn btn-outline-danger text-nowrap" title="Sửa lỗi Database">Sửa DB</button>
            </form>
            <form action="{{ route('backend.attendance.sync-departments') }}" method="post" class="m-0" onsubmit="return confirm('Hệ thống sẽ cập nhật phòng ban cho tất cả dữ liệu chấm công cũ dựa trên hồ sơ nhân viên hiện tại. Bạn có chắc chắn?')">
                @csrf
                <button type="submit" class="btn btn-outline-secondary text-nowrap" title="Đồng bộ phòng ban cũ">Đồng bộ PB</button>
            </form>
            <button type="button" class="btn btn-primary text-nowrap" title="Nhập file Excel" data-bs-toggle="modal" data-bs-target="#importModal">
                Nhập Excel
            </button>
        </div>
    </div>
    <div class="card-body">
        <div id="attendance-table-container">
            @include('backend.attendance._table')
        </div>
    </div>
</div>
<div class="card"><div class="card-body"><h5>10 lần nhập gần nhất của bạn</h5><div class="table-responsive"><table class="table"><thead><tr><th>File</th><th>Thời điểm</th><th>Trạng thái</th><th>Đã lưu</th><th>Trùng</th><th>Lỗi / bỏ qua</th></tr></thead><tbody>@forelse($imports as $import)<tr><td>{{ $import->filename }}</td><td>{{ $import->created_at }}</td><td>@if($import->status==='pending' && $import->expires_at > now())<a href="{{ route('backend.attendance.show',$import->id) }}">Xem trước</a>@else{{ ['pending'=>'Hết hạn','completed'=>'Đã nhập','failed'=>'Hết hạn / lỗi','processing'=>'Đang xử lý'][$import->status] }}@endif</td><td>{{ $import->success_rows }}</td><td>{{ $import->duplicate_rows }}</td><td>{{ $import->error_rows }} lỗi. {{ $import->error_message }}</td></tr>@empty<tr><td colspan="6">Chưa có lịch sử nhập.</td></tr>@endforelse</tbody></table></div></div></div>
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
</style>
@endpush

@push('scripts')
<script type="text/javascript" src="https://cdn.jsdelivr.net/jquery/latest/jquery.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(function() {
    var filterForm = document.getElementById('attendance-filter-form');
    var tableContainer = document.getElementById('attendance-table-container');
    var searchInput = document.getElementById('attendance-q');
    var clearBtn = document.getElementById('attendance-search-clear');
    var resetBtn = document.getElementById('attendance-filter-reset');
    var departmentSelect = document.getElementById('attendance-department');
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
        startDate: start || moment().startOf('month'),
        endDate: end || moment().endOf('month'),
        autoUpdateInput: false,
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
                $('#attendance-date-range').val('');
                $('#attendance-from').val('');
                $('#attendance-to').val('');
                toggleClearButton();
                fetchResults(filterForm.action);
            });
        }

        if (tableContainer) {
            tableContainer.addEventListener('click', function(e) {
                var pageLink = e.target.closest('.pagination a');
                if (!pageLink || !pageLink.href) return;
                e.preventDefault();
                fetchResults(pageLink.href);
            });
        }
    }

    $(document).on('click', '.swap-punch', function(e) {
        e.preventDefault();
        var btn = $(this);
        var id = btn.data('id');
        
        Swal.fire({
            title: 'Cảnh báo',
            text: 'Việc thay đổi này có thể ảnh hưởng trực tiếp đến số lượng công và giờ tính lương của nhân viên. Bạn có chắc chắn muốn hoán đổi giờ vào/ra?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Đồng ý, đổi ngay!',
            cancelButtonText: 'Hủy bỏ'
        }).then((result) => {
            if (result.isConfirmed) {
                var originalIcon = btn.html();
                btn.prop('disabled', true).html('<i class="ri-loader-4-line ri-spin"></i>');
                
                $.ajax({
                    url: '{{ route("backend.calendar.swap") }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(res) {
                        if (res.success) {
                            $('.checkin-val-' + id).text(res.checkin);
                            $('.checkout-val-' + id).text(res.checkout);
                            btn.prop('disabled', false).html(originalIcon);
                            Swal.fire({
                                title: 'Thành công!', 
                                icon: 'success',
                                toast: true,
                                position: 'bottom-start',
                                showConfirmButton: false,
                                timer: 3000
                            });
                        }
                    },
                    error: function() {
                        Swal.fire('Lỗi!', 'Có lỗi xảy ra, vui lòng thử lại.', 'error');
                        btn.prop('disabled', false).html(originalIcon);
                    }
                });
            }
        });
    });
});
</script>
@endpush
