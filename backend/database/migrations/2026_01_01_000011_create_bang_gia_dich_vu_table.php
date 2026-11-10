<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * bang_gia_dich_vu: gói dịch vụ / bảng giá. Ngừng cung cấp = dang_hoat_dong false, không xóa (02_DATABASE §5.11).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bang_gia_dich_vu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nguoi_giu_tre_id')->constrained('nguoi_giu_tre')->restrictOnDelete();
            $table->foreignId('danh_muc_ky_nang_id')->nullable()->index()->constrained('danh_muc_ky_nang')->restrictOnDelete();
            $table->string('ten_goi_dich_vu', 180);
            $table->string('loai_dich_vu', 20);
            $table->text('mo_ta')->nullable();
            $table->string('don_vi_tinh', 20);
            $table->decimal('don_gia', 14, 0);
            $table->boolean('dang_hoat_dong')->default(true);
            $table->timestampsTz();

            // Đích của FK kép (bang_gia_dich_vu_id, nguoi_giu_tre_id): gói phải của đúng người giữ trẻ.
            $table->unique(['id', 'nguoi_giu_tre_id']);
            $table->index(['nguoi_giu_tre_id', 'dang_hoat_dong', 'don_vi_tinh', 'don_gia']);
        });

        foreach ([
            'loai_dich_vu' => "loai_dich_vu IN ('CHAM_SOC','GIA_SU','KY_NANG','KET_HOP')",
            'don_vi_tinh'  => "don_vi_tinh IN ('THEO_GIO','THEO_NGAY','THEO_BUOI')",
            'don_gia'      => 'don_gia > 0',
        ] as $name => $expr) {
            DB::statement("ALTER TABLE bang_gia_dich_vu ADD CONSTRAINT bang_gia_dich_vu_{$name}_check CHECK ({$expr})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bang_gia_dich_vu');
    }
};
