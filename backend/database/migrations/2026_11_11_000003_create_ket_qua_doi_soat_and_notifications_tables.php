<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thay đổi #19 (02 §4), chốt 11/11/2026:
 * - ket_qua_doi_soat: mỗi lần chạy payments:reconcile lưu 1 dòng — dashboard admin hiển thị
 *   "Kết quả đối soát gần nhất" (06 §2.1) và giữ lịch sử.
 * - notifications: bảng chuẩn của Laravel, dùng cho chuông thông báo Filament của tài khoản
 *   quản trị (users). thong_bao chỉ dành cho người dùng app (nguoi_dung).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ket_qua_doi_soat', function (Blueprint $table) {
            $table->id();
            $table->timestampTz('thoi_diem')->useCurrent();
            $table->boolean('khop');
            $table->integer('so_lech')->default(0);
            $table->jsonb('chi_tiet')->nullable(); // danh sách dòng lệch
            $table->decimal('tien_dang_tam_giu', 14, 0)->default(0);
            $table->timestampTz('created_at')->useCurrent();

            $table->index('thoi_diem');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestampTz('read_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('ket_qua_doi_soat');
    }
};
