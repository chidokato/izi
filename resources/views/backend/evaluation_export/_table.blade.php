@php
    $formatScore = function ($val) {
        if ($val === null || $val === '') {
            return '';
        }
        $formatted = number_format((float) $val, 2, '.', '');
        return rtrim(rtrim($formatted, '0'), '.');
    };
@endphp

<style>
    .table-export-compact th,
    .table-export-compact td {
        padding: 0.28rem 0.38rem !important;
        font-size: 11.5px;
    }
</style>

<div class="table-responsive" style="max-height: 74vh;">
    <table class="table table-bordered table-nowrap align-middle table-sm table-export-compact mb-0">
        <thead class="table-light" style="position: sticky; top: 0; z-index: 10;">
            <tr>
                <th class="text-center align-middle" style="position: sticky; left: 0; background-color: #f3f6f9; z-index: 20; width: 36px; min-width: 36px; box-shadow: inset -1px 0 0 #dee2e6;">STT</th>
                <th class="text-center align-middle" style="position: sticky; left: 36px; background-color: #f3f6f9; z-index: 20; width: 88px; min-width: 88px; box-shadow: inset -1px 0 0 #dee2e6;">MNV</th>
                <th class="text-center align-middle" style="position: sticky; left: 124px; background-color: #f3f6f9; z-index: 20; width: 140px; min-width: 140px; box-shadow: inset -1px 0 0 #dee2e6;">Tên NV</th>
                <th class="text-center align-middle" style="position: sticky; left: 264px; background-color: #f3f6f9; z-index: 20; width: 115px; min-width: 115px; box-shadow: inset -1px 0 0 #dee2e6;">Phòng Ban</th>
                @foreach($parentCriteria as $criterion)
                    <th class="text-center align-middle" style="width: 72px; min-width: 72px; max-width: 72px;" title="{{ $criterion->name }}">
                        <div class="text-truncate mx-auto" style="max-width: 64px;">{{ $criterion->name }}</div>
                    </th>
                @endforeach
                <th class="text-center align-middle" style="min-width: 66px;">Tổng điểm</th>
                <th class="text-center align-middle" style="min-width: 72px;">Xếp loại QL</th>
                <th class="text-center align-middle" style="min-width: 72px;">Xếp loại HR</th>
                <th class="text-center align-middle" style="min-width: 120px;">Quản lý cmt</th>
                <th class="text-center align-middle" style="min-width: 120px;">Hrm cmt</th>
                <th class="text-center align-middle" style="min-width: 48px;">Tháng</th>
                <th class="text-center align-middle" style="min-width: 52px;">Năm</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $index => $row)
                <tr>
                    <td class="text-center" style="position: sticky; left: 0; background-color: #fff; z-index: 1; width: 36px; min-width: 36px; box-shadow: inset -1px 0 0 #dee2e6;">{{ $index + 1 }}</td>
                    <td class="text-center fw-medium" style="position: sticky; left: 36px; background-color: #fff; z-index: 1; width: 88px; min-width: 88px; box-shadow: inset -1px 0 0 #dee2e6;">{{ $row['employee_code'] }}</td>
                    <td class="fw-medium" style="position: sticky; left: 124px; background-color: #fff; z-index: 1; width: 140px; min-width: 140px; max-width: 140px; box-shadow: inset -1px 0 0 #dee2e6;" title="{{ $row['employee_name'] }}">
                        <div class="text-truncate" style="max-width: 132px;">{{ $row['employee_name'] }}</div>
                    </td>
                    <td style="position: sticky; left: 264px; background-color: #fff; z-index: 1; width: 115px; min-width: 115px; max-width: 115px; box-shadow: inset -1px 0 0 #dee2e6;" title="{{ $row['department_name'] }}">
                        <div class="text-truncate" style="max-width: 107px;">{{ $row['department_name'] }}</div>
                    </td>
                    @foreach($parentCriteria as $criterion)
                        @php
                            $score = $row['criteria_scores'][$criterion->id] ?? null;
                        @endphp
                        <td class="text-center">{{ $score !== null ? $formatScore($score) : '' }}</td>
                    @endforeach
                    <td class="text-center fw-semibold">{{ $formatScore($row['total_score']) }}</td>
                    <td class="text-center fw-semibold">{{ $row['manager_grade_name'] }}</td>
                    <td class="text-center fw-semibold">{{ $row['hr_grade_name'] }}</td>
                    <td class="text-truncate {{ filled($row['manager_note']) ? 'btn-view-note text-primary' : '' }}"
                        style="max-width: 140px; {{ filled($row['manager_note']) ? 'cursor: pointer;' : '' }}"
                        @if(filled($row['manager_note']))
                            data-note-title="Nhận xét của Quản lý - {{ $row['employee_name'] ?: $row['employee_code'] }}"
                            data-note-content="{{ $row['manager_note'] }}"
                            title="Nhấp để xem đầy đủ"
                        @endif>{{ $row['manager_note'] }}</td>
                    <td class="text-truncate {{ filled($row['hr_note']) ? 'btn-view-note text-primary' : '' }}"
                        style="max-width: 140px; {{ filled($row['hr_note']) ? 'cursor: pointer;' : '' }}"
                        @if(filled($row['hr_note']))
                            data-note-title="Nhận xét của HR - {{ $row['employee_name'] ?: $row['employee_code'] }}"
                            data-note-content="{{ $row['hr_note'] }}"
                            title="Nhấp để xem đầy đủ"
                        @endif>{{ $row['hr_note'] }}</td>
                    <td class="text-center">{{ $row['month'] }}</td>
                    <td class="text-center">{{ $row['year'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 11 + $parentCriteria->count() }}" class="text-center text-muted py-4">Chưa có dữ liệu đánh giá.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
