<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Điểm đánh giá tổng hợp của người giữ trẻ (03 §11): diem_danh_gia_tb = AVG(diem_tong) làm tròn 2,
 * so_luot_danh_gia = COUNT. Tính từ danh_gia_phan_hoi theo nguoi_duoc_danh_gia_id (= nguoi_dung của người giữ trẻ).
 */
class CaregiverRatingService
{
    private const SQL_TONG_HOP = '
        select dg.nguoi_duoc_danh_gia_id as nguoi_dung_id, round(avg(dg.diem_tong)::numeric, 2) as diem, count(*) as so_luot
        from danh_gia_phan_hoi dg
        where dg.bi_an = false
        group by dg.nguoi_duoc_danh_gia_id';

    /** Cập nhật 1 người — gọi trong cùng transaction với việc tạo đánh giá. */
    public function refresh(int $nguoiGiuTreId): void
    {
        DB::update('
            update nguoi_giu_tre gt set
                diem_danh_gia_tb = coalesce((select round(avg(dg.diem_tong)::numeric, 2) from danh_gia_phan_hoi dg where dg.nguoi_duoc_danh_gia_id = gt.nguoi_dung_id and dg.bi_an = false), 0),
                so_luot_danh_gia = (select count(*) from danh_gia_phan_hoi dg where dg.nguoi_duoc_danh_gia_id = gt.nguoi_dung_id and dg.bi_an = false),
                updated_at = now()
            where gt.id = ?', [$nguoiGiuTreId]);
    }

    /** ratings:recalculate — 1 câu UPDATE, chỉ chạm dòng thay đổi. Trả số dòng đã cập nhật. */
    public function refreshAll(): int
    {
        return DB::update('
            update nguoi_giu_tre gt
            set diem_danh_gia_tb = coalesce(t.diem, 0), so_luot_danh_gia = coalesce(t.so_luot, 0), updated_at = now()
            from nguoi_giu_tre g2
            left join ('.self::SQL_TONG_HOP.') t on t.nguoi_dung_id = g2.nguoi_dung_id
            where gt.id = g2.id
              and (gt.diem_danh_gia_tb <> coalesce(t.diem, 0) or gt.so_luot_danh_gia <> coalesce(t.so_luot, 0))');
    }
}
