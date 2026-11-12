<?php

namespace Tests\Feature;

use App\Enums\PhuongThucThanhToan;
use App\Filament\Resources\PaymentSettings\Pages\EditPaymentSettings;
use App\Filament\Resources\PaymentSettings\Widgets\PaymentSettingsHistory;
use App\Models\CaiDatThanhToan;
use App\Models\LichSuCaiDatThanhToan;
use App\Models\User;
use App\Services\CancellationService;
use App\Services\PricingService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\TaoDuLieuMau;
use Tests\TestCase;

class PaymentSettingsResourceTest extends TestCase
{
    use RefreshDatabase;
    use TaoDuLieuMau;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
    }

    public function test_chi_super_admin_duoc_xem_va_sua_cai_dat_thanh_toan(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'SUPER_ADMIN']))
            ->get('/admin/payment-settings')
            ->assertOk()
            ->assertSee('Phí nền tảng');
        $this->get('/admin/payment-settings/1/edit')
            ->assertOk()
            ->assertSee('Thời gian khiếu nại');

        $this->actingAs(User::factory()->create(['role' => 'ADMIN']))
            ->get('/admin/payment-settings')
            ->assertForbidden();
    }

    public function test_cai_dat_duoc_luu_va_ap_dung_vao_gia_va_phi_huy(): void
    {
        $settings = CaiDatThanhToan::findOrFail(1);
        $settings->update([
            'ty_le_coc' => 25,
            'ty_le_phi_nen_tang' => 12.5,
            'gio_mien_phi_huy' => 12,
            'gio_huy_muon' => 4,
            'gio_khieu_nai' => 36,
            'ty_le_phi_huy_muon' => 20,
            'ty_le_phi_huy_sat_gio' => 35,
        ]);

        $pricing = app(PricingService::class);
        $this->assertSame(25.0, $pricing->tyLeCoc());
        $this->assertSame(12.5, $pricing->tyLePhiNenTang());

        $parent = $this->phuHuynh();
        $caregiverUser = $this->nguoiGiuTre();
        $price = $pricing->tinh(
            $this->goiGia($caregiverUser->nguoiGiuTre),
            now(),
            now()->addHours(2),
            PhuongThucThanhToan::COC,
        );
        $this->assertSame(12, $price['gio_mien_phi_huy_snapshot']);
        $this->assertSame(36, $price['gio_khieu_nai_snapshot']);

        $child = $parent->phuHuynh->treNho()->create([
            'ho_ten' => 'Bé Mai',
            'ngay_sinh' => '2021-01-01',
        ]);
        $booking = $this->donDatLich($child, $caregiverUser->nguoiGiuTre, 'ACCEPTED');
        $booking->forceFill([
            'thoi_gian_bat_dau' => now()->addHours(10),
            'so_tien_da_tra' => 100000,
            'gio_mien_phi_huy_snapshot' => $price['gio_mien_phi_huy_snapshot'],
            'gio_huy_muon_snapshot' => $price['gio_huy_muon_snapshot'],
            'ty_le_phi_huy_muon_snapshot' => $price['ty_le_phi_huy_muon_snapshot'],
            'ty_le_phi_huy_sat_gio_snapshot' => $price['ty_le_phi_huy_sat_gio_snapshot'],
            'gio_khieu_nai_snapshot' => $price['gio_khieu_nai_snapshot'],
        ])->save();
        $settings->update([
            'gio_mien_phi_huy' => 24,
            'ty_le_phi_huy_muon' => 10,
        ]);

        $cancellation = app(CancellationService::class)->tinhPhi($booking->fresh());
        $this->assertSame('C', $cancellation['bac']);
        $this->assertSame(20.0, $cancellation['phan_tram']);
        $this->assertSame(48000, $cancellation['phi_huy']);
    }

    public function test_luu_cai_dat_ghi_lich_su_khi_co_thay_doi(): void
    {
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);
        $this->actingAs($admin);
        $truoc = LichSuCaiDatThanhToan::count();

        Livewire::test(EditPaymentSettings::class, ['record' => 1])
            ->fillForm(['ty_le_phi_nen_tang' => 12])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($truoc + 1, LichSuCaiDatThanhToan::count());
        $moi = LichSuCaiDatThanhToan::latest('id')->first();
        $this->assertSame($admin->id, $moi->admin_id);
        $this->assertSame(12.0, $moi->ty_le_phi_nen_tang);

        // Lưu lại mà không đổi gì → không thêm dòng lịch sử.
        Livewire::test(EditPaymentSettings::class, ['record' => 1])->call('save')->assertHasNoFormErrors();
        $this->assertSame($truoc + 1, LichSuCaiDatThanhToan::count());

        Livewire::test(PaymentSettingsHistory::class)->loadTable()
            ->assertSee('Lịch sử thay đổi')
            ->assertCanSeeTableRecords([$moi]);
    }
}
