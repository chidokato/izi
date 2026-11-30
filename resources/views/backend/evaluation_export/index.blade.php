@extends('backend.layouts.app')
@section('title', 'Xuất đánh giá')
@section('page_title', 'Bảng xuất đánh giá năng lực')
@section('content')

@php
    $formatScore = function ($val) {
        if ($val === null || $val === '') {
            return '';
        }
        $formatted = number_format((float) $val, 2, '.', '');
        return rtrim(rtrim($formatted, '0'), '.');
    };
@endphp

<div class="card">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="eval-q" class="form-label">Nhân viên</label>
                <input id="eval-q" name="q" class="form-control" placeholder="Mã hoặc tên nhân viên" value="{{ $q }}">
            </div>
            <div class="col-md-2">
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
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-secondary w-100">Lọc dữ liệu</button>
                <button type="submit" formaction="{{ route('backend.evaluation-export.export') }}" class="btn btn-success w-100 text-nowrap">
                    <i class="ri-file-excel-2-line align-bottom me-1"></i> Xuất Excel
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive" style="max-height: 70vh;">
            <table class="table table-bordered table-nowrap align-middle table-sm mb-0" style="font-size: 13px;">
                <thead class="table-light" style="position: sticky; top: 0; z-index: 10;">
                    <tr>
                        <th class="text-center align-middle" style="position: sticky; left: 0; background-color: #f3f6f9; z-index: 20; min-width: 48px;">STT</th>
                        <th class="text-center align-middle" style="position: sticky; left: 48px; background-color: #f3f6f9; z-index: 20; min-width: 120px;">MNV</th>
                        <th class="text-center align-middle" style="position: sticky; left: 168px; background-color: #f3f6f9; z-index: 20; min-width: 170px;">Phòng Ban</th>
                        @foreach($parentCriteria as $criterion)
                            <th class="text-center align-middle" style="min-width: 130px;">{{ $criterion->name }}</th>
                        @endforeach
                        <th class="text-center align-middle" style="min-width: 90px;">Tổng điểm</th>
                        <th class="text-center align-middle" style="min-width: 80px;">Xếp loại</th>
                        <th class="text-center align-middle" style="min-width: 160px;">Quản lý cmt</th>
                        <th class="text-center align-middle" style="min-width: 160px;">Hrm cmt</th>
                        <th class="text-center align-middle" style="min-width: 65px;">Tháng</th>
                        <th class="text-center align-middle" style="min-width: 70px;">Năm</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $index => $row)
                        <tr>
                            <td class="text-center" style="position: sticky; left: 0; background-color: #fff; z-index: 1;">{{ $index + 1 }}</td>
                            <td class="text-center fw-medium" style="position: sticky; left: 48px; background-color: #fff; z-index: 1;" title="{{ $row['employee_name'] }}">{{ $row['employee_code'] }}</td>
                            <td style="position: sticky; left: 168px; background-color: #fff; z-index: 1;">{{ $row['department_name'] }}</td>
                            @foreach($parentCriteria as $criterion)
                                @php
                                    $score = $row['criteria_scores'][$criterion->id] ?? null;
                                @endphp
                                <td class="text-end">{{ $score !== null ? $formatScore($score) : '' }}</td>
                            @endforeach
                            <td class="text-end fw-semibold">{{ $formatScore($row['total_score']) }}</td>
                            <td class="text-center fw-semibold">{{ $row['grade_name'] }}</td>
                            <td class="text-wrap" style="max-width: 240px;">{{ $row['manager_note'] }}</td>
                            <td class="text-wrap" style="max-width: 240px;">{{ $row['hr_note'] }}</td>
                            <td class="text-center">{{ $row['month'] }}</td>
                            <td class="text-center">{{ $row['year'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 9 + $parentCriteria->count() }}" class="text-center text-muted py-4">Chưa có dữ liệu đánh giá.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
