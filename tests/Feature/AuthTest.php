<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Kiểm tra hiển thị màn hình đăng nhập.
     */
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Đăng nhập GGMB');
        $response->assertSee('Đăng nhập để truy cập chức năng theo vai trò và phạm vi được cấp.');
        $response->assertSee('Giới thiệu hệ thống GGMB');
        $response->assertSee('Đăng nhập hệ thống');
        $response->assertSee('Tên đăng nhập');
        $response->assertSee('Mật khẩu');
        $response->assertSee('Đăng nhập →');
        $response->assertSee('GGMB · [Tên doanh nghiệp vận hành]');
    }

    /**
     * Kiểm tra người dùng đăng nhập thành công với thông tin hợp lệ.
     */
    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'UserName' => 'testuser01',
            'PasswordHash' => Hash::make('password123'),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        $response = $this->post('/login', [
            'UserName' => 'testuser01',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/dashboard');
    }

    /**
     * Kiểm tra cư dân đăng nhập thành công chuyển hướng đến cổng cư dân.
     */
    public function test_resident_redirected_to_resident_portal_after_login(): void
    {
        $resident = User::factory()->resident()->create([
            'UserName' => 'testresident01',
            'PasswordHash' => Hash::make('password123'),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        $response = $this->post('/login', [
            'UserName' => 'testresident01',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($resident);
        $response->assertRedirect('/portal');
    }

    /**
     * Kiểm tra nhân viên kỹ thuật đăng nhập thành công chuyển hướng đến cổng kỹ thuật.
     */
    public function test_technician_redirected_to_tech_portal_after_login(): void
    {
        $tech = User::factory()->technician()->create([
            'UserName' => 'testtech01',
            'PasswordHash' => Hash::make('password123'),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        $response = $this->post('/login', [
            'UserName' => 'testtech01',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($tech);
        $response->assertRedirect('/tech');
    }

    /**
     * Kiểm tra không thể đăng nhập với mật khẩu sai.
     */
    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        User::factory()->create([
            'UserName' => 'testuser02',
            'PasswordHash' => Hash::make('password123'),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        $response = $this->post('/login', [
            'UserName' => 'testuser02',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('UserName');
    }

    /**
     * Kiểm tra đăng xuất thành công.
     */
    public function test_users_can_logout(): void
    {
        $user = User::factory()->create([
            'UserName' => 'testuser03',
            'PasswordHash' => Hash::make('password123'),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    /**
     * Kiểm tra hiển thị trang 403 thân thiện khi role không có quyền truy cập URL trực tiếp.
     */
    public function test_unauthorized_role_sees_friendly_403_page(): void
    {
        $resident = User::factory()->resident()->create([
            'UserName' => 'res_no_admin',
            'FullName' => 'Cư Dân Thử Nghiệm',
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        $response = $this->actingAs($resident)->get('/dashboard');

        $response->assertStatus(403);
        $response->assertSee('Không có quyền truy cập');
        $response->assertSee('Cư dân');
        $response->assertSee('Về Cổng cư dân');
    }

    /**
     * Kiểm tra nhân viên hỗ trợ bị chặn khi vào trang Quản lý tài khoản (chỉ dành cho Manager).
     */
    public function test_support_role_blocked_from_accounts_page_with_clear_message(): void
    {
        $support = User::factory()->create([
            'UserName' => 'sup_test',
            'Role' => 'SUPPORT',
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        $response = $this->actingAs($support)->get('/accounts');

        $response->assertStatus(403);
        $response->assertSee('Không có quyền truy cập');
        $response->assertSee('Nhân viên hỗ trợ');
        $response->assertSee('Quản lý');

        $jsonResponse = $this->actingAs($support)->getJson('/accounts');
        $jsonResponse->assertStatus(403);
        $jsonResponse->assertJson([
            'success' => false,
        ]);
    }
}
