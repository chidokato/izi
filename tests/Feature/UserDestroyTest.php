<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserDestroyTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::statement('PRAGMA foreign_keys = ON');

        (require database_path('migrations/2014_10_12_000000_create_users_table.php'))->up();
        (require database_path('migrations/2026_08_12_072056_add_permission_to_users_table.php'))->up();
        (require database_path('migrations/2026_09_16_000009_create_attendance_imports_table.php'))->up();
        (require database_path('migrations/2026_09_23_104800_add_is_active_to_users_table.php'))->up();

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => bcrypt('secret'),
            'permission' => 1,
            'is_active' => true,
        ]);
    }

    public function test_destroy_user_with_related_data_redirects_with_friendly_error(): void
    {
        $target = User::create([
            'name' => 'Uploader',
            'email' => 'uploader@example.test',
            'password' => bcrypt('secret'),
            'permission' => 1,
            'is_active' => true,
        ]);

        DB::table('attendance_imports')->insert([
            'filename' => 'test.xlsx',
            'uploaded_by' => $target->id,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('backend.users.destroy', $target));

        $response->assertRedirect(route('backend.users.index'))
            ->assertSessionHas('error', 'Không thể xóa tài khoản này vì đã phát sinh dữ liệu liên quan (chấm công, duyệt phiếu, nhật ký...). Vui lòng khóa tài khoản thay vì xóa.');

        $this->assertDatabaseHas('users', ['id' => $target->id]);
    }

    public function test_destroy_user_without_related_data_deletes_successfully(): void
    {
        $target = User::create([
            'name' => 'Unused',
            'email' => 'unused@example.test',
            'password' => bcrypt('secret'),
            'permission' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('backend.users.destroy', $target));

        $response->assertRedirect(route('backend.users.index'))
            ->assertSessionHas('success', 'Xóa tài khoản thành công.');

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }
}
