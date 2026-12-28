<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TimesheetExportTest extends TestCase
{
    private User $admin;
    private int $employee;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        (require database_path('migrations/2014_10_12_000000_create_users_table.php'))->up();
        (require database_path('migrations/2026_08_12_072056_add_permission_to_users_table.php'))->up();
        foreach (glob(database_path('migrations/2026_09_16_*.php')) as $file) {
            (require $file)->up();
        }
        (require database_path('migrations/2026_09_17_000001_create_attendance_entries_table.php'))->up();
        (require database_path('migrations/2026_09_23_104800_add_is_active_to_users_table.php'))->up();
        (require database_path('migrations/2026_10_02_171115_add_grace_period_to_work_schedules_table.php'))->up();
        (require database_path('migrations/2026_10_07_141117_add_deleted_at_to_employees_table.php'))->up();
        \Illuminate\Support\Facades\Schema::table('employees', function ($table) {
            $table->string('evaluation_type')->nullable();
            $table->unsignedBigInteger('manager_l2_id')->nullable();
            $table->integer('annual_leave_balance')->default(12);
        });
        (require database_path('migrations/2026_11_25_000001_add_attendance_exempt_to_employees_table.php'))->up();
        $this->admin = User::create(['name' => 'Admin', 'email' => 'export@example.test', 'password' => bcrypt('secret'), 'permission' => 1, 'is_active' => true]);
        $this->employee = DB::table('employees')->insertGetId(['employee_code' => '000456', 'name' => 'Trần Thị Bình', 'status' => 'active']);
    }

    public function test_timesheet_export_displays_late_early_count_and_minutes_columns(): void
    {
        $schedId = DB::table('work_schedules')->insertGetId([
            'name' => 'Lịch chuẩn',
            'code' => 'STD-EXP',
            'status' => 'active',
            'grace_period' => 10,
        ]);

        for ($dow = 1; $dow <= 5; $dow++) {
            DB::table('work_schedule_rules')->insert([
                'work_schedule_id' => $schedId,
                'day_of_week' => $dow,
                'is_working_day' => 1,
                'start_time' => '08:30:00',
                'end_time' => '17:30:00',
                'break_start' => '12:00:00',
                'break_end' => '13:00:00',
            ]);
        }

        DB::table('employee_schedules')->insert([
            'employee_id' => $this->employee,
            'work_schedule_id' => $schedId,
            'effective_from' => '2026-01-01',
        ]);

        $batch = DB::table('attendance_imports')->insertGetId(['filename' => 'exp.xlsx', 'uploaded_by' => $this->admin->id]);
        $rows = [
            ['2026-11-17', '08:35:00', '17:30:00'], // within grace period -> 0
            ['2026-11-18', '08:50:00', '17:30:00'], // late 10m -> 1 error, 10m
            ['2026-11-19', '08:25:00', '17:15:00'], // early 15m -> 1 error, 15m
            ['2026-11-20', '08:55:00', '17:20:00'], // late 15m + early 10m -> 2 errors, 25m
        ];
        foreach ($rows as [$date, $in, $out]) {
            DB::table('attendance_entries')->insert([
                'employee_id' => $this->employee,
                'employee_name' => 'Trần Thị Bình',
                'department_name' => 'Văn phòng',
                'work_date' => $date,
                'checkin' => $in,
                'checkout' => $out,
                'attendance_import_id' => $batch,
            ]);
        }

        $response = $this->actingAs($this->admin)->get('/admin/timesheet-export?from=2026-11-16&to=2026-11-20');
        $response->assertOk()
            ->assertSee('S.lần')
            ->assertSee('S.phút')
            ->assertSee('v.phạm');

        $reportData = $response->viewData('reportData');
        $this->assertCount(1, $reportData);
        $this->assertSame(4, $reportData[0]['late_early_count']);
        $this->assertSame(50, $reportData[0]['late_early_minutes']);

        $exportResponse = $this->actingAs($this->admin)->get('/admin/timesheet-export/export?from=2026-11-16&to=2026-11-20');
        $exportResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $exportResponse->headers->get('Content-Type')
        );
        $this->assertStringContainsString(
            'bang-xuat-cong-2026-11-16-den-2026-11-20.xlsx',
            (string) $exportResponse->headers->get('Content-Disposition')
        );
    }

    public function test_holiday_is_not_paid_if_employee_joined_after_holiday(): void
    {
        $schedId = DB::table('work_schedules')->insertGetId([
            'name' => 'Lịch chuẩn NL',
            'code' => 'STD-NL',
            'status' => 'active',
            'grace_period' => 10,
        ]);
        for ($dow = 1; $dow <= 5; $dow++) {
            DB::table('work_schedule_rules')->insert([
                'work_schedule_id' => $schedId,
                'day_of_week' => $dow,
                'is_working_day' => 1,
                'start_time' => '08:30:00',
                'end_time' => '17:30:00',
                'break_start' => '12:00:00',
                'break_end' => '13:00:00',
            ]);
        }

        // Existing employee joined before 2026-11-24
        DB::table('employees')->where('id', $this->employee)->update(['join_date' => '2026-11-01']);
        DB::table('employee_schedules')->insert([
            'employee_id' => $this->employee,
            'work_schedule_id' => $schedId,
            'effective_from' => '2026-01-01',
        ]);

        // New employee joined after 2026-11-24
        $newEmp = DB::table('employees')->insertGetId([
            'employee_code' => '000999',
            'name' => 'Nhân viên mới',
            'status' => 'active',
            'join_date' => '2026-11-25',
        ]);
        DB::table('employee_schedules')->insert([
            'employee_id' => $newEmp,
            'work_schedule_id' => $schedId,
            'effective_from' => '2026-01-01',
        ]);

        DB::table('holidays')->insert([
            'holiday_date' => '2026-11-24',
            'name' => 'Ngày lễ Văn hóa',
            'type' => 'holiday',
            'work_value' => 1,
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/timesheet-export?from=2026-11-24&to=2026-11-25');
        $response->assertOk();

        $reportData = collect($response->viewData('reportData'))->keyBy('employee_code');
        $this->assertSame('NL', $reportData['000456']['days']['2026-11-24']['value']);
        $this->assertEquals(8, $reportData['000456']['total_hours']);

        $this->assertNotSame('NL', $reportData['000999']['days']['2026-11-24']['value']);
        $this->assertEquals(0, $reportData['000999']['total_hours']);
    }

    public function test_timesheet_export_displays_daily_cong_and_total_cong(): void
    {
        $schedId = DB::table('work_schedules')->insertGetId([
            'name' => 'Lịch chuẩn công',
            'code' => 'STD-CONG',
            'status' => 'active',
            'grace_period' => 10,
        ]);

        for ($dow = 1; $dow <= 5; $dow++) {
            DB::table('work_schedule_rules')->insert([
                'work_schedule_id' => $schedId,
                'day_of_week' => $dow,
                'is_working_day' => 1,
                'start_time' => '08:30:00',
                'end_time' => '17:30:00',
                'break_start' => '12:00:00',
                'break_end' => '13:00:00',
            ]);
        }
        DB::table('work_schedule_rules')->insert([
            'work_schedule_id' => $schedId,
            'day_of_week' => 6,
            'is_working_day' => 1,
            'start_time' => '08:30:00',
            'end_time' => '12:30:00',
        ]);

        DB::table('employee_schedules')->insert([
            'employee_id' => $this->employee,
            'work_schedule_id' => $schedId,
            'effective_from' => '2026-01-01',
        ]);

        $batch = DB::table('attendance_imports')->insertGetId(['filename' => 'cong.xlsx', 'uploaded_by' => $this->admin->id]);
        $rows = [
            ['2026-10-19', '13:23:00', '18:21:00'], // Mon: 4.5h -> 0.5 công
            ['2026-10-20', '08:53:00', '17:53:00'], // Tue: 7.62h -> 1 công
            ['2026-10-24', '08:53:00', '12:40:00'], // Sat: 3.62h -> 0.5 công
        ];
        foreach ($rows as [$date, $in, $out]) {
            DB::table('attendance_entries')->insert([
                'employee_id' => $this->employee,
                'employee_name' => 'Trần Thị Bình',
                'department_name' => 'Văn phòng',
                'work_date' => $date,
                'checkin' => $in,
                'checkout' => $out,
                'attendance_import_id' => $batch,
            ]);
        }

        $response = $this->actingAs($this->admin)->get('/admin/timesheet-export?from=2026-10-19&to=2026-10-24');
        $response->assertOk();

        $reportData = $response->viewData('reportData');
        $this->assertCount(1, $reportData);
        $this->assertSame('0.5', $reportData[0]['days']['2026-10-19']['value']);
        $this->assertSame('1', $reportData[0]['days']['2026-10-20']['value']);
        $this->assertSame('0', $reportData[0]['days']['2026-10-21']['value']);
        $this->assertSame('0.5', $reportData[0]['days']['2026-10-24']['value']);
        $this->assertEquals(2.0, $reportData[0]['total_cong']);
    }

    public function test_penalty_tab_displays_daily_late_early_minutes_and_exports_excel(): void
    {
        $schedId = DB::table('work_schedules')->insertGetId([
            'name' => 'Lịch chuẩn Phạt',
            'code' => 'STD-PEN',
            'status' => 'active',
            'grace_period' => 10,
        ]);

        for ($dow = 1; $dow <= 5; $dow++) {
            DB::table('work_schedule_rules')->insert([
                'work_schedule_id' => $schedId,
                'day_of_week' => $dow,
                'is_working_day' => 1,
                'start_time' => '08:30:00',
                'end_time' => '17:30:00',
                'break_start' => '12:00:00',
                'break_end' => '13:00:00',
            ]);
        }

        DB::table('employee_schedules')->insert([
            'employee_id' => $this->employee,
            'work_schedule_id' => $schedId,
            'effective_from' => '2026-01-01',
        ]);

        $batch = DB::table('attendance_imports')->insertGetId(['filename' => 'pen.xlsx', 'uploaded_by' => $this->admin->id]);
        $rows = [
            ['2026-11-17', '08:35:00', '17:30:00'], // within grace period -> 0
            ['2026-11-18', '08:50:00', '17:30:00'], // late 10m -> 10
            ['2026-11-19', '08:25:00', '17:15:00'], // early 15m -> 15
            ['2026-11-20', '08:55:00', '17:20:00'], // late 15m + early 10m -> 25
        ];
        foreach ($rows as [$date, $in, $out]) {
            DB::table('attendance_entries')->insert([
                'employee_id' => $this->employee,
                'employee_name' => 'Trần Thị Bình',
                'department_name' => 'Văn phòng',
                'work_date' => $date,
                'checkin' => $in,
                'checkout' => $out,
                'attendance_import_id' => $batch,
            ]);
        }

        $response = $this->actingAs($this->admin)->get('/admin/timesheet-export?tab=penalty&from=2026-11-16&to=2026-11-20');
        $response->assertOk()
            ->assertSee('Bảng lỗi phạt')
            ->assertSee('Tổng phút')
            ->assertDontSee('Tổng công tính lương');

        $reportData = $response->viewData('reportData');
        $this->assertSame(0, $reportData[0]['days']['2026-11-17']['penalty_minutes']);
        $this->assertSame(10, $reportData[0]['days']['2026-11-18']['penalty_minutes']);
        $this->assertSame(15, $reportData[0]['days']['2026-11-19']['penalty_minutes']);
        $this->assertSame(25, $reportData[0]['days']['2026-11-20']['penalty_minutes']);
        $this->assertSame(4, $reportData[0]['late_early_count']);
        $this->assertSame(50, $reportData[0]['late_early_minutes']);

        $ajaxResponse = $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get('/admin/timesheet-export?tab=penalty&from=2026-11-16&to=2026-11-20');
        $ajaxResponse->assertOk()
            ->assertJsonPath('tab', 'penalty');

        $exportResponse = $this->actingAs($this->admin)->get('/admin/timesheet-export/export?tab=penalty&from=2026-11-16&to=2026-11-20');
        $exportResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $exportResponse->headers->get('Content-Type')
        );
        $this->assertStringContainsString(
            'bang-loi-phat-2026-11-16-den-2026-11-20.xlsx',
            (string) $exportResponse->headers->get('Content-Disposition')
        );
    }

    public function test_attendance_exempt_employee_gets_full_cong_and_zero_late_early_minutes(): void
    {
        $exemptEmployeeId = DB::table('employees')->insertGetId([
            'employee_code' => '99020000017',
            'name' => 'Nguyễn Thùy Trang',
            'status' => 'active',
            'attendance_exempt' => 1,
        ]);

        $schedId = DB::table('work_schedules')->insertGetId([
            'name' => 'Lịch chuẩn Miễn CC',
            'code' => 'STD-EXEMPT',
            'status' => 'active',
            'grace_period' => 10,
        ]);

        for ($dow = 1; $dow <= 6; $dow++) {
            DB::table('work_schedule_rules')->insert([
                'work_schedule_id' => $schedId,
                'day_of_week' => $dow,
                'is_working_day' => 1,
                'start_time' => '08:30:00',
                'end_time' => $dow == 6 ? '12:00:00' : '17:30:00',
                'break_start' => $dow == 6 ? null : '12:00:00',
                'break_end' => $dow == 6 ? null : '13:00:00',
            ]);
        }

        DB::table('employee_schedules')->insert([
            'employee_id' => $exemptEmployeeId,
            'work_schedule_id' => $schedId,
            'effective_from' => '2026-01-01',
        ]);

        $batch = DB::table('attendance_imports')->insertGetId(['filename' => 'exempt.xlsx', 'uploaded_by' => $this->admin->id]);
        DB::table('attendance_entries')->insert([
            'employee_id' => $exemptEmployeeId,
            'employee_name' => 'Nguyễn Thùy Trang',
            'department_name' => 'P.MARKETING',
            'work_date' => '2026-11-16', // Mon: very late punch, same in/out
            'checkin' => '17:33:00',
            'checkout' => '17:33:00',
            'attendance_import_id' => $batch,
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/timesheet-export?q=99020000017&from=2026-11-16&to=2026-11-21');
        $response->assertOk();

        $reportData = $response->viewData('reportData');
        $this->assertCount(1, $reportData);
        $this->assertSame('1', $reportData[0]['days']['2026-11-16']['value']);
        $this->assertSame('1', $reportData[0]['days']['2026-11-17']['value']); // no punch
        $this->assertSame('0.5', $reportData[0]['days']['2026-11-21']['value']); // Saturday
        $this->assertEquals(5.5, $reportData[0]['total_cong']);
        $this->assertSame(0, $reportData[0]['late_early_count']);
        $this->assertSame(0, $reportData[0]['late_early_minutes']);
        $this->assertSame(0, $reportData[0]['days']['2026-11-16']['penalty_minutes']);
    }

    public function test_paid_leave_displays_p_for_full_day_and_p_over_2_for_half_day(): void
    {
        $schedId = DB::table('work_schedules')->insertGetId([
            'name' => 'Lịch chuẩn Phép',
            'code' => 'STD-LEAVE',
            'status' => 'active',
            'grace_period' => 10,
        ]);

        for ($dow = 1; $dow <= 6; $dow++) {
            DB::table('work_schedule_rules')->insert([
                'work_schedule_id' => $schedId,
                'day_of_week' => $dow,
                'is_working_day' => 1,
                'start_time' => '08:30:00',
                'end_time' => $dow == 6 ? '12:00:00' : '17:30:00',
                'break_start' => $dow == 6 ? null : '12:00:00',
                'break_end' => $dow == 6 ? null : '13:00:00',
            ]);
        }

        DB::table('employee_schedules')->insert([
            'employee_id' => $this->employee,
            'work_schedule_id' => $schedId,
            'effective_from' => '2026-01-01',
        ]);

        $batch = DB::table('attendance_imports')->insertGetId(['filename' => 'leave.xlsx', 'uploaded_by' => $this->admin->id]);
        // Thu 2026-11-19: worked morning (0.5 công) + afternoon paid leave (0.5 phép) -> total 1.0 công, display P/2
        DB::table('attendance_entries')->insert([
            'employee_id' => $this->employee,
            'employee_name' => 'Trần Thị Bình',
            'department_name' => 'Văn phòng',
            'work_date' => '2026-11-19',
            'checkin' => '08:30:00',
            'checkout' => '12:00:00',
            'attendance_import_id' => $batch,
        ]);

        // 1) Mon 2026-11-16: full day paid leave -> P (1.0 công)
        DB::table('attendance_requests')->insert([
            'code' => 'REQ-LEAVE-1',
            'employee_id' => $this->employee,
            'type' => 'paid_leave',
            'start_date' => '2026-11-16',
            'end_date' => '2026-11-16',
            'start_session' => 'morning',
            'end_session' => 'afternoon',
            'reason' => 'Nghỉ cả ngày',
            'status' => 'approved',
        ]);

        // 2) Tue 2026-11-17: morning half-day paid leave, no attendance -> P/2 (0.5 công)
        DB::table('attendance_requests')->insert([
            'code' => 'REQ-LEAVE-2',
            'employee_id' => $this->employee,
            'type' => 'paid_leave',
            'start_date' => '2026-11-17',
            'end_date' => '2026-11-17',
            'start_session' => 'morning',
            'end_session' => 'morning',
            'reason' => 'Nghỉ sáng',
            'status' => 'approved',
        ]);

        // 3) Thu 2026-11-19 afternoon to Fri 2026-11-20 morning (1.0 day across 2 half days) -> both P/2
        DB::table('attendance_requests')->insert([
            'code' => 'REQ-LEAVE-3',
            'employee_id' => $this->employee,
            'type' => 'paid_leave',
            'start_date' => '2026-11-19',
            'end_date' => '2026-11-20',
            'start_session' => 'afternoon',
            'end_session' => 'morning',
            'reason' => 'Nghỉ chiều T5 + sáng T6',
            'status' => 'approved',
        ]);

        // 4) Sat 2026-11-21: Saturday leave (0.5 day) -> P/2 (0.5 công)
        DB::table('attendance_requests')->insert([
            'code' => 'REQ-LEAVE-4',
            'employee_id' => $this->employee,
            'type' => 'paid_leave',
            'start_date' => '2026-11-21',
            'end_date' => '2026-11-21',
            'start_session' => 'morning',
            'end_session' => 'afternoon',
            'reason' => 'Nghỉ T7',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/timesheet-export?from=2026-11-16&to=2026-11-21');
        $response->assertOk();

        $reportData = $response->viewData('reportData');
        $this->assertCount(1, $reportData);
        $days = $reportData[0]['days'];

        $this->assertSame('P', $days['2026-11-16']['value']);
        $this->assertSame('P/2', $days['2026-11-17']['value']);
        $this->assertSame('0', $days['2026-11-18']['value']);
        $this->assertSame('P/2', $days['2026-11-19']['value']);
        $this->assertSame('P/2', $days['2026-11-20']['value']);
        $this->assertSame('P/2', $days['2026-11-21']['value']);

        // Total công: 1.0 (Mon) + 0.5 (Tue) + 0 (Wed) + 1.0 (Thu: 0.5 work + 0.5 leave) + 0.5 (Fri) + 0.5 (Sat) = 3.5
        $this->assertEquals(3.5, $reportData[0]['total_cong']);
    }
}
