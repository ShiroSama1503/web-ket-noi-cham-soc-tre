<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hủy xác minh KYC (03 §5.3): admin chuyển VERIFIED → REJECTED kèm lý do, không gắn với
 * giấy tờ nào. Lý do lưu ở hồ sơ người giữ trẻ; xóa khi người giữ trẻ nộp lại hồ sơ.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nguoi_giu_tre', function (Blueprint $table) {
            $table->text('ly_do_huy_xac_minh')->nullable();
            $table->foreignId('admin_huy_xac_minh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('thoi_diem_huy_xac_minh')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('nguoi_giu_tre', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admin_huy_xac_minh_id');
            $table->dropColumn(['ly_do_huy_xac_minh', 'thoi_diem_huy_xac_minh']);
        });
    }
};
