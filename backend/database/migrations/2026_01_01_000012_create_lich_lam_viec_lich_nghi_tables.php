<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * lich_lam_viec: thời gian có thể làm việc, thông tin hồ sơ (02_DATABASE §5.12).
 * lich_nghi_dot_xuat: ngày nghỉ / nghỉ theo giờ (§5.13).
 *
 * Quy ước 24:00: PostgreSQL kiểu `time` chấp nhận '24:00:00', nên khung kết thúc
 * lúc nửa đêm lưu đúng là '24:00:00' (không dùng 23:59:59).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lich_lam_viec', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nguoi_giu_tre_id')->constrained('nguoi_giu_tre')->restrictOnDelete();
            $table->smallInteger('thu_trong_tuan'); // 1 = Thứ Hai … 7 = Chủ Nhật (ISO)
            $table->time('gio_bat_dau');
            $table->time('gio_ket_thuc');
            $table->timestampsTz();

            $table->index(['nguoi_giu_tre_id', 'thu_trong_tuan']);
        });

        foreach ([
            'thu_trong_tuan' => 'thu_trong_tuan BETWEEN 1 AND 7',
            'khung_gio'      => 'gio_bat_dau < gio_ket_thuc',
            'buoc_30_phut'   => "EXTRACT(MINUTE FROM gio_bat_dau) IN (0, 30) AND EXTRACT(SECOND FROM gio_bat_dau) = 0
                                 AND EXTRACT(MINUTE FROM gio_ket_thuc) IN (0, 30) AND EXTRACT(SECOND FROM gio_ket_thuc) = 0",
        ] as $name => $expr) {
            DB::statement("ALTER TABLE lich_lam_viec ADD CONSTRAINT lich_lam_viec_{$name}_check CHECK ({$expr})");
        }

        Schema::create('lich_nghi_dot_xuat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nguoi_giu_tre_id')->constrained('nguoi_giu_tre')->restrictOnDelete();
            $table->timestampTz('thoi_gian_bat_dau');
            $table->timestampTz('thoi_gian_ket_thuc');
            $table->text('ly_do')->nullable();
            $table->boolean('ca_ngay')->default(false);
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE lich_nghi_dot_xuat ADD CONSTRAINT lich_nghi_dot_xuat_khoang_check
            CHECK (thoi_gian_bat_dau < thoi_gian_ket_thuc)');
        DB::statement("CREATE INDEX lich_nghi_dot_xuat_khoang_gist ON lich_nghi_dot_xuat
            USING GIST (nguoi_giu_tre_id, tstzrange(thoi_gian_bat_dau, thoi_gian_ket_thuc, '[)'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('lich_nghi_dot_xuat');
        Schema::dropIfExists('lich_lam_viec');
    }
};
