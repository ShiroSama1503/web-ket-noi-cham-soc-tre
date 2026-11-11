<?php

namespace App\Http\Resources;

use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiLichDinhKy;
use App\Models\DonDatLich;
use App\Models\LichDinhKy;
use App\Models\NguoiDung;
use App\Services\BusinessTime;
use App\Services\WorkScheduleService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Chuỗi định kỳ (04 §2.6 /recurring-bookings). Cần eager load: buoi, bangGiaDichVu, treNho,
 * phuHuynh.nguoiDung, nguoiGiuTre.nguoiDung. Chi tiết thêm `buoi[]` và `dot_thanh_toan[]`.
 *
 * @property LichDinhKy $resource
 */
class LichDinhKyResource extends JsonResource
{
    private const DA_KET_THUC = [TrangThaiDon::CANCELLED, TrangThaiDon::REJECTED];

    public function __construct(LichDinhKy $resource, private readonly NguoiDung $nguoiXem, private readonly bool $chiTiet = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $chuoi = $this->resource;
        $laGt = $this->nguoiXem->laNguoiGiuTre();
        $doiPhuong = $laGt ? $chuoi->phuHuynh : $chuoi->nguoiGiuTre;
        $anh = $doiPhuong->anh_dai_dien;
        $dot = $this->dotThanhToan();

        $duLieu = [
            'id' => $chuoi->id,
            'ma' => "DK{$chuoi->id}",
            'goi' => ['id' => $chuoi->bang_gia_dich_vu_id, 'ten_goi_dich_vu' => $chuoi->bangGiaDichVu->ten_goi_dich_vu],
            'thu_trong_tuan' => $chuoi->thu_trong_tuan,
            'thu_text' => WorkScheduleService::TEN_THU[$chuoi->thu_trong_tuan],
            'gio' => substr($chuoi->gio_bat_dau, 0, 5).'–'.substr($chuoi->gio_ket_thuc, 0, 5),
            'ngay_bat_dau' => $chuoi->ngay_bat_dau->toDateString(),
            'so_tuan' => $chuoi->so_tuan,
            'tong_so_buoi' => $chuoi->tong_so_buoi,
            'so_buoi_hoan_thanh' => $chuoi->buoi->where('trang_thai', TrangThaiDon::COMPLETED)->count(),
            'trang_thai' => $chuoi->trang_thai->value,
            'ly_do' => $chuoi->ly_do,
            'tre' => ['id' => $chuoi->treNho->id, 'ho_ten' => $chuoi->treNho->ho_ten],
            'doi_phuong' => [
                'ten' => $doiPhuong->nguoiDung->ho_ten,
                'anh_dai_dien_url' => $anh ? Storage::disk('public')->url($anh) : null,
            ],
            'dot_thanh_toan_hien_tai' => collect($dot)->firstWhere('trang_thai', 'CHO_THANH_TOAN')['dot'] ?? null,
            'tong_tien_chuoi' => $chuoi->buoi->reject(fn (DonDatLich $b) => in_array($b->trang_thai, self::DA_KET_THUC, true))->sum('tong_tien'),
        ];

        if ($this->chiTiet) {
            $duLieu['buoi'] = $chuoi->buoi->map(fn (DonDatLich $b) => [
                'id' => $b->id,
                'so_thu_tu_buoi' => $b->so_thu_tu_buoi,
                'dot_thanh_toan' => $b->dot_thanh_toan,
                'trang_thai' => $b->trang_thai->value,
                'thoi_gian_bat_dau' => BusinessTime::toIso($b->thoi_gian_bat_dau),
                'thoi_gian_ket_thuc' => BusinessTime::toIso($b->thoi_gian_ket_thuc),
                'tong_tien' => $b->tong_tien,
                'so_tien_da_tra' => $b->so_tien_da_tra,
                'trang_thai_tam_giu' => $b->trang_thai_tam_giu->value,
                'ly_do_tu_choi' => $b->ly_do_tu_choi,
                'ly_do_huy' => $b->ly_do_huy,
                ...($laGt ? ['tien_nguoi_giu_tre_nhan' => $b->tien_nguoi_giu_tre_nhan] : []),
            ])->values();
            $duLieu['dot_thanh_toan'] = $dot;
        }

        return $duLieu;
    }

    /**
     * Đợt thanh toán (09 §7): số tiền = Σ tong_tien các buổi chưa hủy/từ chối của đợt.
     * trang_thai: CHUA_TAO (chuỗi chưa được nhận) · CHO_THANH_TOAN · DA_THANH_TOAN · DA_HUY.
     */
    private function dotThanhToan(): array
    {
        $chuoi = $this->resource;

        return $chuoi->buoi->groupBy('dot_thanh_toan')->sortKeys()->map(function ($cacBuoi, $dot) use ($chuoi) {
            $conHieuLuc = $cacBuoi->reject(fn (DonDatLich $b) => in_array($b->trang_thai, self::DA_KET_THUC, true));
            $soTien = $conHieuLuc->sum('tong_tien');
            $daTra = $conHieuLuc->sum('so_tien_da_tra');

            $trangThai = match (true) {
                $conHieuLuc->isEmpty() => 'DA_HUY',
                $chuoi->trang_thai === TrangThaiLichDinhKy::CHO_XAC_NHAN => 'CHUA_TAO',
                $daTra >= $soTien => 'DA_THANH_TOAN',
                default => 'CHO_THANH_TOAN',
            };

            $han = $conHieuLuc->pluck('han_thanh_toan_coc')->filter()->min();

            return [
                'dot' => (int) $dot,
                'so_buoi' => $conHieuLuc->count(),
                'so_tien' => $soTien,
                'da_tra' => $daTra,
                'han' => BusinessTime::toIso($han),
                'trang_thai' => $trangThai,
                'noi_dung_chuyen_khoan' => "DK{$chuoi->id} D{$dot}",
            ];
        })->values()->all();
    }
}
