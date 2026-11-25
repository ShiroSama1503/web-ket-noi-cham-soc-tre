<?php

namespace Tests\Feature\Kyc;

use App\Enums\LoaiGiayTo;
use App\Enums\TrangThaiDuyet;
use App\Enums\TrangThaiKyc;
use App\Filament\Resources\KycDocuments\Pages\ViewKycDocument;
use App\Models\BangCapXacThuc;
use App\Models\NguoiDung;
use App\Models\NguoiGiuTre;
use App\Models\User;
use App\Services\KycService;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KycDocumentResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
    }

    public function test_moderator_duoc_xem_ho_so_kyc_qua_url_ky_ma_khong_lo_duong_dan_file(): void
    {
        $caregiver = NguoiDung::factory()->nguoiGiuTre()->create()->nguoiGiuTre;
        $caregiver->forceFill(['trang_thai_kyc' => TrangThaiKyc::PENDING])->save();
        $document = $this->document($caregiver, LoaiGiayTo::CCCD_MAT_TRUOC);
        $admin = User::factory()->create(['role' => 'MODERATOR']);

        $this->actingAs($admin)
            ->get("/admin/kyc-documents/{$document->id}")
            ->assertOk()
            ->assertSee($caregiver->nguoiDung->ho_ten)
            ->assertSee('Duyệt giấy tờ này')
            ->assertSee('Từ chối giấy tờ này')
            ->assertSee('Phê duyệt tất cả')
            ->assertSee('/api/files/private/kyc/')
            ->assertSee('signature=')
            ->assertDontSee('/storage/kyc/');
    }

    public function test_finance_khong_duoc_truy_cap_ho_so_kyc(): void
    {
        $caregiver = NguoiDung::factory()->nguoiGiuTre()->create()->nguoiGiuTre;
        $document = $this->document($caregiver, LoaiGiayTo::CCCD_MAT_TRUOC);

        $this->actingAs(User::factory()->create(['role' => 'FINANCE']))
            ->get("/admin/kyc-documents/{$document->id}")
            ->assertForbidden();
    }

    public function test_tai_nguyen_kyc_hien_danh_sach_cho_duyet(): void
    {
        $caregiver = NguoiDung::factory()->nguoiGiuTre()->create()->nguoiGiuTre;
        $document = $this->document($caregiver, LoaiGiayTo::CCCD_MAT_SAU);

        $this->actingAs(User::factory()->create(['role' => 'ADMIN']))
            ->get('/admin/kyc-documents')
            ->assertOk()
            ->assertSee($document->ten_giay_to)
            ->assertSee('Chờ duyệt');
    }

    public function test_duyet_tat_ca_tren_trang_ho_so_dung_kyc_service(): void
    {
        $caregiver = NguoiDung::factory()->nguoiGiuTre()->create()->nguoiGiuTre;
        $caregiver->forceFill(['trang_thai_kyc' => TrangThaiKyc::PENDING])->save();
        $front = $this->document($caregiver, LoaiGiayTo::CCCD_MAT_TRUOC);
        $back = $this->document($caregiver, LoaiGiayTo::CCCD_MAT_SAU);
        $admin = User::factory()->create(['role' => 'MODERATOR']);
        $this->actingAs($admin);

        Livewire::test(ViewKycDocument::class, ['record' => $front->id])
            ->callAction('approveAll');

        $this->assertDatabaseHas('bang_cap_xac_thuc', [
            'id' => $front->id,
            'trang_thai_duyet' => TrangThaiDuyet::APPROVED->value,
            'admin_duyet_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('bang_cap_xac_thuc', [
            'id' => $back->id,
            'trang_thai_duyet' => TrangThaiDuyet::APPROVED->value,
            'admin_duyet_id' => $admin->id,
        ]);
        $this->assertSame(TrangThaiKyc::VERIFIED, $caregiver->fresh()->trang_thai_kyc);
    }

    public function test_ho_so_da_duyet_trong_phien_khac_hien_thong_bao_xung_dot(): void
    {
        $caregiver = NguoiDung::factory()->nguoiGiuTre()->create()->nguoiGiuTre;
        $document = $this->document($caregiver, LoaiGiayTo::CCCD_MAT_TRUOC);
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $moderator = User::factory()->create(['role' => 'MODERATOR']);
        $page = Livewire::actingAs($moderator)->test(ViewKycDocument::class, ['record' => $document->id]);

        app(KycService::class)->duyet($document, $admin);
        $page->callAction('approve');

        Notification::assertNotified('Hồ sơ này đã được xử lý trước đó.');
        $this->assertDatabaseHas('bang_cap_xac_thuc', [
            'id' => $document->id,
            'trang_thai_duyet' => TrangThaiDuyet::APPROVED->value,
            'admin_duyet_id' => $admin->id,
        ]);
    }

    public function test_admin_huy_xac_minh_tu_trang_ho_so_kyc(): void
    {
        $caregiver = NguoiDung::factory()->nguoiGiuTre()->create()->nguoiGiuTre;
        $caregiver->forceFill(['trang_thai_kyc' => TrangThaiKyc::VERIFIED])->save();
        $document = $this->document($caregiver, LoaiGiayTo::CCCD_MAT_TRUOC, TrangThaiDuyet::APPROVED);
        $this->document($caregiver, LoaiGiayTo::CCCD_MAT_SAU, TrangThaiDuyet::APPROVED);
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $this->actingAs($admin);

        Livewire::test(ViewKycDocument::class, ['record' => $document->id])
            ->callAction('revokeVerification', [
                'ly_do_huy_xac_minh' => 'Phát hiện hồ sơ không khớp.',
            ]);

        $this->assertSame(TrangThaiKyc::REJECTED, $caregiver->fresh()->trang_thai_kyc);
        $this->assertSame('Phát hiện hồ sơ không khớp.', $caregiver->fresh()->ly_do_huy_xac_minh);
        $this->assertSame($admin->id, $caregiver->fresh()->admin_huy_xac_minh_id);
        $this->assertSame(TrangThaiDuyet::APPROVED, $document->fresh()->trang_thai_duyet);
    }

    private function document(
        NguoiGiuTre $caregiver,
        LoaiGiayTo $type,
        TrangThaiDuyet $status = TrangThaiDuyet::PENDING,
    ): BangCapXacThuc {
        $document = $caregiver->bangCap()->create([
            'loai_giay_to' => $type,
            'ten_giay_to' => strtolower($type->value).'.png',
            'duong_dan_storage' => "kyc/{$caregiver->id}/private-{$type->value}.png",
        ]);

        if ($status !== TrangThaiDuyet::PENDING) {
            $document->forceFill(['trang_thai_duyet' => $status])->save();
        }

        return $document;
    }
}
