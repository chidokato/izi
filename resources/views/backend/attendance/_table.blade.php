<div class="table-responsive"><table class="table table-striped table-nowrap"><thead><tr><th>Mã NV</th><th>Tên nhân viên</th><th>Phòng ban</th><th>Ngày</th><th>Thứ</th><th>Giờ vào</th><th>Giờ ra</th><th>Công (giờ)</th><th>Đi muộn (phút)</th><th>Về sớm (phút)</th><th>Kiểm tra</th></tr></thead><tbody>
@forelse($entries as $entry)
@php
    $dayOfWeek = \Carbon\Carbon::parse($entry->work_date)->dayOfWeek;
    $hours = (request('hours_mode') === 'total') ? ($entry->metrics['total_hours'] ?? null) : ($entry->metrics['regular_hours'] ?? null);
    if ($dayOfWeek == 0) {
        $hours = null;
    } else {
        if (isset($entry->request) && $entry->request->type == 'paid_leave') {
            $isHalfDay = ($entry->request->start_session == 'afternoon' && substr($entry->request->start_date,0,10) == $entry->work_date) || 
                         ($entry->request->end_session == 'morning' && substr($entry->request->end_date,0,10) == $entry->work_date);
            $maxH = $dayOfWeek == 6 ? 4 : 8;
            $hours = ($hours ?? 0) + ($isHalfDay ? 4 : $maxH);
            if ($hours > $maxH) $hours = $maxH;
        } elseif (isset($entry->request) && $entry->request->type == 'business_trip') {
            $hours = ($entry->metrics['total_hours'] ?? 0) + ($entry->business_hours ?? 0);
            $maxH = $dayOfWeek == 6 ? 4 : 8;
            if ($hours > $maxH) $hours = $maxH;
        }
    }
@endphp
@php($rowClass = isset($entry->request) ? ($entry->request->type == 'attendance_adjustment' ? 'table-danger' : (($entry->request->type == 'paid_leave' || $entry->request->type == 'unpaid_leave') ? 'table-info' : ($entry->request->type == 'business_trip' ? 'table-warning' : ''))) : '')
<tr class="{{ $rowClass }}">
    <td>{{ $entry->employee_code }}</td><td>{{ $entry->employee_name }}</td><td>{{ $entry->department_name }}</td>
    <td>{{ \Carbon\Carbon::parse($entry->work_date)->format('d/m/Y') }}</td><td>{{ \App\Services\AttendanceFileReader::weekday($entry->work_date) }}</td>
    <td class="checkin-val-{{ $entry->id }}">{{ $entry->checkin !== null ? substr($entry->checkin,0,5) : '—' }}</td>
    <td>
        <div class="d-flex align-items-center gap-1">
            <button type="button" class="btn btn-sm btn-light p-0 px-1 border-0 shadow-none swap-punch me-1" 
                    data-id="{{ $entry->id }}" title="Đổi giờ vào/ra">
                <i class="ri-arrow-left-right-line"></i>
            </button>
            <span class="checkout-val-{{ $entry->id }}">{{ $entry->checkout !== null ? substr($entry->checkout,0,5) : '—' }}</span>
        </div>
    </td>
    <td title="{{ $entry->calculation_note }}"><strong>{{ $hours === null ? '—' : ($hours == floor($hours) ? number_format($hours, 0) : rtrim(rtrim(number_format($hours, 2, ',', '.'), '0'), ',')) }}</strong></td>
    @php($late = max(0, ($entry->metrics['late_arrival'] ?? 0) - ($entry->grace_period ?? 0)))
    @php($early = max(0, ($entry->metrics['early_departure'] ?? 0) - ($entry->grace_period ?? 0)))
    <td class="{{ $late > 0 ? 'text-danger' : '' }}">{{ $late > 0 ? $late : '—' }}</td>
    <td class="{{ $early > 0 ? 'text-danger' : '' }}">{{ $early > 0 ? $early : '—' }}</td>
    <td>
        @if(isset($entry->request))
            <span class="text-primary fw-medium"><i class="ri-file-list-3-line align-middle"></i> {{ $entry->calculation_note }}</span>
            <span class="text-muted small ms-1">
                @if($entry->request->type == 'attendance_adjustment')
                    (Xác nhận: {{ $entry->request->start_session == 'morning' ? 'Vào' : ($entry->request->start_session == 'afternoon' ? 'Ra' : 'Vào/Ra') }})
                @elseif($entry->request->type == 'business_trip')
                    @if(\Carbon\Carbon::parse($entry->work_date)->dayOfWeek == 0)
                        (Nghỉ)
                    @else
                        ({{ isset($entry->business_hours) && $entry->business_hours < 8 ? round($entry->business_hours, 1) . ' giờ' : 'Cả ngày' }})
                    @endif
                @elseif($entry->request->start_session == 'afternoon' && substr($entry->request->start_date, 0, 10) == $entry->work_date)
                    (Nửa buổi chiều)
                @elseif($entry->request->end_session == 'morning' && substr($entry->request->end_date, 0, 10) == $entry->work_date)
                    (Nửa buổi sáng)
                @else
                    (Cả ngày)
                @endif
            </span>
        @else
            {{ !$entry->checkin && !$entry->checkout ? 'Chưa có giờ chấm' : (!$entry->checkin ? 'Thiếu giờ vào' : (!$entry->checkout ? 'Thiếu giờ ra' : ($entry->checkout < $entry->checkin ? 'Kiểm tra ca qua đêm' : 'Đủ giờ vào/ra'))) }}
        @endif
    </td>
</tr>
@empty<tr><td colspan="11" class="text-center text-muted">Chưa có dữ liệu chấm công phù hợp.</td></tr>@endforelse
</tbody></table></div>{{ $entries->links() }}
