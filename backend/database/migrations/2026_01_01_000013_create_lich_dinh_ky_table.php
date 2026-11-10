<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * lich_dinh_ky: chuỗi đặt lịch lặp lại hàng tuần (02_DATABASE §5.23).
 * Phải tạo trước don_dat_lich vì don_dat_lich.lich_dinh_ky_id trỏ về đây.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lich_dinh_ky', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phu_huynh_id')->constrained('phu_huynh')->restrictOnDelete();
            $table->foreignId('nguoi_giu_tre_id')->constrained('nguoi_giu_tre')->restrictOnDelete();
            $table->unsignedBigInteger('tre_nho_id');
            $table->unsignedBigInteger('bang_gia_dich_vu_id');
            $table->smallInteger('thu_trong_tuan');
            $table->date('ngay_bat_dau');
            $table->smallInteger('so_tuan');
            $table->time('gio_bat_dau');
            $table->time('gio_ket_thuc');
            $table->string('trang_thai', 20)->default('CHO_XAC_NHAN');
            $table->text('ly_do')->nullable();
            $table->smallInteger('tong_so_buoi');
            $table->timestampsTz();

            $table->foreign(['tre_nho_id', 'phu_huynh_id'])
                ->references(['id', 'phu_huynh_id'])->on('tre_nho')->restrictOnDelete();
            $table->foreign(['bang_gia_dich_vu_id', 'nguoi_giu_tre_id'])
                ->references(['id', 'nguoi_giu_tre_id'])->on('bang_gia_dich_vu')->restrictOnDelete();
            $table->index(['phu_huynh_id', 'trang_thai']);
            $table->index(['nguoi_giu_tre_id', 'trang_thai']);
        });

        foreach ([
            'thu_trong_tuan' => 'thu_trong_tuan BETWEEN 1 AND 7',
            'so_tuan'        => 'so_tuan BETWEEN 2 AND 12',
            'khung_gio'      => 'gio_bat_dau < gio_ket_thuc',
            'trang_thai'     => "trang_thai IN ('CHO_XAC_NHAN','DANG_HIEU_LUC','DA_TU_CHOI','DA_HUY','DA_DUNG','HOAN_THANH')",
            'tong_so_buoi'   => 'tong_so_buoi >= 0',
        ] as $name => $expr) {
            DB::statement("ALTER TABLE lich_dinh_ky ADD CONSTRAINT lich_dinh_ky_{$name}_check CHECK ({$expr})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lich_dinh_ky');
    }
};
