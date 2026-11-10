<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * lich_su_trang_thai_don: audit mọi lần đổi trạng thái đơn (02_DATABASE §5.15).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lich_su_trang_thai_don', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_dat_lich_id')->constrained('don_dat_lich')->restrictOnDelete();
            $table->string('trang_thai_cu', 32)->nullable();
            $table->string('trang_thai_moi', 32);
            $table->string('loai_tac_nhan', 10);
            $table->foreignId('nguoi_dung_id')->nullable()->constrained('nguoi_dung')->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('ly_do')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['don_dat_lich_id', 'created_at']);
        });

        DB::statement("ALTER TABLE lich_su_trang_thai_don ADD CONSTRAINT lich_su_trang_thai_don_tac_nhan_check CHECK (
            (loai_tac_nhan = 'USER'   AND nguoi_dung_id IS NOT NULL AND admin_id IS NULL) OR
            (loai_tac_nhan = 'ADMIN'  AND admin_id IS NOT NULL AND nguoi_dung_id IS NULL) OR
            (loai_tac_nhan = 'SYSTEM' AND nguoi_dung_id IS NULL AND admin_id IS NULL)
        )");
    }

    public function down(): void
    {
        Schema::dropIfExists('lich_su_trang_thai_don');
    }
};
