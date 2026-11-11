<?php

namespace App\Http\Resources;

use App\Enums\PhuongThucThanhToan;
use App\Enums\TrangThaiDon;
use App\Models\DonDatLich;
use App\Models\LichSuTrangThaiDon;
use App\Models\NguoiDung;
use App\Services\BookingStatusService;
use App\Services\BusinessTime;
use App\Services\TreNhoService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Đối tượng `booking` (04 §2.6) — ẩn dữ liệu theo NGƯỜI XEM và TRẠNG THÁI:
 * - GT không thấy SĐT phụ huynh, dị ứng/lưu ý y tế của bé khi đơn còn PENDING (03 §3.5, §8.7).
 * - PH chỉ thấy SĐT người giữ trẻ từ CONFIRMED.
 * - phi_nen_tang / tien_nguoi_giu_tre_nhan chỉ trả cho người giữ trẻ.
 * Cần eager load: phuHuynh.nguoiDung, nguoiGiuTre.nguoiDung, treNho, lichDinhKy.
 *
 * @property DonDatLich $resource
 */
class DonDatLichResource extends JsonResource
{
    /** GT được xem dữ liệu nhạy cảm của bé & SĐT phụ huynh (03 §3.5). */
    public const GT_XEM_NHAY_CAM = [
        TrangThaiDon::ACCEPTED, TrangThaiDon::CONFIRMED, TrangThaiDon::IN_PROGRESS,
        TrangThaiDon::WAITING_PARENT_CONFIRMATION, TrangThaiDon::DISPUTED, TrangThaiDon::COMPLETED,
    ];

    /** PH được xem SĐT người giữ trẻ từ CONFIRMED (04 §2.6). */
    public const PH_XEM_SDT = [
        TrangThaiDon::CONFIRMED, TrangThaiDon::IN_PROGRESS, TrangThaiDon::WAITING_PARENT_CONFIRMATION,
        TrangThaiDon::DISPUTED, TrangThaiDon::COMPLETED,
    ];

    public function __construct(DonDatLich $resource, private readonly NguoiDung $nguoiXem, private readonly bool $chiTiet = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $don = $this->resource;
        $laGt = $this->nguoiXem->laNguoiGiuTre();
        $gtXemNhayCam = $laGt && in_array($don->trang_thai, self::GT_XEM_NHAY_CAM, true);
        $phXemSdt = ! $laGt && in_array($don->trang_thai, self::PH_XEM_SDT, true);
        $tre = $don->treNho;
        $anhGt = $don->nguoiGiuTre->anh_dai_dien;

        $duLieu = [
            'id' => $don->id,
            'trang_thai' => $don->trang_thai->value,
            'thoi_gian_bat_dau' => BusinessTime::toIso($don->thoi_gian_bat_dau),
            'thoi_gian_ket_thuc' => BusinessTime::toIso($don->thoi_gian_ket_thuc),
            'dia_chi_cham_soc' => $don->dia_chi_cham_soc,
            'ghi_chu_yeu_cau' => $don->ghi_chu_yeu_cau,
            'ly_do_tu_choi' => $don->ly_do_tu_choi,
            'ly_do_huy' => $don->ly_do_huy,
            'ten_goi_dich_vu_snapshot' => $don->ten_goi_dich_vu_snapshot,
            'loai_dich_vu_snapshot' => $don->loai_dich_vu_snapshot->value,
            'don_vi_tinh_snapshot' => $don->don_vi_tinh_snapshot->value,
            'don_gia_snapshot' => $don->don_gia_snapshot,
            'so_luong_tinh_tien' => $don->so_luong_tinh_tien,
            'tong_tien' => $don->tong_tien,
            'ty_le_coc' => $don->ty_le_coc,
            'tien_coc' => $don->tien_coc,
            'phuong_thuc_thanh_toan' => $don->phuong_thuc_thanh_toan->value,
            'trang_thai_tam_giu' => $don->trang_thai_tam_giu->value,
            'so_tien_da_tra' => $don->so_tien_da_tra,
            'khoan_can_tra' => self::khoanCanTra($don),
            'han_phan_hoi' => BusinessTime::toIso($don->han_phan_hoi),
            'han_khieu_nai' => $don->trang_thai === TrangThaiDon::WAITING_PARENT_CONFIRMATION && $don->thoi_diem_ket_thuc_thuc_te
                ? BusinessTime::toIso($don->thoi_diem_ket_thuc_thuc_te->copy()->addHours((int) config('carenest.escrow.complaint_hours', 24)))
                : null,
            'phi_huy' => $don->phi_huy,
            'so_tien_hoan' => $don->so_tien_hoan,
            'ben_huy' => $don->ben_huy?->value,
            // Khiếu nại gần nhất của đơn — để 2 bên mở GET /disputes/{id} và phản hồi.
            'khieu_nai_id' => $don->khieuNai->max('id'),
            'phu_huynh' => [
                'ten' => $don->phuHuynh->nguoiDung->ho_ten,
                'so_dien_thoai' => ! $laGt || $gtXemNhayCam ? $don->phuHuynh->nguoiDung->so_dien_thoai : null,
            ],
            'nguoi_giu_tre' => [
                'id' => $don->nguoiGiuTre->id,
                'ten' => $don->nguoiGiuTre->nguoiDung->ho_ten,
                'so_dien_thoai' => $laGt || $phXemSdt ? $don->nguoiGiuTre->nguoiDung->so_dien_thoai : null,
                'anh_dai_dien_url' => $anhGt ? Storage::disk('public')->url($anhGt) : null,
            ],
            'tre' => [
                'id' => $tre->id,
                'ho_ten' => $tre->ho_ten,
                'tuoi_hien_thi' => TreNhoService::tuoiHienThi($tre->ngay_sinh),
                'gioi_tinh' => $tre->gioi_tinh?->value,
                'di_ung' => ! $laGt || $gtXemNhayCam ? $tre->di_ung : null,
                'luu_y_dac_biet' => ! $laGt || $gtXemNhayCam ? $tre->luu_y_dac_biet : null,
            ],
            'lich_dinh_ky' => $don->lichDinhKy ? [
                'id' => $don->lichDinhKy->id,
                'so_thu_tu_buoi' => $don->so_thu_tu_buoi,
                'tong_so_buoi' => $don->lichDinhKy->tong_so_buoi,
                'trang_thai' => $don->lichDinhKy->trang_thai->value,
                'dot_thanh_toan' => $don->dot_thanh_toan,
            ] : null,
            'created_at' => BusinessTime::toIso($don->created_at),
        ];

        if ($laGt) {
            $duLieu['ty_le_phi_nen_tang'] = $don->ty_le_phi_nen_tang;
            $duLieu['phi_nen_tang'] = $don->phi_nen_tang;
            $duLieu['tien_nguoi_giu_tre_nhan'] = $don->tien_nguoi_giu_tre_nhan;
        }

        if ($this->chiTiet) {
            $duLieu['history'] = $don->lichSuTrangThai->map(fn (LichSuTrangThaiDon $l) => [
                'trang_thai_cu' => $l->trang_thai_cu?->value,
                'trang_thai_moi' => $l->trang_thai_moi->value,
                'loai_tac_nhan' => $l->loai_tac_nhan->value,
                'ly_do' => $l->ly_do,
                'created_at' => BusinessTime::toIso($l->created_at),
            ])->values();
        }

        // Có cả trong danh sách để giao diện không phải gọi chi tiết từng đơn chỉ để biết nút nào được bấm.
        $duLieu['can'] = app(BookingStatusService::class)->hanhDongDuocPhep($don, $this->nguoiXem);

        return $duLieu;
    }

    /**
     * Khoản phụ huynh cần trả tiếp theo (đơn lẻ). Buổi của chuỗi trả theo đợt ở /recurring-bookings.
     *
     * @return array{loai:string, so_tien:int, han:?string, noi_dung_chuyen_khoan:string}|null
     */
    public static function khoanCanTra(DonDatLich $don): ?array
    {
        if ($don->lich_dinh_ky_id !== null) {
            return null;
        }

        $coc = $don->phuong_thuc_thanh_toan === PhuongThucThanhToan::COC;

        return match (true) {
            $don->trang_thai === TrangThaiDon::ACCEPTED && $coc => [
                'loai' => 'COC', 'so_tien' => max(0, $don->tien_coc - $don->so_tien_da_tra),
                'han' => BusinessTime::toIso($don->han_thanh_toan_coc), 'noi_dung_chuyen_khoan' => "COC {$don->id}",
            ],
            $don->trang_thai === TrangThaiDon::ACCEPTED => [
                'loai' => 'TOAN_BO', 'so_tien' => max(0, $don->tong_tien - $don->so_tien_da_tra),
                'han' => BusinessTime::toIso($don->han_thanh_toan_coc), 'noi_dung_chuyen_khoan' => "TT {$don->id}",
            ],
            $don->trang_thai === TrangThaiDon::CONFIRMED && $coc && $don->so_tien_da_tra < $don->tong_tien => [
                'loai' => 'CON_LAI', 'so_tien' => $don->tong_tien - $don->so_tien_da_tra,
                'han' => BusinessTime::toIso($don->han_thanh_toan_con_lai), 'noi_dung_chuyen_khoan' => "CL {$don->id}",
            ],
            default => null,
        };
    }
}
