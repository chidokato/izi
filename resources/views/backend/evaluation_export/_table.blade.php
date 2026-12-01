@php
    $formatScore = function ($val) {
        if ($val === null || $val === '') {
            return '';
        }
        $formatted = number_format((float) $val, 2, '.', '');
        return rtrim(rtrim($formatted, '0'), '.');
    };
@endphp

<div class="table-responsive" style="max-height: 70vh;">
    <table class="table table-bordered table-nowrap align-middle table-sm mb-0" style="font-size: 13px;">
        <thead class="table-light" style="position: sticky; top: 0; z-index: 10;">
            <tr>
                <th class="text-center align-middle" style="position: sticky; left: 0; background-color: #f3f6f9; z-index: 20; width: 48px; min-width: 48px; box-shadow: inset -1px 0 0 #dee2e6;">STT</th>
                <th class="text-center align-middle" style="position: sticky; left: 48px; background-color: #f3f6f9; z-index: 20; width: 105px; min-width: 105px; box-shadow: inset -1px 0 0 #dee2e6;">MNV</th>
                <th class="text-center align-middle" style="position: sticky; left: 153px; background-color: #f3f6f9; z-index: 20; width: 165px; min-width: 165px; box-shadow: inset -1px 0 0 #dee2e6;">Tên NV</th>
                <th class="text-center align-middle" style="position: sticky; left: 318px; background-color: #f3f6f9; z-index: 20; min-width: 150px; box-shadow: inset -1px 0 0 #dee2e6;">Phòng Ban</th>
                @foreach($parentCriteria as $criterion)
                    <th class="text-center align-middle" style="width: 95px; min-width: 95px; max-width: 95px;" title="{{ $criterion->name }}">
                        <div class="text-truncate mx-auto" style="max-width: 85px;">{{ $criterion->name }}</div>
                    </th>
                @endforeach
                <th class="text-center align-middle" style="min-width: 90px;">Tổng điểm</th>
                <th class="text-center align-middle" style="min-width: 95px;">Xếp loại QL</th>
                <th class="text-center align-middle" style="min-width: 95px;">Xếp loại HR</th>
                <th class="text-center align-middle" style="min-width: 160px;">Quản lý cmt</th>
                <th class="text-center align-middle" style="min-width: 160px;">Hrm cmt</th>
                <th class="text-center align-middle" style="min-width: 65px;">Tháng</th>
                <th class="text-center align-middle" style="min-width: 70px;">Năm</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $index => $row)
                <tr>
                    <td class="text-center" style="position: sticky; left: 0; background-color: #fff; z-index: 1; width: 48px; min-width: 48px; box-shadow: inset -1px 0 0 #dee2e6;">{{ $index + 1 }}</td>
                    <td class="text-center fw-medium" style="position: sticky; left: 48px; background-color: #fff; z-index: 1; width: 105px; min-width: 105px; box-shadow: inset -1px 0 0 #dee2e6;">{{ $row['employee_code'] }}</td>
                    <td class="fw-medium" style="position: sticky; left: 153px; background-color: #fff; z-index: 1; width: 165px; min-width: 165px; box-shadow: inset -1px 0 0 #dee2e6;">{{ $row['employee_name'] }}</td>
                    <td style="position: sticky; left: 318px; background-color: #fff; z-index: 1; box-shadow: inset -1px 0 0 #dee2e6;">{{ $row['department_name'] }}</td>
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
                        style="max-width: 220px; {{ filled($row['manager_note']) ? 'cursor: pointer;' : '' }}"
                        @if(filled($row['manager_note']))
                            data-note-title="Nhận xét của Quản lý - {{ $row['employee_name'] ?: $row['employee_code'] }}"
                            data-note-content="{{ $row['manager_note'] }}"
                            title="Nhấp để xem đầy đủ"
                        @endif>{{ $row['manager_note'] }}</td>
                    <td class="text-truncate {{ filled($row['hr_note']) ? 'btn-view-note text-primary' : '' }}"
                        style="max-width: 220px; {{ filled($row['hr_note']) ? 'cursor: pointer;' : '' }}"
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
