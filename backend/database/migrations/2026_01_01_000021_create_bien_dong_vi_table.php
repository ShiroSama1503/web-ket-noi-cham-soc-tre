<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * bien_dong_vi: sổ ví CareNest, chỉ thêm, không sửa/xóa (02_DATABASE §5.24, 09 §4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bien_dong_vi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nguoi_dung_id')->constrained('nguoi_dung')->restrictOnDelete();
            $table->string('loai', 25);
            $table->decimal('so_tien', 14, 0); // dương = cộng, âm = trừ
            $table->decimal('so_du_sau', 14, 0);
            $table->foreignId('don_dat_lich_id')->nullable()->constrained('don_dat_lich')->restrictOnDelete();
            $table->foreignId('giao_dich_thanh_toan_id')->nullable()->constrained('giao_dich_thanh_toan')->restrictOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('ghi_chu')->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        foreach ([
            'loai'      => "loai IN ('NAP_TU_CHUYEN_KHOAN','THANH_TOAN_DON','HOAN_TIEN','THU_NHAP_CA_LAM',"
                         . "'BOI_THUONG_HUY','RUT_TIEN','HOAN_RUT_TIEN','DIEU_CHINH_ADMIN')",
            'so_tien'   => 'so_tien <> 0',
            'so_du_sau' => 'so_du_sau >= 0',
            'dieu_chinh_admin' => "loai <> 'DIEU_CHINH_ADMIN' OR (admin_id IS NOT NULL AND ghi_chu IS NOT NULL)",
        ] as $name => $expr) {
            DB::statement("ALTER TABLE bien_dong_vi ADD CONSTRAINT bien_dong_vi_{$name}_check CHECK ({$expr})");
        }

        DB::statement('CREATE INDEX bien_dong_vi_nguoi_dung_created_at_index
            ON bien_dong_vi (nguoi_dung_id, created_at DESC)');
    }

    public function down(): void
    {
        Schema::dropIfExists('bien_dong_vi');
    }
};
