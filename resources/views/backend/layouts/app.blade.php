<!doctype html>
<html lang="en" data-layout="vertical" data-topbar="light" data-sidebar="dark" data-sidebar-size="lg" data-sidebar-image="none" data-preloader="disable" data-theme="default" data-theme-colors="default">
<head>
    <meta charset="utf-8" />
    <title>@yield('title', 'Admin') | HCC</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta content="Admin dashboard" name="description" />
    <meta content="HCC" name="author" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="shortcut icon" href="{{ asset('admin-assets/images/favicon.ico') }}">
    <script src="{{ asset('admin-assets/js/layout.js') }}"></script>
    <link href="{{ asset('admin-assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin-assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin-assets/css/app.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin-assets/css/custom.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin-assets/css/backend-admin.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin-assets/css/my-custom.css') }}" rel="stylesheet" type="text/css" />
    @stack('styles')
    <style>
        .select2-results__option {
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <div id="layout-wrapper">
        <header id="page-topbar">
            <div class="layout-width">
                <div class="navbar-header">
                    <div class="d-flex">
                        <div class="navbar-brand-box horizontal-logo">
                            <a href="{{ route('backend.admin.dashboard') }}" class="logo logo-dark">
                                <span class="logo-sm">
                                    <img src="{{ asset('admin-assets/images/logo-sm.png') }}" alt="" height="50">
                                </span>
                                <span class="logo-lg">
                                    <span class="fs-2 fw-bold text-white">INDOCHINE</span>
                                </span>
                            </a>
                            <a href="{{ route('backend.admin.dashboard') }}" class="logo logo-light">
                                <span class="logo-sm">
                                    <img src="{{ asset('admin-assets/images/logo-sm.png') }}" alt="" height="50">
                                </span>
                                <span class="logo-lg">
                                    <span class="fs-2 fw-bold text-white">INDOCHINE</span>
                                </span>
                            </a>
                        </div>

                        <button type="button" class="btn btn-sm px-3 fs-16 header-item vertical-menu-btn topnav-hamburger material-shadow-none" id="topnav-hamburger-icon">
                            <span class="hamburger-icon">
                                <span></span>
                                <span></span>
                                <span></span>
                            </span>
                        </button>

                        <form class="app-search d-none d-md-block">
                            <div class="position-relative">
                                <input type="text" class="form-control" placeholder="Search..." autocomplete="off">
                                <span class="mdi mdi-magnify search-widget-icon"></span>
                            </div>
                        </form>
                    </div>

                    <div class="d-flex align-items-center">
                        <div class="dropdown d-md-none topbar-head-dropdown header-item">
                            <button type="button" class="btn btn-icon btn-topbar material-shadow-none btn-ghost-secondary rounded-circle" id="page-header-search-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="bx bx-search fs-22"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end p-0" aria-labelledby="page-header-search-dropdown">
                                <form class="p-3">
                                    <div class="form-group m-0">
                                        <div class="input-group">
                                            <input type="text" class="form-control" placeholder="Search...">
                                            <button class="btn btn-primary" type="submit"><i class="mdi mdi-magnify"></i></button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="dropdown ms-sm-3 header-item topbar-user">
                            <button type="button" class="btn material-shadow-none" id="page-header-user-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="d-flex align-items-center">
                                    <img class="rounded-circle header-profile-user" src="{{ auth()->user()?->avatar ? asset(auth()->user()->avatar) : asset('admin-assets/images/users/avatar-1.jpg') }}" alt="Header Avatar" style="object-fit: cover;">
                                    <span class="text-start ms-xl-2">
                                        <span class="d-none d-xl-inline-block ms-1 fw-medium user-name-text">{{ auth()->user()?->name ?? 'Admin' }}</span>
                                        <span class="d-none d-xl-block ms-1 fs-12 user-name-sub-text text-lowercase">{{ auth()->user()?->email ?? 'Administrator' }}</span>
                                    </span>
                                </span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                <h6 class="dropdown-header">Welcome {{ auth()->user()?->name ?? 'Admin' }}!</h6>
                                @if(auth()->check())
                                <a class="dropdown-item" href="{{ route('backend.profile.edit') }}">
                                    <i class="mdi mdi-account-circle text-muted fs-16 align-middle me-1"></i>
                                    <span class="align-middle">Thông tin cá nhân</span>
                                </a>
                                @endif
                                <a class="dropdown-item" href="{{ route('backend.admin.logout') }}" onclick="event.preventDefault(); document.getElementById('admin-logout-form').submit();">
                                    <i class="mdi mdi-logout text-muted fs-16 align-middle me-1"></i>
                                    <span class="align-middle">Logout</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="app-menu navbar-menu">
            <div class="navbar-brand-box">
                <a href="{{ route('backend.admin.dashboard') }}" class="logo logo-dark">
                    <span class="logo-sm">
                        <img src="{{ asset('admin-assets/images/logo-sm.png') }}" alt="" height="22">
                    </span>
                    <span class="logo-lg">
                        <span class="fs-2 fw-bold text-white">INDOCHINE</span>
                    </span>
                </a>
                <a href="{{ route('backend.admin.dashboard') }}" class="logo logo-light">
                    <span class="logo-sm">
                        <img src="{{ asset('admin-assets/images/logo-sm.png') }}" alt="" height="22">
                    </span>
                    <span class="logo-lg">
                        <span class="fs-2 fw-bold text-white">INDOCHINE</span>
                    </span>
                </a>
                <button type="button" class="btn btn-sm p-0 fs-20 header-item float-end btn-vertical-sm-hover" id="vertical-hover">
                    <i class="ri-record-circle-line"></i>
                </button>
            </div>

            <div id="scrollbar">
                <div class="container-fluid">
                    <div id="two-column-menu"></div>
                    <ul class="navbar-nav" id="navbar-nav">
                        @php
                            $isAdmin = auth()->check() && auth()->user()->isAdmin();
                            $menuItems = [];
                            
                            // Group: QUẢN LÝ CHẤM CÔNG
                            $menuItems[] = ['is_title' => true, 'label' => 'QUẢN LÝ CHẤM CÔNG'];
                            if ($isAdmin) {
                                $menuItems[] = ['label' => 'Chấm công', 'icon' => 'ri-calendar-check-line', 'route' => 'backend.attendance.index', 'active' => 'backend.attendance.*'];
                                $menuItems[] = ['label' => 'Xuất công', 'icon' => 'ri-file-excel-2-line', 'route' => 'backend.timesheet-export.index', 'active' => 'backend.timesheet-export.*'];
                            }
                            $menuItems[] = ['label' => 'Lịch chấm công', 'icon' => 'ri-calendar-2-line', 'route' => 'backend.calendar.index', 'active' => 'backend.calendar.*'];
                            $menuItems[] = ['label' => 'Phiếu yêu cầu', 'icon' => 'ri-file-text-line', 'route' => 'backend.attendance-requests.index', 'active' => 'backend.attendance-requests.*'];

                            // Group: ĐÁNH GIÁ NĂNG LỰC (Everyone)
                            $menuItems[] = ['is_title' => true, 'label' => 'ĐÁNH GIÁ NĂNG LỰC'];
                            $menuItems[] = ['label' => 'Đánh giá của tôi', 'icon' => 'ri-user-star-line', 'route' => 'backend.my-evaluations.index', 'active' => 'backend.my-evaluations.*'];
                            
                            // Check if current user is manager or hr to show "Duyệt đánh giá"
                            $isHR = auth()->user()->permission == 1 || auth()->user()->isAdmin() || optional(auth()->user()->employee)->level === 'HR';
                            $isReviewer = false;
                            if (auth()->user()->employee_id) {
                                $userEmpId = auth()->user()->employee_id;
                                $isReviewer = \App\Models\Employee::where(function ($q) use ($userEmpId) {
                                    $q->where('manager_l2_id', $userEmpId)
                                      ->orWhere(function ($q2) use ($userEmpId) {
                                          $q2->whereNull('manager_l2_id')->where('manager_id', $userEmpId);
                                      });
                                })->where(function ($q) {
                                    $q->where('evaluation_type', '!=', 'sale')
                                      ->orWhereNull('evaluation_type');
                                })->exists();
                            }
                            
                            if ($isHR || $isReviewer) {
                                $menuItems[] = ['label' => 'Duyệt phiếu đánh giá', 'icon' => 'ri-check-double-line', 'route' => 'backend.evaluation-approvals.index', 'active' => 'backend.evaluation-approvals.*'];
                            }

                            if ($isAdmin) {
                                $menuItems[] = ['label' => 'Xuất đánh giá', 'icon' => 'ri-file-excel-2-line', 'route' => 'backend.evaluation-export.index', 'active' => 'backend.evaluation-export.*'];
                                $menuItems[] = ['label' => 'Tiêu chí đánh giá', 'icon' => 'ri-list-check', 'route' => 'backend.evaluation-criteria.index', 'active' => 'backend.evaluation-criteria.*'];
                                $menuItems[] = ['label' => 'Cấu hình xếp loại', 'icon' => 'ri-medal-line', 'route' => 'backend.evaluation-grades.index', 'active' => 'backend.evaluation-grades.*'];
                            }

                            $menuItems[] = ['is_title' => true, 'label' => 'QUẢN LÝ TÀI KHOẢN'];
                            $menuItems[] = ['label' => 'Thông tin cá nhân', 'icon' => 'ri-user-settings-line', 'route' => 'backend.profile.edit', 'active' => 'backend.profile.*'];
                            
                            if ($isAdmin) {
                                $menuItems[] = ['label' => 'Nhân viên', 'icon' => 'ri-team-line', 'route' => 'backend.employees.index', 'active' => 'backend.employees.*'];
                                $menuItems[] = ['label' => 'Tài khoản', 'icon' => 'ri-user-3-line', 'route' => 'backend.users.index', 'active' => 'backend.users.*'];
                            }

                            if ($isAdmin) {
                                // Group: QUẢN LÝ NHÂN SỰ & CẤU HÌNH
                                $menuItems[] = ['is_title' => true, 'label' => 'NHÂN SỰ & CẤU HÌNH'];
                                $menuItems[] = ['label' => 'Phòng ban', 'icon' => 'ri-building-line', 'route' => 'backend.departments.index', 'active' => 'backend.departments.*'];
                                $menuItems[] = ['label' => 'Cấu hình nghỉ lễ', 'icon' => 'ri-calendar-event-line', 'route' => 'backend.holidays.index', 'active' => 'backend.holidays.*'];
                                $menuItems[] = ['label' => 'Giờ làm việc', 'icon' => 'ri-time-line', 'route' => 'backend.schedules.index', 'active' => 'backend.schedules.*'];
                            }
                        @endphp
                        @foreach ($menuItems as $item)
                            @if(isset($item['is_title']) && $item['is_title'])
                                <li class="menu-title"><span>{{ $item['label'] }}</span></li>
                            @else
                                <li class="nav-item">
                                    <a class="nav-link menu-link {{ request()->routeIs($item['active']) ? 'active' : '' }}" href="{{ route($item['route']) }}">
                                        <i class="{{ $item['icon'] }}"></i>
                                        <span>{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            </div>
            <div class="sidebar-background"></div>
        </div>

        <div class="vertical-overlay"></div>

        <div class="main-content">
            <div class="page-content">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-12">
                            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                                @hasSection('page_title_tabs')
                                    @yield('page_title_tabs')
                                @else
                                    <h4 class="mb-sm-0">@yield('page_title', 'Dashboard')</h4>
                                @endif
                                <div class="page-title-right">
                                    <ol class="breadcrumb m-0">
                                        <li class="breadcrumb-item"><a href="{{ route('backend.admin.dashboard') }}">Admin</a></li>
                                        <li class="breadcrumb-item active">@yield('breadcrumb', 'Dashboard')</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                    </div>

                    @yield('content')
                </div>
            </div>

            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            {{ now()->year }} © HCC.
                        </div>
                        <div class="col-sm-6">
                            <div class="text-sm-end d-none d-sm-block">
                                Admin powered by Velzon
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <form id="admin-logout-form" action="{{ route('backend.admin.logout') }}" method="POST" class="d-none">
        @csrf
    </form>

    <div
        id="backend-app-config"
        class="d-none"
        data-upload-url="{{ route('backend.admin.uploads.editor-image') }}"
        data-success-message="{{ session('success', '') }}"
        data-error-message="{{ session('error', '') }}"
        data-validation-message="{{ $errors->any() ? collect($errors->all())->implode(' | ') : '' }}"
    ></div>

    <button onclick="topFunction()" class="btn btn-danger btn-icon" id="back-to-top">
        <i class="ri-arrow-up-line"></i>
    </button>

    <script src="{{ asset('admin-assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('admin-assets/libs/simplebar/simplebar.min.js') }}"></script>
    <script src="{{ asset('admin-assets/libs/node-waves/waves.min.js') }}"></script>
    <script src="{{ asset('admin-assets/libs/feather-icons/feather.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/super-build/ckeditor.js"></script>
    <script src="{{ asset('admin-assets/js/customc-keditor.js') }}"></script>
    <script src="{{ asset('admin-assets/js/pages/plugins/lord-icon-2.1.0.js') }}"></script>
    <script src="{{ asset('admin-assets/js/app.js') }}"></script>
    <script src="{{ asset('admin-assets/js/backend-admin.js') }}"></script>
    @stack('scripts')
    <script>
        (function () {
            function bindGlobalSelect2Behavior() {
                if (!window.jQuery || !window.jQuery.fn || !window.jQuery.fn.select2) {
                    return;
                }
                window.jQuery(document).off('select2:open.globalSelect2').on('select2:open.globalSelect2', function () {
                    setTimeout(function () {
                        var searchField = document.querySelector('.select2-container--open .select2-search__field');
                        if (searchField) {
                            if (!searchField.getAttribute('placeholder')) {
                                searchField.setAttribute('placeholder', 'Nhập từ khóa tìm kiếm...');
                            }
                            searchField.focus();
                        }
                    }, 0);
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', bindGlobalSelect2Behavior);
            } else {
                bindGlobalSelect2Behavior();
            }
        })();
    </script>
</body>
</html>
