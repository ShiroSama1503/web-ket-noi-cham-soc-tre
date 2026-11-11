<?php

namespace App\Services;

use App\Enums\LoaiTacNhan;
use App\Enums\TrangThaiDon;
use App\Models\DonDatLich;
use App\Models\LichSuTrangThaiDon;

/**
 * Ghi chuyển trạng thái đơn + lich_su_trang_thai_don (02 §5.15). Không phụ thuộc service nào khác
 * để mọi service (trạng thái, thanh toán, hủy, giải ngân) cùng dùng mà không bị phụ thuộc vòng.
 * Gọi bên trong DB::transaction, với đơn đã lockForUpdate.
 */
class BookingHistory
{
    public function chuyen(
        DonDatLich $don,
        TrangThaiDon $moi,
        LoaiTacNhan $tacNhan,
        ?int $nguoiDungId = null,
        ?int $adminId = null,
        ?string $lyDo = null,
        array $capNhatThem = [],
    ): DonDatLich {
        $cu = $don->trang_thai;

        $don->forceFill(['trang_thai' => $moi] + $capNhatThem)->save();

        LichSuTrangThaiDon::create([
            'don_dat_lich_id' => $don->id,
            'trang_thai_cu' => $cu,
            'trang_thai_moi' => $moi,
            'loai_tac_nhan' => $tacNhan,
            'nguoi_dung_id' => $tacNhan === LoaiTacNhan::USER ? $nguoiDungId : null,
            'admin_id' => $tacNhan === LoaiTacNhan::ADMIN ? $adminId : null,
            'ly_do' => $lyDo,
        ]);

        return $don;
    }

    /** null → PENDING (03 §8.5 bước 2). */
    public function taoMoi(DonDatLich $don, int $nguoiDungId): void
    {
        LichSuTrangThaiDon::create([
            'don_dat_lich_id' => $don->id,
            'trang_thai_cu' => null,
            'trang_thai_moi' => TrangThaiDon::PENDING,
            'loai_tac_nhan' => LoaiTacNhan::USER,
            'nguoi_dung_id' => $nguoiDungId,
            'ly_do' => 'Phụ huynh tạo yêu cầu đặt lịch.',
        ]);
    }

    /** Khóa đơn để xử lý (kèm 2 bên). */
    public static function khoa(DonDatLich|int $don): DonDatLich
    {
        return DonDatLich::whereKey($don instanceof DonDatLich ? $don->id : $don)
            ->lockForUpdate()
            ->with(['phuHuynh', 'nguoiGiuTre'])
            ->firstOrFail();
    }
}
