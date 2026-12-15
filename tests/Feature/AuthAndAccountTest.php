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
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.mailtrap.io',
            'mail.from.address' => 'noreply@ggmb.vn',
        ]);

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

    public function test_quen_mat_khau_tu_choi_kenh_phone_va_chan_log_mailer_tren_production(): void
    {
        $this->postJson('/forgot-password/send-code', [
            'channel' => 'phone',
            'identifier' => '0910000010',
        ])->assertStatus(422)->assertJsonValidationErrors(['channel']);

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '',
            'mail.from.address' => 'noreply@ggmb.local',
        ]);
        app()->detectEnvironment(fn (): string => 'production');

        try {
            $this->withSession(['_token' => 'test-csrf-token'])
                ->post('/forgot-password/send-code', [
                    '_token' => 'test-csrf-token',
                    'channel' => 'email',
                    'identifier' => 'resident_otp@example.com',
                ])
                ->assertSessionHasErrors(['identifier']);
        } finally {
            app()->detectEnvironment(fn (): string => 'testing');
        }
    }

    public function test_chan_ha_quyen_va_khoa_quan_ly_cuoi_cung_dong_thoi_giu_nguyen_role_khi_khong_gui(): void
    {
        $manager = User::factory()->create([
            'Role' => 'MANAGER',
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
            'CitizenId' => null,
            'Department' => null,
        ]);

        // Manager cuối cùng tự hạ quyền -> bị chặn 400
        $this->actingAs($manager)->putJson("/accounts/{$manager->UserId}", [
            'FullName' => 'Manager A',
            'Role' => 'SUPPORT',
        ])->assertStatus(400);
        $this->assertSame('MANAGER', $manager->fresh()->Role);

        // Request không gửi Role + để trống CitizenId/Department -> giữ Role = MANAGER, CitizenId/Department = null
        $this->actingAs($manager)->putJson("/accounts/{$manager->UserId}", [
            'FullName' => 'Manager A Updated',
            'CitizenId' => '',
            'Department' => '',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $fresh = $manager->fresh();
        $this->assertSame('MANAGER', $fresh->Role);
        $this->assertNull($fresh->CitizenId);
        $this->assertNull($fresh->Department);

        // Khi có thêm Manager thứ 2 ACTIVE -> Manager thứ nhất có thể hạ quyền thành SUPPORT
        $manager2 = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);

        $this->actingAs($manager2)->putJson("/accounts/{$manager->UserId}", [
            'FullName' => 'Manager A Demoted',
            'Role' => 'SUPPORT',
        ])->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSame('SUPPORT', $manager->fresh()->Role);

        // Manager2 lúc này là Manager cuối cùng -> không thể bị khóa
        $otherSupport = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'LOCKED', 'IsDeleted' => false]);
        $this->actingAs($otherSupport)->postJson("/accounts/{$manager2->UserId}/lock")
            ->assertStatus(400);
        $this->assertSame('ACTIVE', $manager2->fresh()->Status);
    }
}
