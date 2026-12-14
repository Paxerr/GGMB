<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthAndAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_chua_dang_nhap_bi_chuyen_ve_trang_login(): void
    {
        $this->get('/accounts')->assertRedirect('/login');
        $this->get('/portal')->assertRedirect('/login');
        $this->get('/tech/tasks')->assertRedirect('/login');
    }

    public function test_dang_nhap_dung_mat_khau_thanh_cong_va_sai_hoac_khoa_that_bai(): void
    {
        $manager = User::factory()->create([
            'UserName' => 'mgr_login',
            'PasswordHash' => Hash::make('secret123'),
            'Role' => 'MANAGER',
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        $locked = User::factory()->create([
            'UserName' => 'locked_user',
            'PasswordHash' => Hash::make('secret123'),
            'Role' => 'SUPPORT',
            'Status' => 'LOCKED',
            'IsDeleted' => false,
        ]);

        // Wrong password
        $this->post('/login', [
            'UserName' => 'mgr_login',
            'password' => 'wrong-pass',
        ])->assertSessionHasErrors();
        $this->assertGuest();

        // Locked account cannot login
        $this->post('/login', [
            'UserName' => 'locked_user',
            'password' => 'secret123',
        ])->assertSessionHasErrors();
        $this->assertGuest();

        // Valid login
        $this->post('/login', [
            'UserName' => 'mgr_login',
            'password' => 'secret123',
        ])->assertRedirect();
        $this->assertAuthenticatedAs($manager);
    }

    public function test_phan_quyen_chan_cu_dan_va_ky_thuat_vien_vao_quan_tri_tai_khoan(): void
    {
        $resident = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        $tech = User::factory()->create(['Role' => 'TECHNICIAN', 'Status' => 'ACTIVE', 'IsDeleted' => false]);

        $this->actingAs($resident)->get('/accounts')->assertStatus(403);
        $this->actingAs($tech)->get('/accounts')->assertStatus(403);
    }

    public function test_quan_ly_tao_sua_tai_khoan_nhan_vien_va_chan_chuyen_xuong_cu_dan(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);

        // Cannot create staff account with RESIDENT role -> 422
        $this->actingAs($manager)->postJson('/accounts', [
            'UserName' => 'new_staff_bad',
            'FullName' => 'Nhân viên lỗi',
            'Password' => 'password123',
            'Role' => 'RESIDENT',
        ])->assertStatus(422)->assertJsonValidationErrors(['Role']);

        // Create valid SUPPORT account -> 200
        $this->actingAs($manager)->postJson('/accounts', [
            'UserName' => 'support_new',
            'FullName' => 'Trần Văn Hỗ Trợ',
            'Password' => 'password123',
            'Role' => 'SUPPORT',
            'Department' => 'CSKH',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $staff = User::where('UserName', 'support_new')->firstOrFail();

        // Cannot downgrade existing staff account to RESIDENT -> 422
        $this->actingAs($manager)->putJson("/accounts/{$staff->UserId}", [
            'FullName' => 'Trần Văn Hỗ Trợ',
            'Role' => 'RESIDENT',
        ])->assertStatus(422)->assertJsonValidationErrors(['Role']);

        $this->assertSame('SUPPORT', $staff->fresh()->Role);

        // Can update staff account to TECHNICIAN -> 200
        $this->actingAs($manager)->putJson("/accounts/{$staff->UserId}", [
            'FullName' => 'Trần Văn Kỹ Thuật',
            'Role' => 'TECHNICIAN',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertSame('TECHNICIAN', $staff->fresh()->Role);
    }

    public function test_quan_ly_khong_duoc_gia_danh_vao_cong_cu_dan_hoac_ky_thuat(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);

        $this->actingAs($manager)->get('/portal')->assertStatus(403);
        $this->actingAs($manager)->get('/tech/tasks')->assertStatus(403);
    }

    public function test_quen_mat_khau_khong_lo_demo_otp_khi_moi_truong_production(): void
    {
        Mail::fake();
        config(['mail.default' => 'log']);

        User::factory()->create([
            'Email' => 'resident_otp@example.com',
            'Role' => 'RESIDENT',
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        app()->detectEnvironment(fn (): string => 'production');

        try {
            $response = $this->withSession(['_token' => 'test-csrf-token'])
                ->post('/forgot-password/send-code', [
                    '_token' => 'test-csrf-token',
                    'channel' => 'email',
                    'identifier' => 'resident_otp@example.com',
                ]);

            $response->assertRedirect(route('password.reset.form'));
            $response->assertSessionMissing('demo_otp');
        } finally {
            app()->detectEnvironment(fn (): string => 'testing');
        }
    }
}
