<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * danh_muc_ky_nang (02_DATABASE §5.8) và ky_nang_nguoi_giu_tre (§5.9).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('danh_muc_ky_nang', function (Blueprint $table) {
            $table->id();
            $table->string('ten', 150)->unique();
            $table->string('ma_slug', 180)->nullable()->unique(); // app tự sinh từ ten nếu bỏ trống
            $table->string('nhom_ky_nang', 30);
            $table->text('mo_ta')->nullable();
            $table->string('bieu_tuong', 50)->nullable(); // tên icon lucide
            $table->boolean('dang_hoat_dong')->default(true);
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE danh_muc_ky_nang ADD CONSTRAINT danh_muc_ky_nang_nhom_ky_nang_check
            CHECK (nhom_ky_nang IN ('CHAM_SOC','HOC_VAN','NGOAI_NGU','THE_THAO','NANG_KHIEU','KHAC'))");

        Schema::create('ky_nang_nguoi_giu_tre', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nguoi_giu_tre_id')->constrained('nguoi_giu_tre')->restrictOnDelete();
            $table->foreignId('danh_muc_ky_nang_id')->constrained('danh_muc_ky_nang')->restrictOnDelete();
            $table->string('muc_do', 20)->nullable();
            $table->smallInteger('kinh_nghiem_nam')->default(0);
            $table->text('mo_ta_kinh_nghiem')->nullable();
            $table->timestampsTz();

            $table->unique(['nguoi_giu_tre_id', 'danh_muc_ky_nang_id']);
            $table->unique(['id', 'nguoi_giu_tre_id']);
            $table->index(['danh_muc_ky_nang_id', 'nguoi_giu_tre_id']);
        });

        foreach ([
            'muc_do'          => "muc_do IN ('CO_BAN','TRUNG_CAP','NANG_CAO','CHUYEN_NGHIEP')",
            'kinh_nghiem_nam' => 'kinh_nghiem_nam >= 0',
        ] as $name => $expr) {
            DB::statement("ALTER TABLE ky_nang_nguoi_giu_tre ADD CONSTRAINT ky_nang_nguoi_giu_tre_{$name}_check CHECK ({$expr})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ky_nang_nguoi_giu_tre');
        Schema::dropIfExists('danh_muc_ky_nang');
    }
};
