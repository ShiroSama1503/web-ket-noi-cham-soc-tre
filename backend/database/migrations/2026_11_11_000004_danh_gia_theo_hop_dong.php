<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Thay đổi #20 (02 §4), chốt 11/11/2026: đánh giá theo HỢP ĐỒNG.
 * - Hợp đồng = 1 đơn lẻ COMPLETED, hoặc 1 chuỗi định kỳ đã kết thúc (đánh giá cả chuỗi, không từng buổi).
 * - Chỉ phụ huynh đánh giá người giữ trẻ, 1 lần / hợp đồng, không sửa.
 * ⇒ danh_gia_phan_hoi gắn ĐÚNG MỘT trong don_dat_lich_id / lich_dinh_ky_id; unique theo hợp đồng.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('danh_gia_phan_hoi', function (Blueprint $table) {
            $table->dropUnique(['don_dat_lich_id', 'nguoi_danh_gia_id']);
            $table->unsignedBigInteger('don_dat_lich_id')->nullable()->change();
            $table->foreignId('lich_dinh_ky_id')->nullable()->after('don_dat_lich_id')->constrained('lich_dinh_ky')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE danh_gia_phan_hoi ADD CONSTRAINT danh_gia_phan_hoi_hop_dong_check
            CHECK ((don_dat_lich_id IS NULL) <> (lich_dinh_ky_id IS NULL))');
        DB::statement('CREATE UNIQUE INDEX danh_gia_phan_hoi_mot_lan_don_unique ON danh_gia_phan_hoi (don_dat_lich_id) WHERE don_dat_lich_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX danh_gia_phan_hoi_mot_lan_chuoi_unique ON danh_gia_phan_hoi (lich_dinh_ky_id) WHERE lich_dinh_ky_id IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS danh_gia_phan_hoi_mot_lan_chuoi_unique');
        DB::statement('DROP INDEX IF EXISTS danh_gia_phan_hoi_mot_lan_don_unique');
        DB::statement('ALTER TABLE danh_gia_phan_hoi DROP CONSTRAINT IF EXISTS danh_gia_phan_hoi_hop_dong_check');
        DB::table('danh_gia_phan_hoi')->whereNull('don_dat_lich_id')->delete();

        Schema::table('danh_gia_phan_hoi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lich_dinh_ky_id');
            $table->unsignedBigInteger('don_dat_lich_id')->nullable(false)->change();
            $table->unique(['don_dat_lich_id', 'nguoi_danh_gia_id']);
        });
    }
};
