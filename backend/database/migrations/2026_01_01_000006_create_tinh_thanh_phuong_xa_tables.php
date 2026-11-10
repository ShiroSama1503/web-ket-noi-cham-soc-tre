<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Địa giới hành chính 2 cấp Tỉnh → Phường/Xã (02_DATABASE §5.3, §5.4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tinh_thanh', function (Blueprint $table) {
            $table->id();
            $table->string('ma_dinh_danh', 30)->nullable()->unique();
            $table->string('ten', 150);
            $table->boolean('dang_hoat_dong')->default(true);
            $table->timestampsTz();
        });

        Schema::create('phuong_xa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tinh_thanh_id')->constrained('tinh_thanh')->restrictOnDelete();
            $table->string('ma_dinh_danh', 30)->nullable()->unique();
            $table->string('ten', 150);
            $table->boolean('dang_hoat_dong')->default(true);
            $table->timestampsTz();

            // Đích của FK kép (phuong_xa_id, tinh_thanh_id) ở bảng khác: phường phải thuộc đúng tỉnh.
            $table->unique(['id', 'tinh_thanh_id']);
            $table->index(['tinh_thanh_id', 'dang_hoat_dong']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phuong_xa');
        Schema::dropIfExists('tinh_thanh');
    }
};
