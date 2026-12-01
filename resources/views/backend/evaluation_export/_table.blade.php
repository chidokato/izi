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
                <th class="text-center align-middle" style="position: sticky; left: 0; background-color: #f3f6f9; z-index: 20; min-width: 48px;">STT</th>
                <th class="text-center align-middle" style="position: sticky; left: 48px; background-color: #f3f6f9; z-index: 20; min-width: 120px;">MNV</th>
                <th class="text-center align-middle" style="position: sticky; left: 168px; background-color: #f3f6f9; z-index: 20; min-width: 170px;">Phòng Ban</th>
                @foreach($parentCriteria as $criterion)
                    <th class="text-center align-middle" style="min-width: 130px;">{{ $criterion->name }}</th>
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
                    <td class="text-center fw-semibold">{{ $row['manager_grade_name'] }}</td>
                    <td class="text-center fw-semibold">{{ $row['hr_grade_name'] }}</td>
                    <td class="text-wrap" style="max-width: 240px;">{{ $row['manager_note'] }}</td>
                    <td class="text-wrap" style="max-width: 240px;">{{ $row['hr_note'] }}</td>
                    <td class="text-center">{{ $row['month'] }}</td>
                    <td class="text-center">{{ $row['year'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 10 + $parentCriteria->count() }}" class="text-center text-muted py-4">Chưa có dữ liệu đánh giá.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
