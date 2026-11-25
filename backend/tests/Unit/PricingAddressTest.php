<?php

namespace Tests\Unit;

use App\Enums\PhuongThucThanhToan;
use App\Models\BangGiaDichVu;
use App\Services\BookingAddress;
use App\Services\PaymentSettingsService;
use App\Services\PricingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 08 §1 — PricingService, BookingAddress. */
class PricingAddressTest extends TestCase
{
    use RefreshDatabase;

    private function goi(string $donVi, int $donGia): BangGiaDichVu
    {
        return new BangGiaDichVu(['ten_goi_dich_vu' => 'Gói', 'loai_dich_vu' => 'CHAM_SOC', 'don_vi_tinh' => $donVi, 'don_gia' => $donGia]);
    }

    public function test_theo_gio_2h30_nhan_120000(): void
    {
        $bd = CarbonImmutable::parse('2026-11-20 08:00');
        $gia = app(PricingService::class)->tinh($this->goi('THEO_GIO', 120000), $bd, $bd->addMinutes(150), PhuongThucThanhToan::COC);

        $this->assertSame(2.5, $gia['so_luong_tinh_tien']);
        $this->assertSame(300000, $gia['tong_tien']);
        $this->assertSame(90000, $gia['tien_coc']);
        $this->assertSame(30000, $gia['phi_nen_tang']);
        $this->assertSame(270000, $gia['tien_nguoi_giu_tre_nhan']);
        $this->assertSame('COC', $gia['phuong_thuc_thanh_toan']);
    }

    public function test_theo_buoi_va_theo_ngay_tinh_1_don_vi(): void
    {
        $bd = CarbonImmutable::parse('2026-11-20 08:00');
        foreach (['THEO_BUOI', 'THEO_NGAY'] as $donVi) {
            $gia = app(PricingService::class)->tinh($this->goi($donVi, 200000), $bd, $bd->addHours(5), PhuongThucThanhToan::TOAN_BO);
            $this->assertSame(1.0, $gia['so_luong_tinh_tien']);
            $this->assertSame(200000, $gia['tong_tien']);
        }
    }

    public function test_lam_tron_tung_buoc_va_chenh_lech_thuoc_nguoi_giu_tre(): void
    {
        $bd = CarbonImmutable::parse('2026-11-20 08:00');
        $gia = app(PricingService::class)->tinh($this->goi('THEO_GIO', 133333), $bd, $bd->addMinutes(90), PhuongThucThanhToan::COC);

        $this->assertSame(200000, $gia['tong_tien']);     // 1.5 × 133333 = 199999.5 → 200000
        $this->assertSame(60000, $gia['tien_coc']);
        $this->assertSame($gia['tong_tien'], $gia['phi_nen_tang'] + $gia['tien_nguoi_giu_tre_nhan']);
    }

    public function test_ty_le_coc_ngoai_20_30_bi_tu_choi(): void
    {
        // Giá trị lấy từ PaymentSettingsService (bảng cai_dat_thanh_toan) — giả lập cài đặt sai.
        $settings = $this->createMock(PaymentSettingsService::class);
        $settings->method('hienTai')->willReturn(['deposit_percent' => 40.0]);
        $this->app->instance(PaymentSettingsService::class, $settings);

        $this->expectException(\RuntimeException::class);
        app(PricingService::class)->tyLeCoc();
    }

    public function test_dia_chi_chuan_hoa_va_map_url(): void
    {
        $this->assertSame('12 Trần Thái Tông, Cầu Giấy', BookingAddress::normalize("  12  Trần Thái Tông,\n Cầu Giấy  "));
        $this->assertNull(BookingAddress::normalize("  \t "));
        $this->assertNull(BookingAddress::normalize(null));
        $this->assertSame(255, mb_strlen(BookingAddress::normalize(str_repeat('ă', 300))));
        $this->assertSame(
            'https://www.google.com/maps/search/?api=1&query=12%20Tr%E1%BA%A7n%20Th%C3%A1i%20T%C3%B4ng%20%26%20Co',
            BookingAddress::mapUrl('12 Trần Thái Tông & Co'),
        );
    }
}
