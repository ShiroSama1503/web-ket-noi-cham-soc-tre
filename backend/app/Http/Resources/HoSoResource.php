<?php

namespace App\Http\Resources;

use App\Enums\TrangThaiDon;
use App\Models\NguoiGiuTre;
use App\Models\PhuHuynh;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * `profile` trong GET /auth/profile (04 §2.3) — theo vai trò.
 * Không trả số tài khoản ngân hàng (chỉ 4 số cuối khi cần, ở API ví).
 *
 * @property PhuHuynh|NguoiGiuTre $resource
 */
class HoSoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $hoSo = $this->resource;

        $chung = [
            'id' => $hoSo->id,
            'tinh_thanh_id' => $hoSo->tinh_thanh_id,
            'phuong_xa_id' => $hoSo->phuong_xa_id,
            'ten_tinh_thanh' => $hoSo->tinhThanh?->ten,
            'ten_phuong_xa' => $hoSo->phuongXa?->ten,
        ];

        if ($hoSo instanceof PhuHuynh) {
            return $chung + [
                'dia_chi_chi_tiet' => $hoSo->dia_chi_chi_tiet,
            ];
        }

        return $chung + [
            'gioi_thieu' => $hoSo->gioi_thieu,
            'kinh_nghiem_nam' => $hoSo->kinh_nghiem_nam,
            'dia_chi_lam_viec' => $hoSo->dia_chi_lam_viec,
            'trang_thai_kyc' => $hoSo->trang_thai_kyc->value,
            'diem_danh_gia_tb' => $hoSo->diem_danh_gia_tb,
            'so_luot_danh_gia' => $hoSo->so_luot_danh_gia,
            // [SỬA] bản cũ luôn = 0 vì API không trả.
            'so_ca_hoan_thanh' => $hoSo->donDatLich()->where('trang_thai', TrangThaiDon::COMPLETED)->count(),
            'gia_thap_nhat' => $hoSo->bangGia()->dangHoatDong()->min('don_gia') !== null
                ? (int) $hoSo->bangGia()->dangHoatDong()->min('don_gia')
                : null,
            'trang_thai_nhan_viec' => $hoSo->trang_thai_nhan_viec->value,
            'tam_ngung_den' => $hoSo->tam_ngung_den?->toDateString(),
        ];
    }
}
