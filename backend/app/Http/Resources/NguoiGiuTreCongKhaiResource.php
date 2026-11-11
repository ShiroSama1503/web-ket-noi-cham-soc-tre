<?php

namespace App\Http\Resources;

use App\Models\BangGiaDichVu;
use App\Models\KyNangNguoiGiuTre;
use App\Models\NguoiGiuTre;
use App\Services\CaregiverSearchService;
use App\Services\WorkScheduleService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Thẻ người giữ trẻ công khai (04 §2.5) — KHÔNG có email, SĐT, ngân hàng, giấy tờ KYC.
 * Cần eager load: nguoiDung, tinhThanh, phuongXa, lichLamViec, kyNang.danhMuc, bangGia.
 *
 * @property NguoiGiuTre $resource
 */
class NguoiGiuTreCongKhaiResource extends JsonResource
{
    public function __construct(NguoiGiuTre $resource, private readonly ?array $scheduleMatch = null)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $gt = $this->resource;
        $lich = app(WorkScheduleService::class);
        $anh = $gt->anh_dai_dien;

        return array_filter([
            'id' => $gt->id,
            'ho_ten' => $gt->nguoiDung->ho_ten,
            'anh_dai_dien_url' => $anh ? Storage::disk('public')->url($anh) : null,
            'gioi_thieu' => $gt->gioi_thieu,
            'kinh_nghiem_nam' => $gt->kinh_nghiem_nam,
            'dia_chi_lam_viec' => $gt->dia_chi_lam_viec,
            'ten_tinh_thanh' => $gt->tinhThanh?->ten,
            'ten_phuong_xa' => $gt->phuongXa?->ten,
            'diem_danh_gia_tb' => $gt->diem_danh_gia_tb,
            'so_luot_danh_gia' => $gt->so_luot_danh_gia,
            'trang_thai_kyc' => $gt->trang_thai_kyc->value,
            'hourly_rate' => app(CaregiverSearchService::class)->giaThapNhat($gt),
            'trang_thai_nhan_viec' => $gt->trang_thai_nhan_viec->value,
            'tam_ngung_den' => $gt->tam_ngung_den?->toDateString(),
            'schedule_chips' => $lich->tomTat($lich->khungTheoThu($gt))['chips'],
            'skills' => $gt->kyNang
                ->filter(fn (KyNangNguoiGiuTre $k) => $k->danhMuc->dang_hoat_dong)
                ->map(fn (KyNangNguoiGiuTre $k) => [
                    'skill_id' => $k->danh_muc_ky_nang_id,
                    'ten' => $k->danhMuc->ten,
                    'nhom_ky_nang' => $k->danhMuc->nhom_ky_nang->value,
                    'muc_do' => $k->muc_do?->value,
                ])->values(),
            'pricing_packages' => self::goiDangHoatDong($gt),
            'schedule_match' => $this->scheduleMatch,
        ], fn ($v, $k) => $k !== 'schedule_match' || $v !== null, ARRAY_FILTER_USE_BOTH);
    }

    public static function goiDangHoatDong(NguoiGiuTre $gt): array
    {
        return $gt->bangGia
            ->where('dang_hoat_dong', true)
            ->sortBy('don_gia')
            ->map(fn (BangGiaDichVu $g) => [
                'id' => $g->id,
                'ten_goi_dich_vu' => $g->ten_goi_dich_vu,
                'loai_dich_vu' => $g->loai_dich_vu->value,
                'don_vi_tinh' => $g->don_vi_tinh->value,
                'don_gia' => $g->don_gia,
                'mo_ta' => $g->mo_ta,
            ])
            ->values()
            ->all();
    }
}
