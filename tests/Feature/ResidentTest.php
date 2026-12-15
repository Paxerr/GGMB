<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Building;
use App\Models\Floor;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResidentTest extends TestCase
{
    use RefreshDatabase;

    private function seedTwoApartments(): array
    {
        $building = Building::create(['BuildingName' => 'Tòa A', 'Address' => 'Hà Nội', 'IsDeleted' => false]);
        $floor = Floor::create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1, 'IsDeleted' => false]);
        $apt1 = Apartment::create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0101',
            'Area' => 68.5,
            'Status' => 'VACANT',
            'IsDeleted' => false,
        ]);
        $apt2 = Apartment::create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0102',
            'Area' => 72.0,
            'Status' => 'VACANT',
            'IsDeleted' => false,
        ]);

        return [$apt1, $apt2];
    }

    public function test_quan_ly_tiep_nhan_cu_dan_o_nhieu_can_ho_cung_luc(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt1, $apt2] = $this->seedTwoApartments();

        $this->actingAs($manager)->postJson('/residents', [
            'UserName' => 'resident_multi',
            'FullName' => 'Nguyễn Đa Căn',
            'Password' => 'secret123',
            'Phone' => '0911222333',
            'Email' => 'multi@example.com',
            'CitizenId' => '079099888777',
            'apartment_id' => "{$apt1->ApartmentId},{$apt2->ApartmentId}",
        ])->assertStatus(200)->assertJson(['success' => true]);

        $resident = User::where('UserName', 'resident_multi')->firstOrFail();

        $this->assertDatabaseHas('ApartmentResident', [
            'UserId' => $resident->UserId,
            'ApartmentId' => $apt1->ApartmentId,
            'Status' => 'ACTIVE',
        ]);
        $this->assertDatabaseHas('ApartmentResident', [
            'UserId' => $resident->UserId,
            'ApartmentId' => $apt2->ApartmentId,
            'Status' => 'ACTIVE',
        ]);
        $this->assertSame('OCCUPIED', $apt1->fresh()->Status);
        $this->assertSame('OCCUPIED', $apt2->fresh()->Status);
    }

    public function test_cu_dan_roi_tung_can_ho_van_giu_dang_cu_tru_o_can_con_lai(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt1, $apt2] = $this->seedTwoApartments();
        $apt1->update(['Status' => 'OCCUPIED']);
        $apt2->update(['Status' => 'OCCUPIED']);

        $resident = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        ApartmentResident::create([
            'UserId' => $resident->UserId,
            'ApartmentId' => $apt1->ApartmentId,
            'StartDate' => now()->subMonth()->toDateString(),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);
        ApartmentResident::create([
            'UserId' => $resident->UserId,
            'ApartmentId' => $apt2->ApartmentId,
            'StartDate' => now()->subMonth()->toDateString(),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        // Leave only apt1 -> apt1 becomes VACANT, resident stays ACTIVE in apt2
        $this->actingAs($manager)->patchJson("/residents/{$resident->UserId}/status", [
            'Status' => 'INACTIVE',
            'leave_apartment_ids' => [$apt1->ApartmentId],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertSame('ACTIVE', $resident->fresh()->Status);
        $this->assertSame('VACANT', $apt1->fresh()->Status);
        $this->assertSame('OCCUPIED', $apt2->fresh()->Status);

        // Leave remaining apt2 -> resident becomes INACTIVE and apt2 becomes VACANT
        $this->actingAs($manager)->patchJson("/residents/{$resident->UserId}/status", [
            'Status' => 'INACTIVE',
            'leave_apartment_ids' => [$apt2->ApartmentId],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertSame('INACTIVE', $resident->fresh()->Status);
        $this->assertSame('VACANT', $apt2->fresh()->Status);
    }

    public function test_chuyen_lai_trang_thai_dang_cu_tru_bat_buoc_chon_it_nhat_mot_can(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt1, $apt2] = $this->seedTwoApartments();
        $resident = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'INACTIVE', 'IsDeleted' => false]);

        // Missing apartment when reactivating -> 422
        $this->actingAs($manager)->patchJson("/residents/{$resident->UserId}/status", [
            'Status' => 'ACTIVE',
        ])->assertStatus(422)->assertJsonValidationErrors(['apartment_ids']);

        // Reactivate with 2 apartments -> 200
        $this->actingAs($manager)->patchJson("/residents/{$resident->UserId}/status", [
            'Status' => 'ACTIVE',
            'apartment_id' => "{$apt1->ApartmentId},{$apt2->ApartmentId}",
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertSame('ACTIVE', $resident->fresh()->Status);
        $this->assertSame('OCCUPIED', $apt1->fresh()->Status);
        $this->assertSame('OCCUPIED', $apt2->fresh()->Status);
    }

    public function test_tao_cu_dan_thieu_mat_khau_bi_chan_422(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt1] = $this->seedTwoApartments();

        $this->actingAs($manager)->postJson('/residents', [
            'UserName' => 'no_pass_res',
            'FullName' => 'Cư Dân Thiếu Pass',
            'apartment_id' => (string) $apt1->ApartmentId,
        ])->assertStatus(422)->assertJsonValidationErrors(['Password']);
    }

    public function test_cu_dan_locked_roi_can_khong_bi_tu_mo_khoa_va_dong_bo_xoa_phuong_tien_khi_can_trong(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt1, $apt2] = $this->seedTwoApartments();
        $resident = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'LOCKED', 'IsDeleted' => false]);

        ApartmentResident::create([
            'UserId' => $resident->UserId,
            'ApartmentId' => $apt1->ApartmentId,
            'StartDate' => now()->toDateString(),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);
        $res2 = ApartmentResident::create([
            'UserId' => $resident->UserId,
            'ApartmentId' => $apt2->ApartmentId,
            'StartDate' => now()->toDateString(),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        $apt1->update(['Status' => 'OCCUPIED']);
        $apt2->update(['Status' => 'OCCUPIED']);

        $veh1 = Vehicle::create(['ApartmentId' => $apt1->ApartmentId, 'LicensePlate' => '29A1-11111', 'VehicleType' => 'MOTORBIKE', 'IsDeleted' => false]);
        $veh2 = Vehicle::create(['ApartmentId' => $apt2->ApartmentId, 'LicensePlate' => '29A1-22222', 'VehicleType' => 'MOTORBIKE', 'IsDeleted' => false]);

        // Rời căn 1 qua ResidentService -> tài khoản LOCKED vẫn phải giữ nguyên LOCKED, xe căn 1 bị soft-delete
        $this->actingAs($manager)->patchJson("/residents/{$resident->UserId}/status", [
            'Status' => 'INACTIVE',
            'leave_apartment_ids' => [$apt1->ApartmentId],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertSame('LOCKED', $resident->fresh()->Status);
        $this->assertSame('VACANT', $apt1->fresh()->Status);
        $this->assertTrue((bool) $veh1->fresh()->IsDeleted);

        // Gỡ cư dân khỏi căn 2 từ ApartmentService -> căn 2 VACANT, xe căn 2 cũng bị soft-delete đồng bộ, tài khoản vẫn LOCKED
        $this->actingAs($manager)->deleteJson("/apartments/{$apt2->ApartmentId}/residents/{$res2->ApartmentResidentId}")
            ->assertStatus(200)->assertJson(['success' => true]);

        $this->assertSame('VACANT', $apt2->fresh()->Status);
        $this->assertTrue((bool) $veh2->fresh()->IsDeleted);
        $this->assertSame('LOCKED', $resident->fresh()->Status);
    }

    public function test_bo_chon_toan_bo_can_ho_khi_sua_cu_dan_ngung_cu_tru_va_dong_bo_xe(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt1, $apt2] = $this->seedTwoApartments();
        $resident = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'ACTIVE', 'IsDeleted' => false]);

        $res1 = ApartmentResident::create([
            'UserId' => $resident->UserId,
            'ApartmentId' => $apt1->ApartmentId,
            'StartDate' => now()->toDateString(),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);
        $apt1->update(['Status' => 'OCCUPIED']);

        $veh1 = Vehicle::create(['ApartmentId' => $apt1->ApartmentId, 'LicensePlate' => '29A1-55555', 'VehicleType' => 'MOTORBIKE', 'IsDeleted' => false]);

        // Gửi PUT không truyền apartment_id -> giữ nguyên căn hộ đang ở
        $this->actingAs($manager)->putJson("/residents/{$resident->UserId}", [
            'FullName' => 'Nguyễn Văn Giữ Nguyên',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertSame('ACTIVE', $res1->fresh()->Status);
        $this->assertSame('OCCUPIED', $apt1->fresh()->Status);

        // Chủ động gửi apartment_id rỗng -> ngừng toàn bộ liên kết ACTIVE, giữ lịch sử (IsDeleted=false), căn hộ VACANT, xe soft-delete
        $this->actingAs($manager)->putJson("/residents/{$resident->UserId}", [
            'FullName' => 'Nguyễn Văn Rời Hết',
            'apartment_id' => '',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertSame('INACTIVE', $res1->fresh()->Status);
        $this->assertFalse((bool) $res1->fresh()->IsDeleted);
        $this->assertSame('VACANT', $apt1->fresh()->Status);
        $this->assertTrue((bool) $veh1->fresh()->IsDeleted);
        $this->assertSame('INACTIVE', $resident->fresh()->Status);
    }

    public function test_validate_apartment_id_va_khong_tao_trung_ban_ghi_khi_cu_dan_quay_lai_can_ho_cu(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt1, $apt2] = $this->seedTwoApartments();
        $apt2->update(['Status' => 'SUSPENDED']);

        $resident = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'ACTIVE', 'IsDeleted' => false]);

        // Gửi ApartmentId không hợp lệ / không tồn tại / SUSPENDED -> bị chặn 422, không lỗi SQL
        $this->actingAs($manager)->putJson("/residents/{$resident->UserId}", [
            'FullName' => 'Cư Dân Test',
            'apartment_id' => 'abc',
        ])->assertStatus(422)->assertJsonValidationErrors(['ApartmentId']);

        $this->actingAs($manager)->putJson("/residents/{$resident->UserId}", [
            'FullName' => 'Cư Dân Test',
            'apartment_id' => '999999',
        ])->assertStatus(422)->assertJsonValidationErrors(['ApartmentId']);

        $this->actingAs($manager)->putJson("/residents/{$resident->UserId}", [
            'FullName' => 'Cư Dân Test',
            'apartment_id' => (string) $apt2->ApartmentId,
        ])->assertStatus(422)->assertJsonValidationErrors(['ApartmentId']);

        // Gắn căn hộ 1 lần đầu
        $this->actingAs($manager)->putJson("/residents/{$resident->UserId}", [
            'FullName' => 'Cư Dân Test',
            'apartment_id' => (string) $apt1->ApartmentId,
        ])->assertStatus(200)->assertJson(['success' => true]);

        // Rời căn hộ 1
        $this->actingAs($manager)->putJson("/residents/{$resident->UserId}", [
            'FullName' => 'Cư Dân Test',
            'apartment_id' => '',
        ])->assertStatus(200);

        // Khóa tài khoản rồi cho quay lại căn hộ 1 -> tái kích hoạt đúng bản ghi cũ (không tạo trùng), tài khoản vẫn LOCKED
        $resident->update(['Status' => 'LOCKED']);
        $this->actingAs($manager)->putJson("/residents/{$resident->UserId}", [
            'FullName' => 'Cư Dân Test',
            'apartment_id' => (string) $apt1->ApartmentId,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertSame(1, ApartmentResident::where('UserId', $resident->UserId)->where('ApartmentId', $apt1->ApartmentId)->count());
        $this->assertSame('ACTIVE', ApartmentResident::where('UserId', $resident->UserId)->where('ApartmentId', $apt1->ApartmentId)->value('Status'));
        $this->assertSame('LOCKED', $resident->fresh()->Status);
    }
}
