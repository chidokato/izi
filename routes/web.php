<?php

use App\Http\Controllers\AdminChatbotController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AdminController::class, 'login'])->name('login');
Route::redirect('/login', '/');
Route::get('/sso/callback', [\App\Http\Controllers\SsoClientController::class, 'callback'])->name('sso.callback');
Route::get('/run-sync-employees', function () {
    $employees = \App\Models\Employee::doesntHave('user')->get();
    $count = 0;
    foreach ($employees as $employee) {
        if (!$employee->employee_code) continue;
        \App\Models\User::create([
            'name' => $employee->name,
            'email' => strtolower($employee->employee_code) . '@hcc.local',
            'password' => \Illuminate\Support\Facades\Hash::make('idc@123'),
            'permission' => 3,
            'employee_id' => $employee->id,
            'is_active' => false,
        ]);
        $count++;
    }
    return "Synced $count employees";
});

Route::get('/update-default-passwords', function () {
    $users = \App\Models\User::all();
    $count = 0;
    foreach ($users as $user) {
        if (\Illuminate\Support\Facades\Hash::check('123456', $user->password)) {
            $user->password = \Illuminate\Support\Facades\Hash::make('idc@123');
            $user->save();
            $count++;
        }
    }
    return "Đã cập nhật $count tài khoản từ mật khẩu cũ (123456) sang mật khẩu mới (idc@123).";
});

Route::get('/sso/hcc', [\App\Http\Controllers\HccSsoController::class, 'login'])
    ->middleware('throttle:20,1')
    ->name('sso.hcc.login');
Route::get('/admin/login', [AdminController::class, 'login'])->name('backend.admin.login');
Route::post('/admin/login', [AdminController::class, 'authenticate'])
    ->middleware('throttle:5,1')->name('backend.admin.authenticate');
Route::post('/admin/first-time-setup', [AdminController::class, 'firstTimeSetup'])
    ->name('backend.admin.first_time_setup');

Route::get('/forgot-password', [AdminController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AdminController::class, 'sendResetPassword'])
    ->middleware('throttle:5,1')->name('password.email');
Route::get('/admin/forgot-password', [AdminController::class, 'showForgotPassword']);
Route::post('/admin/forgot-password', [AdminController::class, 'sendResetPassword'])
    ->middleware('throttle:5,1');

Route::prefix('admin')->name('backend.')->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->group(function () {
    Route::controller(AdminController::class)->name('admin.')->group(function () {
        Route::get('/', 'dashboard')->name('dashboard');
        Route::post('logout', 'logout')->name('logout');
        Route::post('uploads/editor-image', fn () => response()->json([
            'url' => asset('admin-assets/images/logo-sm.png'),
        ]))->name('uploads.editor-image');
    });

    $redirectToDashboard = fn () => redirect()->route('backend.admin.dashboard');

    Route::controller(PostController::class)->group(function () {
        Route::get('news', 'index')->name('news.index')->defaults('type', 'news');
        Route::get('news/create', 'create')->name('news.create')->defaults('type', 'news');
        Route::post('news', 'store')->name('news.store')->defaults('type', 'news');
        Route::get('news/{post}/edit', 'edit')->name('news.edit')->defaults('type', 'news');
        Route::put('news/{post}', 'update')->name('news.update')->defaults('type', 'news');
        Route::delete('news/{post}', 'destroy')->name('news.destroy')->defaults('type', 'news');
        Route::patch('news/{post}/toggle-status', 'toggleStatus')->name('news.toggle-status')->defaults('type', 'news');

        Route::get('courses', 'index')->name('courses.index')->defaults('type', 'course');
        Route::get('courses/create', 'create')->name('courses.create')->defaults('type', 'course');
        Route::post('courses', 'store')->name('courses.store')->defaults('type', 'course');
        Route::get('courses/{post}/edit', 'edit')->name('courses.edit')->defaults('type', 'course');
        Route::put('courses/{post}', 'update')->name('courses.update')->defaults('type', 'course');
        Route::delete('courses/{post}', 'destroy')->name('courses.destroy')->defaults('type', 'course');
        Route::patch('courses/{post}/toggle-status', 'toggleStatus')->name('courses.toggle-status')->defaults('type', 'course');
        Route::patch('courses/{post}/toggle-featured', 'toggleFeatured')->name('courses.toggle-featured')->defaults('type', 'course');

        Route::get('products', fn () => redirect()->route('backend.courses.index'))->name('products.index');
        Route::get('products/create', fn () => redirect()->route('backend.courses.create'))->name('products.create');
    });

    Route::get('customer-inquiries', $redirectToDashboard)->name('customer-inquiries.index');
    Route::get('seo', $redirectToDashboard)->name('seo.edit');

    Route::controller(CategoryController::class)->group(function () {
        Route::get('categories', 'index')->name('categories.index');
        Route::get('categories/create', 'create')->name('categories.create');
        Route::post('categories', 'store')->name('categories.store');
        Route::get('categories/{category}/edit', 'edit')->name('categories.edit');
        Route::put('categories/{category}', 'update')->name('categories.update');
        Route::delete('categories/{category}', 'destroy')->name('categories.destroy');
        Route::patch('categories/{category}/toggle-status', 'toggleStatus')->name('categories.toggle-status');
        Route::patch('categories/{category}/sort-order', 'updateSortOrder')->name('categories.update-sort-order');
    });

    Route::controller(MenuController::class)->group(function () {
        Route::get('menus', 'index')->name('menus.index');
        Route::get('menus/create', 'create')->name('menus.create');
        Route::post('menus', 'store')->name('menus.store');
        Route::get('menus/{menu}/edit', 'edit')->name('menus.edit');
        Route::put('menus/{menu}', 'update')->name('menus.update');
        Route::delete('menus/{menu}', 'destroy')->name('menus.destroy');
        Route::patch('menus/{menu}/toggle-status', 'toggleStatus')->name('menus.toggle-status');
        Route::patch('menus/{menu}/sort-order', 'updateSortOrder')->name('menus.update-sort-order');
    });

    Route::controller(SettingController::class)->group(function () {
        Route::get('settings', 'edit')->name('settings.edit');
        Route::put('settings', 'update')->name('settings.update');
    });

    Route::controller(AdminChatbotController::class)->group(function () {
        Route::get('chatbot', 'edit')->name('chatbot.edit');
        Route::put('chatbot', 'update')->name('chatbot.update');
    });

    Route::controller(UserController::class)->group(function () {
        Route::get('users', 'index')->name('users.index');
        Route::get('users/create', 'create')->name('users.create');
        Route::post('users', 'store')->name('users.store');
        Route::get('users/{user}/edit', 'edit')->name('users.edit');
        Route::put('users/{user}', 'update')->name('users.update');
        Route::delete('users/{user}', 'destroy')->name('users.destroy');
        Route::patch('users/{user}/toggle-active', 'toggleActive')->name('users.toggle-active');
    });
});

Route::prefix('admin/attendance')->name('backend.attendance.')->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->group(function () {
    Route::get('/', [\App\Http\Controllers\AttendanceImportController::class, 'index'])->name('index');
    Route::post('/preview', [\App\Http\Controllers\AttendanceImportController::class, 'preview'])->middleware('throttle:10,1')->name('preview');
    Route::get('/imports/{id}', [\App\Http\Controllers\AttendanceImportController::class, 'show'])->whereNumber('id')->name('show');
    Route::post('/imports/{id}/confirm', [\App\Http\Controllers\AttendanceImportController::class, 'confirm'])->whereNumber('id')->name('confirm');
    Route::post('/sync-departments', [\App\Http\Controllers\AttendanceImportController::class, 'syncDepartments'])->name('sync-departments');
    Route::post('/fix-db', [\App\Http\Controllers\AttendanceImportController::class, 'fixDb'])->name('fix-db');
});
Route::get('admin/timesheet-export', [\App\Http\Controllers\Backend\TimesheetExportController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.timesheet-export.index');
Route::get('admin/timesheet-export/export', [\App\Http\Controllers\Backend\TimesheetExportController::class, 'export'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.timesheet-export.export');
Route::get('admin/employees', [\App\Http\Controllers\EmployeeController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.employees.index');
Route::post('admin/employees/import-leave', [\App\Http\Controllers\EmployeeController::class, 'importLeave'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.employees.import-leave');
Route::get('admin/employees/create', [\App\Http\Controllers\EmployeeController::class, 'create'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.employees.create');
Route::post('admin/employees', [\App\Http\Controllers\EmployeeController::class, 'store'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.employees.store');
Route::get('admin/employees/{id}/edit', [\App\Http\Controllers\EmployeeController::class, 'edit'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.employees.edit');
Route::put('admin/employees/{id}', [\App\Http\Controllers\EmployeeController::class, 'update'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.employees.update');
Route::delete('admin/employees/{id}', [\App\Http\Controllers\EmployeeController::class, 'destroy'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.employees.destroy');
Route::post('admin/employees/{id}/restore', [\App\Http\Controllers\EmployeeController::class, 'restore'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.employees.restore');
Route::patch('admin/employees/{id}/status', [\App\Http\Controllers\EmployeeController::class, 'changeStatus'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.employees.change-status');
Route::patch('admin/employees/{id}/position', [\App\Http\Controllers\EmployeeController::class, 'changePosition'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.employees.change-position');
Route::patch('admin/employees/{id}/evaluation-type', [\App\Http\Controllers\EmployeeController::class, 'changeEvaluationType'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.employees.change-evaluation-type');
Route::patch('admin/employees/{id}/annual-leave', [\App\Http\Controllers\EmployeeController::class, 'changeAnnualLeave'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.employees.change-annual-leave');
Route::patch('admin/employees/{id}/department', [\App\Http\Controllers\EmployeeController::class, 'changeDepartment'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.employees.change-department');
Route::patch('admin/employees/{id}/manager', [\App\Http\Controllers\EmployeeController::class, 'changeManager'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.employees.change-manager');
Route::patch('admin/employees/{id}/hr', [\App\Http\Controllers\EmployeeController::class, 'changeHr'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.employees.change-hr');
Route::patch('admin/employees/bulk-manager', [\App\Http\Controllers\EmployeeController::class, 'bulkManager'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.employees.bulk-manager');
Route::get('admin/departments', [\App\Http\Controllers\DepartmentController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.departments.index');
Route::get('admin/departments/create', [\App\Http\Controllers\DepartmentController::class, 'create'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.departments.create');
Route::post('admin/departments', [\App\Http\Controllers\DepartmentController::class, 'store'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.departments.store');
Route::get('admin/departments/{id}/edit', [\App\Http\Controllers\DepartmentController::class, 'edit'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.departments.edit');
Route::put('admin/departments/{id}', [\App\Http\Controllers\DepartmentController::class, 'update'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.departments.update');
Route::delete('admin/departments/{id}', [\App\Http\Controllers\DepartmentController::class, 'destroy'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.departments.destroy');
Route::get('admin/attendance-calendar', [\App\Http\Controllers\AttendanceCalendarController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.calendar.index');
Route::post('admin/attendance-calendar/swap', [\App\Http\Controllers\AttendanceCalendarController::class, 'swapPunch'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.calendar.swap');
Route::post('admin/attendance-calendar/update-punch', [\App\Http\Controllers\AttendanceCalendarController::class, 'updatePunch'])
    ->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.calendar.update-punch');

Route::get('admin/monthly-settings', [\App\Http\Controllers\MonthlyWorkSettingController::class, 'index'])->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.monthly-settings.index');
Route::post('admin/monthly-settings', [\App\Http\Controllers\MonthlyWorkSettingController::class, 'store'])->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.monthly-settings.store');

Route::get('admin/holidays', [\App\Http\Controllers\HolidayController::class, 'index'])->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.holidays.index');
Route::post('admin/holidays', [\App\Http\Controllers\HolidayController::class, 'store'])->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.holidays.store');
Route::delete('admin/holidays/{holiday}', [\App\Http\Controllers\HolidayController::class, 'destroy'])->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->name('backend.holidays.destroy');

Route::prefix('admin/work-schedules')->name('backend.schedules.')->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->group(function () {
    Route::get('/', [\App\Http\Controllers\WorkScheduleController::class, 'index'])->name('index');
    Route::get('/create', [\App\Http\Controllers\WorkScheduleController::class, 'create'])->name('create');
    Route::post('/', [\App\Http\Controllers\WorkScheduleController::class, 'store'])->name('store');
    Route::get('/{id}/edit', [\App\Http\Controllers\WorkScheduleController::class, 'edit'])->whereNumber('id')->name('edit');
    Route::put('/{id}', [\App\Http\Controllers\WorkScheduleController::class, 'update'])->whereNumber('id')->name('update');
});

Route::prefix('admin/attendance-requests')->name('backend.attendance-requests.')->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->group(function () {
    Route::get('/', [\App\Http\Controllers\AttendanceRequestController::class, 'index'])->name('index');
    Route::get('/create', [\App\Http\Controllers\AttendanceRequestController::class, 'create'])->name('create');
    Route::post('/', [\App\Http\Controllers\AttendanceRequestController::class, 'store'])->name('store');
    Route::get('/check-limit', [\App\Http\Controllers\AttendanceRequestController::class, 'checkLimit'])->name('check-limit');
    Route::post('/bulk-approve', [\App\Http\Controllers\AttendanceRequestController::class, 'bulkApprove'])->name('bulk-approve');
    Route::get('/{attendanceRequest}/edit', [\App\Http\Controllers\AttendanceRequestController::class, 'edit'])->name('edit');
    Route::put('/{attendanceRequest}', [\App\Http\Controllers\AttendanceRequestController::class, 'update'])->name('update');
    Route::delete('/{attendanceRequest}', [\App\Http\Controllers\AttendanceRequestController::class, 'destroy'])->name('destroy');
});

Route::prefix('admin/evaluation-criteria')->name('backend.evaluation-criteria.')->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->group(function () {
    Route::get('/', [\App\Http\Controllers\Backend\EvaluationCriterionController::class, 'index'])->name('index');
    Route::get('/create', [\App\Http\Controllers\Backend\EvaluationCriterionController::class, 'create'])->name('create');
    Route::post('/', [\App\Http\Controllers\Backend\EvaluationCriterionController::class, 'store'])->name('store');
    Route::get('/{id}/edit', [\App\Http\Controllers\Backend\EvaluationCriterionController::class, 'edit'])->whereNumber('id')->name('edit');
    Route::post('/{id}/duplicate', [\App\Http\Controllers\Backend\EvaluationCriterionController::class, 'duplicate'])->whereNumber('id')->name('duplicate');
    Route::put('/{id}', [\App\Http\Controllers\Backend\EvaluationCriterionController::class, 'update'])->whereNumber('id')->name('update');
    Route::delete('/{id}', [\App\Http\Controllers\Backend\EvaluationCriterionController::class, 'destroy'])->whereNumber('id')->name('destroy');
});

Route::prefix('admin/evaluation-grades')->name('backend.evaluation-grades.')->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->group(function () {
    Route::get('/', [\App\Http\Controllers\Backend\EvaluationGradeController::class, 'index'])->name('index');
    Route::get('/create', [\App\Http\Controllers\Backend\EvaluationGradeController::class, 'create'])->name('create');
    Route::post('/', [\App\Http\Controllers\Backend\EvaluationGradeController::class, 'store'])->name('store');
    Route::get('/{id}/edit', [\App\Http\Controllers\Backend\EvaluationGradeController::class, 'edit'])->whereNumber('id')->name('edit');
    Route::put('/{id}', [\App\Http\Controllers\Backend\EvaluationGradeController::class, 'update'])->whereNumber('id')->name('update');
    Route::delete('/{id}', [\App\Http\Controllers\Backend\EvaluationGradeController::class, 'destroy'])->whereNumber('id')->name('destroy');
});

Route::prefix('admin/my-evaluations')->name('backend.my-evaluations.')->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->group(function () {
    Route::get('/', [\App\Http\Controllers\Backend\MyEvaluationController::class, 'index'])->name('index');
    Route::get('/create', [\App\Http\Controllers\Backend\MyEvaluationController::class, 'create'])->name('create');
    Route::post('/', [\App\Http\Controllers\Backend\MyEvaluationController::class, 'store'])->name('store');
    Route::get('/{id}/edit', [\App\Http\Controllers\Backend\MyEvaluationController::class, 'edit'])->whereNumber('id')->name('edit');
    Route::put('/{id}', [\App\Http\Controllers\Backend\MyEvaluationController::class, 'update'])->whereNumber('id')->name('update');
});

Route::prefix('admin/profile')->name('backend.profile.')->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->group(function () {
    Route::get('/', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('edit');
    Route::put('/', [\App\Http\Controllers\ProfileController::class, 'update'])->name('update');
});

Route::prefix('admin/evaluation-approvals')->name('backend.evaluation-approvals.')->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->group(function () {
    Route::get('/', [\App\Http\Controllers\Backend\EvaluationApprovalController::class, 'index'])->name('index');
    Route::get('/{id}/edit', [\App\Http\Controllers\Backend\EvaluationApprovalController::class, 'edit'])->whereNumber('id')->name('edit');
    Route::put('/{id}', [\App\Http\Controllers\Backend\EvaluationApprovalController::class, 'update'])->whereNumber('id')->name('update');
    Route::post('/{id}/quick-approve', [\App\Http\Controllers\Backend\EvaluationApprovalController::class, 'quickApprove'])->whereNumber('id')->name('quick-approve');
    Route::post('/bulk-approve', [\App\Http\Controllers\Backend\EvaluationApprovalController::class, 'bulkApprove'])->name('bulk-approve');
});

Route::prefix('admin/evaluation-export')->name('backend.evaluation-export.')->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->group(function () {
    Route::get('/', [\App\Http\Controllers\Backend\EvaluationExportController::class, 'index'])->name('index');
    Route::get('/export', [\App\Http\Controllers\Backend\EvaluationExportController::class, 'export'])->name('export');
});

Route::get('auth/google', [\App\Http\Controllers\GoogleController::class, 'redirectToGoogle'])->name('google.redirect');
Route::get('auth/google/callback', [\App\Http\Controllers\GoogleController::class, 'handleGoogleCallback'])->name('google.callback');