<?php

namespace App\Services;

use App\Enums\LoaiTacNhan;
use App\Enums\TrangThaiDon;
use App\Models\DonDatLich;
use App\Models\LichSuTrangThaiDon;

/**
 * Chuyển trạng thái đơn (03 §8.6). Mọi lần đổi don_dat_lich.trang_thai PHẢI đi qua đây để
 * ghi lich_su_trang_thai_don trong cùng transaction (02 §5.15).
 *
 * Tuần 2 mới có phần dùng chung (ghi chuyển + từ chối tự động); bảng chuyển trạng thái đầy đủ
 * (accept/reject/cancel/start/finish/…) bổ sung ở tuần 3.
 * Gọi bên trong DB::transaction, với đơn đã lockForUpdate.
 */
class BookingStatusService
{
    public function ghiChuyenTrangThai(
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

    /** Hệ thống từ chối đơn PENDING (VD người giữ trẻ báo nghỉ, khung đã nhận cho người khác). */
    public function tuChoiTuDong(DonDatLich $don, string $lyDo): DonDatLich
    {
        return $this->ghiChuyenTrangThai($don, TrangThaiDon::REJECTED, LoaiTacNhan::SYSTEM, lyDo: $lyDo, capNhatThem: [
            'ly_do_tu_choi' => $lyDo,
        ]);
    }
}
