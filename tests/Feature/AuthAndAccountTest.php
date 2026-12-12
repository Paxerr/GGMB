<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_protected_routes(): void
    {
        $this->get('/accounts')->assertRedirect('/login');
        $this->get('/portal')->assertRedirect('/login');
        $this->get('/tech/tasks')->assertRedirect('/login');
    }

    public function test_active_user_can_login_and_inactive_or_wrong_password_fails(): void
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

    public function test_rbac_blocks_resident_and_technician_from_account_management(): void
    {
        $resident = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        $tech = User::factory()->create(['Role' => 'TECHNICIAN', 'Status' => 'ACTIVE', 'IsDeleted' => false]);

        $this->actingAs($resident)->get('/accounts')->assertStatus(403);
        $this->actingAs($tech)->get('/accounts')->assertStatus(403);
    }

    public function test_manager_can_create_and_update_staff_account_but_cannot_set_role_to_resident(): void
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
}
