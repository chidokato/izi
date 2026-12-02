@extends('backend.layouts.app')

@section('title', 'User')
@section('page_title', 'User')
@section('breadcrumb', 'User')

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

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <form id="users-filter-form" action="{{ route('backend.users.index') }}" method="GET" class="d-flex flex-wrap align-items-center gap-2">
                <div class="position-relative" style="min-width: 210px;">
                    <input type="text" id="users-search-input" name="search" class="form-control pe-4" placeholder="Tìm kiếm user..." value="{{ $search ?? '' }}" autocomplete="off">
                    <button type="button" id="users-search-clear" class="btn btn-link position-absolute end-0 top-50 translate-middle-y text-muted p-0 me-2 text-decoration-none {{ ($search ?? '') === '' ? 'd-none' : '' }}" aria-label="Xóa tìm kiếm">
                        <i class="ri-close-line"></i>
                    </button>
                </div>

                <div style="min-width: 210px;">
                    <select id="users-department-select" name="department_id" class="form-select select2">
                        <option value="">Tất cả phòng ban</option>
                        @foreach($departments as $id => $departmentName)
                            <option value="{{ $id }}" @selected((string) ($departmentId ?? '') === (string) $id)>{{ $departmentName }}</option>
                        @endforeach
                    </select>
                </div>

                <select name="permission" class="form-select" style="width: auto; min-width: 145px;">
                    <option value="">Tất cả quyền</option>
                    <option value="1" @selected((string) ($permission ?? '') === '1')>Super Admin</option>
                    <option value="2" @selected((string) ($permission ?? '') === '2')>Admin</option>
                    <option value="3" @selected((string) ($permission ?? '') === '3')>User</option>
                </select>

                <select name="status" class="form-select" style="width: auto; min-width: 155px;">
                    <option value="">Tất cả trạng thái</option>
                    <option value="1" @selected((string) ($status ?? '') === '1')>Hoạt động</option>
                    <option value="0" @selected((string) ($status ?? '') === '0')>Ngưng hoạt động</option>
                </select>

                <button type="button" id="users-filter-reset" class="btn btn-soft-secondary text-nowrap">
                    <i class="ri-refresh-line align-bottom me-1"></i>
                </button>
            </form>

            <a href="{{ route('backend.users.create') }}" class="btn btn-primary text-nowrap ms-auto">Them user</a>
        </div>
        <div class="card-body" id="users-table-container">
            @include('backend.users._table')
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('users-filter-form');
    const tableContainer = document.getElementById('users-table-container');
    if (!form || !tableContainer) return;

    const searchInput = document.getElementById('users-search-input');
    const clearBtn = document.getElementById('users-search-clear');
    const resetBtn = document.getElementById('users-filter-reset');
    const departmentSelect = document.getElementById('users-department-select');
    const selectInputs = form.querySelectorAll('select');

    let debounceTimer = null;
    let activeController = null;

    function toggleClearButton() {
        if (!clearBtn || !searchInput) return;
        clearBtn.classList.toggle('d-none', searchInput.value.trim() === '');
    }

    function buildUrlFromForm() {
        const params = new URLSearchParams();
        const formData = new FormData(form);
        for (const [key, value] of formData.entries()) {
            if (String(value).trim() !== '') {
                params.append(key, value);
            }
        }
        const query = params.toString();
        return query ? (form.action + '?' + query) : form.action;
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
            fetchResults(form.action);
        });
    }

    tableContainer.addEventListener('click', function (e) {
        const pageLink = e.target.closest('.pagination a');
        if (!pageLink || !pageLink.href) return;
        e.preventDefault();
        fetchResults(pageLink.href);
    });
});
</script>
@endpush
