<div class="table-responsive" style="max-height: 70vh;">
    <table class="table table-bordered table-nowrap align-middle table-sm" style="font-size: 13px;">
        <thead class="table-light" style="position: sticky; top: 0; z-index: 10;">
            <tr>
                <th rowspan="2" class="text-center align-middle" style="position: sticky; left: 0; background-color: #f3f6f9; z-index: 20;">Mã NV<br>DXMB</th>
                <th rowspan="2" class="text-center align-middle" style="position: sticky; left: 80px; background-color: #f3f6f9; z-index: 20;">HỌ TÊN</th>
                <th rowspan="2" class="text-center align-middle">PHÒNG BAN</th>
                <th rowspan="2" class="text-center align-middle">TÌNH<br>TRẠNG</th>
                <th rowspan="2" class="text-center align-middle">Ngày vào làm</th>
                <th rowspan="2" class="text-center align-middle">Ngày hết thử<br>việc</th>
                <th colspan="{{ count($dates) }}" class="text-center">THỨ/NGÀY (PHÚT ĐI MUỘN / VỀ SỚM)</th>
                <th rowspan="2" class="text-center align-middle text-wrap" style="min-width: 75px" title="Số lần đi trễ về sớm">S.lần<br>v.phạm</th>
                <th rowspan="2" class="text-center align-middle text-wrap" style="min-width: 85px" title="Tổng số phút đi trễ về sớm">Tổng phút<br>v.phạm</th>
            </tr>
            <tr>
                @foreach($dates as $dateStr)
                    @php
                        $d = \Carbon\Carbon::parse($dateStr);
                        $dayOfWeek = $d->dayOfWeek;
                        $dayLabels = ["CN", "T2", "T3", "T4", "T5", "T6", "T7"];
                        $isSunday = $dayOfWeek == 0;
                    @endphp
                    <th class="text-center p-1 {{ $isSunday ? 'bg-primary text-white' : '' }}">
                        <div class="mb-1 border-bottom border-light pb-1">{{ $d->format('d/m') }}</div>
                        <div class="{{ $isSunday ? 'text-white' : 'text-primary' }} fw-bold">{{ $dayLabels[$dayOfWeek] }}</div>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($reportData as $emp)
                <tr>
                    <td class="text-center fw-medium" style="position: sticky; left: 0; background-color: #fff; z-index: 1;">{{ $emp['employee_code'] }}</td>
                    <td style="position: sticky; left: 80px; background-color: #fff; z-index: 1; min-width: 150px;">{{ $emp['name'] }}</td>
                    <td>{{ $emp['department_name'] }}</td>
                    <td class="text-center">
                        @php
                            $statusMap = [
                                'active' => 'CT',
                                'probation' => 'HTV',
                                'collaborator' => 'CTV',
                                'ctv' => 'CTV',
                                'freelancer' => 'CTV'
                            ];
                        @endphp
                        {{ $statusMap[$emp['status']] ?? strtoupper($emp['status']) }}
                    </td>
                    <td class="text-center">{{ $emp['join_date'] }}</td>
                    <td class="text-center">{{ $emp['probation_end'] }}</td>

                    @foreach($dates as $dateStr)
                        @php
                            $dayData = $emp['days'][$dateStr];
                            $minutes = (int) ($dayData['penalty_minutes'] ?? 0);
                            $isNonWorking = !empty($dayData['is_non_working']);
                        @endphp
                        <td class="text-center {{ $dayData['is_sunday'] ? 'bg-primary bg-opacity-10' : '' }} {{ $minutes > 0 ? 'bg-danger bg-opacity-10 text-danger fw-semibold' : '' }}">
                            @if(!$isNonWorking)
                                {{ $minutes }}
                            @endif
                        </td>
                    @endforeach

                    <td class="text-center {{ $emp['late_early_count'] > 0 ? 'text-danger fw-semibold' : '' }}">{{ $emp['late_early_count'] }}</td>
                    <td class="text-center {{ $emp['late_early_minutes'] > 0 ? 'text-danger fw-bold' : '' }}">{{ $emp['late_early_minutes'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 8 + count($dates) }}" class="text-center text-muted py-4">Chưa có dữ liệu.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
