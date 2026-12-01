@php
    $tabParams = array_merge(request()->except(['page']), [
        'month' => $selectedMonth,
        'year' => $selectedYear,
    ]);
@endphp
<ul class="nav nav-tabs nav-tabs-custom border-bottom-0 mt-2" role="tablist">
    <li class="nav-item">
        <a class="nav-link fw-semibold {{ $currentStatus === 'waiting' ? 'active' : '' }}" 
           href="{{ route('backend.evaluation-approvals.index', array_merge($tabParams, ['status' => 'waiting'])) }}"
           data-status="waiting"
           title="Các phiếu đang chờ bạn duyệt">
            <i class="ri-time-line me-1 align-bottom text-warning"></i> Chờ duyệt 
            <span class="badge {{ $currentStatus === 'waiting' ? 'bg-warning text-dark' : 'bg-warning-subtle text-warning' }} rounded-pill align-middle ms-1">
                {{ $counts['waiting'] ?? 0 }}
            </span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link fw-semibold {{ $currentStatus === 'pending' ? 'active' : '' }}" 
           href="{{ route('backend.evaluation-approvals.index', array_merge($tabParams, ['status' => 'pending'])) }}"
           data-status="pending"
           title="Các phiếu chưa hoàn thành phê duyệt">
            <i class="ri-hourglass-2-line me-1 align-bottom text-info"></i> Chưa duyệt 
            <span class="badge {{ $currentStatus === 'pending' ? 'bg-info text-white' : 'bg-info-subtle text-info' }} rounded-pill align-middle ms-1">
                {{ $counts['pending'] ?? 0 }}
            </span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link fw-semibold {{ $currentStatus === 'approved' ? 'active' : '' }}" 
           href="{{ route('backend.evaluation-approvals.index', array_merge($tabParams, ['status' => 'approved'])) }}"
           data-status="approved"
           title="Các phiếu đã được phê duyệt">
            <i class="ri-checkbox-circle-line me-1 align-bottom text-success"></i> Đã duyệt 
            <span class="badge {{ $currentStatus === 'approved' ? 'bg-success text-white' : 'bg-success-subtle text-success' }} rounded-pill align-middle ms-1">
                {{ $counts['approved'] ?? 0 }}
            </span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link fw-semibold {{ $currentStatus === 'all' ? 'active' : '' }}" 
           href="{{ route('backend.evaluation-approvals.index', array_merge($tabParams, ['status' => 'all'])) }}"
           data-status="all"
           title="Tất cả phiếu đánh giá">
            <i class="ri-apps-line me-1 align-bottom text-primary"></i> Tất cả 
            <span class="badge {{ $currentStatus === 'all' ? 'bg-primary text-white' : 'bg-light text-muted border' }} rounded-pill align-middle ms-1">
                {{ $counts['all'] ?? 0 }}
            </span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link fw-semibold {{ $currentStatus === 'not_evaluated' ? 'active' : '' }}" 
           href="{{ route('backend.evaluation-approvals.index', array_merge($tabParams, ['status' => 'not_evaluated'])) }}"
           data-status="not_evaluated"
           title="Danh sách nhân viên chưa gửi phiếu đánh giá trong tháng {{ $targetMonth ?? date('n') }}/{{ $targetYear ?? date('Y') }}">
            <i class="ri-user-unfollow-line me-1 align-bottom text-danger"></i> Chưa làm đánh giá 
            <span class="badge {{ $currentStatus === 'not_evaluated' ? 'bg-danger text-white' : 'bg-danger-subtle text-danger' }} rounded-pill align-middle ms-1">
                {{ $counts['not_evaluated'] ?? 0 }}
            </span>
        </a>
    </li>
</ul>
