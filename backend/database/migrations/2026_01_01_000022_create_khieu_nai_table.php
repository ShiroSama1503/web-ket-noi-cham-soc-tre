<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * khieu_nai: khiếu nại / tranh chấp (02_DATABASE §5.25).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('khieu_nai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_dat_lich_id')->index()->constrained('don_dat_lich')->restrictOnDelete();
            $table->foreignId('nguoi_tao_id')->constrained('nguoi_dung')->restrictOnDelete();
            $table->string('loai', 25);
            $table->text('mo_ta');
            $table->jsonb('minh_chung')->nullable(); // mảng path ảnh trên disk private, tối đa 4
            $table->text('phan_hoi_ben_kia')->nullable();
            $table->string('trang_thai', 20)->default('MO');
            $table->string('ket_qua', 25)->nullable();
            $table->decimal('so_tien_hoan', 14, 0)->nullable();
            $table->foreignId('admin_xu_ly_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('ly_do_quyet_dinh')->nullable();
            $table->timestampTz('thoi_diem_giai_quyet')->nullable();
            $table->timestampsTz();

            $table->index(['trang_thai', 'created_at']);
        });

        foreach ([
            'loai'        => "loai IN ('KHONG_DEN','DEN_TRE','CHAT_LUONG','AN_TOAN','PHU_HUYNH_VANG_MAT','THANH_TOAN','KHAC')",
            'mo_ta'       => 'char_length(BTRIM(mo_ta)) >= 20',
            'minh_chung'  => "minh_chung IS NULL OR CASE WHEN jsonb_typeof(minh_chung) = 'array'
                              THEN jsonb_array_length(minh_chung) <= 4 ELSE false END",
            'trang_thai'  => "trang_thai IN ('MO','DANG_XU_LY','DA_GIAI_QUYET')",
            'ket_qua'     => "ket_qua IN ('GIAI_NGAN_TOAN_BO','GIAI_NGAN_MOT_PHAN','HOAN_TOAN_BO')",
            'so_tien_hoan'=> 'so_tien_hoan IS NULL OR so_tien_hoan >= 0',
            'quyet_dinh'  => "trang_thai <> 'DA_GIAI_QUYET' OR NULLIF(BTRIM(ly_do_quyet_dinh), '') IS NOT NULL",
        ] as $name => $expr) {
            DB::statement("ALTER TABLE khieu_nai ADD CONSTRAINT khieu_nai_{$name}_check CHECK ({$expr})");
        }

        // Mỗi đơn tối đa 1 khiếu nại đang mở.
        DB::statement("CREATE UNIQUE INDEX khieu_nai_mot_khieu_nai_mo_unique
            ON khieu_nai (don_dat_lich_id) WHERE trang_thai <> 'DA_GIAI_QUYET'");
    }

    public function down(): void
    {
        Schema::dropIfExists('khieu_nai');
    }
};
