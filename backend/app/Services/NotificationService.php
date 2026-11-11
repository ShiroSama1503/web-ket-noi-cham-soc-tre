<?php

namespace App\Services;

use App\Models\NguoiDung;
use App\Models\ThongBao;

/**
 * Thông báo trong ứng dụng (03 §13). Mọi chỗ cần gửi thông báo đều đi qua đây.
 * `du_lieu` chỉ chứa id/nhãn để frontend điều hướng — không chứa secret hay URL file.
 */
class NotificationService
{
    public function gui(
        NguoiDung|int $nguoiNhan,
        string $loai,
        string $tieuDe,
        string $noiDung,
        ?int $donDatLichId = null,
        ?array $duLieu = null,
    ): ThongBao {
        return ThongBao::create([
            'nguoi_dung_id' => $nguoiNhan instanceof NguoiDung ? $nguoiNhan->id : $nguoiNhan,
            'loai_thong_bao' => $loai,
            'tieu_de' => $tieuDe,
            'noi_dung' => $noiDung,
            'don_dat_lich_id' => $donDatLichId,
            'du_lieu' => $duLieu,
        ]);
    }
}
