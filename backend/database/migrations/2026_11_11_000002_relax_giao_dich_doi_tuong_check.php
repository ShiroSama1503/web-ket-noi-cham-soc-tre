<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Thay đổi #18 (02 §4): giao dịch RUT_TIEN (rút ví về ngân hàng, 09 §6.2) và NAP_VI
 * (tiền vào không nhận diện được → CHUA_XAC_DINH, 09 §2.3) không gắn với đơn/chuỗi nào.
 * Ràng buộc cũ bắt buộc có don_dat_lich_id hoặc (lich_dinh_ky_id, dot_thanh_toan) nên chặn hai loại này.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE giao_dich_thanh_toan DROP CONSTRAINT giao_dich_thanh_toan_doi_tuong_check');
        DB::statement("ALTER TABLE giao_dich_thanh_toan ADD CONSTRAINT giao_dich_thanh_toan_doi_tuong_check CHECK (
            don_dat_lich_id IS NOT NULL
            OR (lich_dinh_ky_id IS NOT NULL AND dot_thanh_toan IS NOT NULL)
            OR loai_giao_dich IN ('RUT_TIEN', 'NAP_VI')
        )");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE giao_dich_thanh_toan DROP CONSTRAINT giao_dich_thanh_toan_doi_tuong_check');
        DB::statement('ALTER TABLE giao_dich_thanh_toan ADD CONSTRAINT giao_dich_thanh_toan_doi_tuong_check CHECK (
            don_dat_lich_id IS NOT NULL OR (lich_dinh_ky_id IS NOT NULL AND dot_thanh_toan IS NOT NULL)
        )');
    }
};
