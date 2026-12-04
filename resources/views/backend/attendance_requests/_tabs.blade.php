<ul class="nav nav-tabs nav-tabs-custom border-bottom-0" role="tablist">
    @if($canViewMineTab)
    <li class="nav-item">
        <a class="nav-link fw-semibold {{ $currentStatus === 'mine' ? 'active' : '' }}" data-status="mine" href="{{ route('backend.attendance-requests.index', array_merge(request()->except('page'), ['status' => 'mine'])) }}">
            Phiếu của tôi <span class="badge {{ $currentStatus === 'mine' ? 'bg-primary' : 'bg-light text-muted' }} rounded-pill align-middle ms-1">{{ $counts['mine'] ?? 0 }}</span>
        </a>
    </li>
    @endif
    @if(($counts['waiting'] ?? 0) > 0)
    <li class="nav-item">
        <a class="nav-link fw-semibold {{ $currentStatus === 'waiting' ? 'active' : '' }}" data-status="waiting" href="{{ route('backend.attendance-requests.index', array_merge(request()->except('page'), ['status' => 'waiting'])) }}" title="Các phiếu đang chờ bạn duyệt">
            Chờ duyệt <span class="badge {{ $currentStatus === 'waiting' ? 'bg-warning text-dark' : 'bg-warning-subtle text-warning' }} rounded-pill align-middle ms-1">{{ $counts['waiting'] ?? 0 }}</span>
        </a>
    </li>
    @endif
    <li class="nav-item">
        <a class="nav-link fw-semibold {{ $currentStatus === 'pending' ? 'active' : '' }}" data-status="pending" href="{{ route('backend.attendance-requests.index', array_merge(request()->except('page'), ['status' => 'pending'])) }}">
            Chưa duyệt <span class="badge {{ $currentStatus === 'pending' ? 'bg-warning text-dark' : 'bg-warning-subtle text-warning' }} rounded-pill align-middle ms-1">{{ $counts['pending'] ?? 0 }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link fw-semibold {{ $currentStatus === 'approved' ? 'active' : '' }}" data-status="approved" href="{{ route('backend.attendance-requests.index', array_merge(request()->except('page'), ['status' => 'approved'])) }}">
            Đã duyệt <span class="badge {{ $currentStatus === 'approved' ? 'bg-success' : 'bg-success-subtle text-success' }} rounded-pill align-middle ms-1">{{ $counts['approved'] ?? 0 }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link fw-semibold {{ $currentStatus === 'rejected' ? 'active' : '' }}" data-status="rejected" href="{{ route('backend.attendance-requests.index', array_merge(request()->except('page'), ['status' => 'rejected'])) }}">
            Từ chối <span class="badge {{ $currentStatus === 'rejected' ? 'bg-danger' : 'bg-danger-subtle text-danger' }} rounded-pill align-middle ms-1">{{ $counts['rejected'] ?? 0 }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link fw-semibold {{ $currentStatus === 'all' ? 'active' : '' }}" data-status="all" href="{{ route('backend.attendance-requests.index', array_merge(request()->except('page'), ['status' => 'all'])) }}">
            Tất cả <span class="badge {{ $currentStatus === 'all' ? 'bg-primary' : 'bg-light text-muted' }} rounded-pill align-middle ms-1">{{ $counts['all'] ?? 0 }}</span>
        </a>
    </li>
</ul>
