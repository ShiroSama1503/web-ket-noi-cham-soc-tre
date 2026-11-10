<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * bang_cap_xac_thuc: giấy tờ KYC & chứng chỉ, file trên disk private (02_DATABASE §5.10).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bang_cap_xac_thuc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nguoi_giu_tre_id')->constrained('nguoi_giu_tre')->restrictOnDelete();
            $table->unsignedBigInteger('ky_nang_nguoi_giu_tre_id')->nullable();
            $table->string('loai_giay_to', 30);
            $table->string('ten_giay_to');
            $table->text('duong_dan_storage');
            $table->string('trang_thai_duyet', 20)->default('PENDING');
            $table->foreignId('admin_duyet_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('ly_do_tu_choi')->nullable();
            $table->timestampTz('thoi_diem_duyet')->nullable();
            $table->timestampsTz();

            // Chứng chỉ gắn kỹ năng phải là kỹ năng của chính người giữ trẻ đó.
            $table->foreign(['ky_nang_nguoi_giu_tre_id', 'nguoi_giu_tre_id'])
                ->references(['id', 'nguoi_giu_tre_id'])->on('ky_nang_nguoi_giu_tre')->restrictOnDelete();
            $table->index(['nguoi_giu_tre_id', 'trang_thai_duyet']);
        });

        foreach ([
            'loai_giay_to'     => "loai_giay_to IN ('CCCD_MAT_TRUOC','CCCD_MAT_SAU','BANG_CAP','CHUNG_CHI','LY_LICH','KHAC')",
            'trang_thai_duyet' => "trang_thai_duyet IN ('PENDING','APPROVED','REJECTED')",
        ] as $name => $expr) {
            DB::statement("ALTER TABLE bang_cap_xac_thuc ADD CONSTRAINT bang_cap_xac_thuc_{$name}_check CHECK ({$expr})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bang_cap_xac_thuc');
    }
};
