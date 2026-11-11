<?php

namespace App\Services;

use App\Enums\DonViTinh;
use App\Enums\PhuongThucThanhToan;
use App\Models\BangGiaDichVu;
use DateTimeInterface;
use RuntimeException;

/**
 * Tính tiền MỘT buổi (03 §8.4, 09 §6.1). Số nguyên VND, round() ở từng bước;
 * phần chênh do làm tròn thuộc về người giữ trẻ (09 §1.7).
 */
class PricingService
{
    /**
     * @return array{ten_goi_dich_vu_snapshot:string, loai_dich_vu_snapshot:string, don_vi_tinh_snapshot:string,
     *               don_gia_snapshot:int, so_luong_tinh_tien:float, tong_tien:int, ty_le_coc:float, tien_coc:int,
     *               phuong_thuc_thanh_toan:string, ty_le_phi_nen_tang:float, phi_nen_tang:int, tien_nguoi_giu_tre_nhan:int}
     */
    public function tinh(BangGiaDichVu $goi, DateTimeInterface $batDau, DateTimeInterface $ketThuc, PhuongThucThanhToan $phuongThuc): array
    {
        $soPhut = (int) round(($ketThuc->getTimestamp() - $batDau->getTimestamp()) / 60);

        $soLuong = $goi->don_vi_tinh === DonViTinh::THEO_GIO ? round($soPhut / 60, 2) : 1.0;
        $tongTien = (int) round($soLuong * $goi->don_gia);

        $tyLeCoc = $this->tyLeCoc();
        $tyLePhi = $this->tyLePhiNenTang();
        $phiNenTang = (int) round($tongTien * $tyLePhi / 100);

        return [
            'ten_goi_dich_vu_snapshot' => $goi->ten_goi_dich_vu,
            'loai_dich_vu_snapshot' => $goi->loai_dich_vu->value,
            'don_vi_tinh_snapshot' => $goi->don_vi_tinh->value,
            'don_gia_snapshot' => $goi->don_gia,
            'so_luong_tinh_tien' => $soLuong,
            'tong_tien' => $tongTien,
            'ty_le_coc' => $tyLeCoc,
            'tien_coc' => (int) round($tongTien * $tyLeCoc / 100),
            'phuong_thuc_thanh_toan' => $phuongThuc->value,
            'ty_le_phi_nen_tang' => $tyLePhi,
            'phi_nen_tang' => $phiNenTang,
            'tien_nguoi_giu_tre_nhan' => $tongTien - $phiNenTang,
        ];
    }

    /** BOOKING_DEPOSIT_PERCENT, bắt buộc trong 20–30 (03 §8.4). */
    public function tyLeCoc(): float
    {
        $tyLe = (float) config('carenest.booking.deposit_percent', 30);

        if ($tyLe < 20 || $tyLe > 30) {
            throw new RuntimeException('BOOKING_DEPOSIT_PERCENT phải nằm trong khoảng 20–30.');
        }

        return $tyLe;
    }

    /** PLATFORM_FEE_PERCENT, snapshot vào đơn khi tạo (09 §6.1). CHECK DB: 0–30. */
    public function tyLePhiNenTang(): float
    {
        $tyLe = (float) config('carenest.escrow.platform_fee_percent', 10);

        if ($tyLe < 0 || $tyLe > 30) {
            throw new RuntimeException('PLATFORM_FEE_PERCENT phải nằm trong khoảng 0–30.');
        }

        return $tyLe;
    }
}
