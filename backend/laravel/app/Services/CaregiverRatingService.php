<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Đồng bộ nguoi_giu_tre.diem_danh_gia_tb và so_luot_danh_gia từ bảng danh_gia_phan_hoi.
 *
 * Hai cột này là số liệu tổng hợp (denormalized) để tìm kiếm / sắp xếp nhanh.
 * - Gọi refresh() ngay sau khi tạo / sửa / xóa đánh giá (trong cùng transaction).
 * - refreshAll() dùng cho lệnh định kỳ, sửa lại số liệu nếu có đánh giá được thêm
 *   trực tiếp vào DB.
 */
class CaregiverRatingService
{
    /** Tính lại điểm cho một người giữ trẻ (theo nguoi_giu_tre.id). */
    public function refresh(int $caregiverId): void
    {
        $caregiver = DB::table('nguoi_giu_tre')
            ->where('id', $caregiverId)
            ->first(['id', 'nguoi_dung_id']);

        if (! $caregiver) {
            return;
        }

        $stats = DB::table('danh_gia_phan_hoi')
            ->where('nguoi_duoc_danh_gia_id', $caregiver->nguoi_dung_id)
            ->selectRaw('COUNT(*) AS so_luot, COALESCE(AVG(diem_tong), 0) AS diem_tb')
            ->first();

        DB::table('nguoi_giu_tre')
            ->where('id', $caregiver->id)
            ->update([
                'diem_danh_gia_tb' => round((float) $stats->diem_tb, 2),
                'so_luot_danh_gia' => (int) $stats->so_luot,
                'updated_at' => now(),
            ]);
    }

    /**
     * Tính lại cho tất cả người giữ trẻ bằng một câu UPDATE.
     * Trả về số hồ sơ có số liệu thay đổi.
     */
    public function refreshAll(): int
    {
        return DB::update(<<<'SQL'
            UPDATE public.nguoi_giu_tre AS gt
            SET diem_danh_gia_tb = stats.diem_tb,
                so_luot_danh_gia = stats.so_luot,
                updated_at = NOW()
            FROM (
                SELECT gt2.id,
                       COUNT(dg.id)::int AS so_luot,
                       ROUND(COALESCE(AVG(dg.diem_tong), 0)::numeric, 2) AS diem_tb
                FROM public.nguoi_giu_tre AS gt2
                LEFT JOIN public.danh_gia_phan_hoi AS dg
                       ON dg.nguoi_duoc_danh_gia_id = gt2.nguoi_dung_id
                GROUP BY gt2.id
            ) AS stats
            WHERE gt.id = stats.id
              AND (gt.diem_danh_gia_tb IS DISTINCT FROM stats.diem_tb
                   OR gt.so_luot_danh_gia IS DISTINCT FROM stats.so_luot)
            SQL);
    }
}
