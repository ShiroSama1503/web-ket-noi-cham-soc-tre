<?php

namespace App\Services;

use App\Enums\LoaiGiaoDich;
use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiGiaoDich;
use App\Models\DonDatLich;
use App\Models\GiaoDichThanhToan;
use App\Models\NguoiDung;
use Carbon\CarbonImmutable;

/**
 * GET /caregiver/earnings?month=YYYY-MM (04 §2.10, 09 §3, §6). Số liệu tháng tính từ SỔ GIAO DỊCH theo thời điểm
 * ghi nhận (giờ VN) nên khớp đối soát: thực nhận = GIAI_NGAN + BOI_THUONG_HUY chuyển vào ví người giữ trẻ.
 */
class ThuNhapService
{
    private const DANG_GIU = [TrangThaiDon::CONFIRMED, TrangThaiDon::IN_PROGRESS, TrangThaiDon::WAITING_PARENT_CONFIRMATION, TrangThaiDon::DISPUTED];

    public function tongHop(NguoiDung $nguoiDung, CarbonImmutable $thang): array
    {
        $gt = $nguoiDung->nguoiGiuTre;
        $dau = $thang->startOfMonth();
        $cuoi = $dau->addMonth();
        $trongThang = fn ($q) => $q->where('thoi_diem_thanh_toan', '>=', $dau->utc())->where('thoi_diem_thanh_toan', '<', $cuoi->utc());

        $giaiNgan = GiaoDichThanhToan::query()
            ->where('nguoi_nhan_id', $nguoiDung->id)->where('loai_giao_dich', LoaiGiaoDich::GIAI_NGAN)
            ->where('trang_thai', TrangThaiGiaoDich::SUCCEEDED)->tap($trongThang)
            ->get(['don_dat_lich_id', 'so_tien', 'thoi_diem_thanh_toan']);
        $boiThuong = GiaoDichThanhToan::query()
            ->where('nguoi_nhan_id', $nguoiDung->id)->where('loai_giao_dich', LoaiGiaoDich::BOI_THUONG_HUY)
            ->where('trang_thai', TrangThaiGiaoDich::SUCCEEDED)->tap($trongThang)
            ->get(['so_tien', 'thoi_diem_thanh_toan']);
        // Phí nền tảng trên các ca đã giải ngân trong tháng (không tính phần phí của phí hủy).
        $phi = (int) GiaoDichThanhToan::query()
            ->whereIn('don_dat_lich_id', $giaiNgan->pluck('don_dat_lich_id'))
            ->where('loai_giao_dich', LoaiGiaoDich::PHI_NEN_TANG)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('giao_dich_thanh_toan as b')
                ->whereColumn('b.don_dat_lich_id', 'giao_dich_thanh_toan.don_dat_lich_id')
                ->where('b.loai_giao_dich', LoaiGiaoDich::BOI_THUONG_HUY->value))
            ->sum('so_tien');

        $thucNhanCa = (int) $giaiNgan->sum('so_tien');
        $tienBoiThuong = (int) $boiThuong->sum('so_tien');

        $theoTuan = [];
        foreach ([...$giaiNgan, ...$boiThuong] as $gd) {
            $tuan = BusinessTime::toLocal($gd->thoi_diem_thanh_toan)->startOfWeek()->toDateString();
            $theoTuan[$tuan] = ($theoTuan[$tuan] ?? 0) + $gd->so_tien;
        }
        ksort($theoTuan);

        $cacCa = DonDatLich::query()
            ->where('nguoi_giu_tre_id', $gt->id)
            ->whereIn('trang_thai', [...self::DANG_GIU, TrangThaiDon::COMPLETED])
            ->where('thoi_gian_bat_dau', '>=', $dau->utc())->where('thoi_gian_bat_dau', '<', $cuoi->utc())
            ->with('treNho')
            ->orderByDesc('thoi_gian_bat_dau')
            ->get();

        return [
            'summary' => [
                'so_du_kha_dung' => $nguoiDung->so_du_vi,
                'dang_tam_giu' => (int) DonDatLich::where('nguoi_giu_tre_id', $gt->id)->whereIn('trang_thai', self::DANG_GIU)->sum('tien_nguoi_giu_tre_nhan'),
                'cho_rut' => (int) GiaoDichThanhToan::where('nguoi_nhan_id', $nguoiDung->id)->where('loai_giao_dich', LoaiGiaoDich::RUT_TIEN)
                    ->where('trang_thai', TrangThaiGiaoDich::PENDING)->sum('so_tien'),
                'thang' => [
                    'thang' => $dau->format('Y-m'),
                    'so_ca' => $giaiNgan->count(),
                    'thu_lao_gop' => $thucNhanCa + $phi,
                    'phi_nen_tang' => $phi,
                    'boi_thuong_huy' => $tienBoiThuong,
                    'thuc_nhan' => $thucNhanCa + $tienBoiThuong,
                ],
            ],
            'weekly' => array_map(fn ($tuan, $tien) => ['week_start' => $tuan, 'thuc_nhan' => $tien], array_keys($theoTuan), $theoTuan),
            'transactions' => $cacCa->map(fn (DonDatLich $d) => [
                'booking_id' => $d->id,
                'date' => BusinessTime::toLocal($d->thoi_gian_bat_dau)->toDateString(),
                'ten_tre' => $d->treNho->ho_ten,
                'ten_goi' => $d->ten_goi_dich_vu_snapshot,
                'thu_lao' => $d->tong_tien,
                'phi_nen_tang' => $d->phi_nen_tang,
                'thuc_nhan' => $d->tien_nguoi_giu_tre_nhan,
                'trang_thai' => $d->trang_thai->value,
                'trang_thai_tam_giu' => $d->trang_thai_tam_giu->value,
            ])->values(),
        ];
    }
}
